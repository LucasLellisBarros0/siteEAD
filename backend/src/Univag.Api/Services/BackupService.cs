using System.Data;
using System.Data.Common;
using System.Globalization;
using System.IO.Compression;
using System.Text.Json;
using Microsoft.EntityFrameworkCore;
using Microsoft.EntityFrameworkCore.Infrastructure;
using Microsoft.EntityFrameworkCore.Storage;
using Univag.Api.Data;

namespace Univag.Api.Services;

public record RestoreResult(string? CreatedAt, Dictionary<string, int> Tables, int Files, int SkippedFiles);

/// <summary>
/// Backup no mesmo formato ZIP do Laravel (versão 2.x): manifest.json, tables/{tabela}.json e os arquivos
/// enviados em _files/public/. Assim um backup feito por um sistema pode ser restaurado no outro.
/// A leitura e a escrita das tabelas são genéricas (colunas reais do banco), sem passar pelas entidades.
/// </summary>
public class BackupService(AppDbContext db, FileStore files, SiteContentService content)
{
    public const string Version = "2.0";

    /// <summary>Ordem segura para FKs (pais primeiro).</summary>
    public static readonly string[] Tables =
    [
        "site_settings", "site_images", "manual_categories", "manual_page_configs", "manuals", "manual_videos",
        "modalities", "news", "calendar_categories", "calendar_events", "contact_cards", "faq_categories", "faqs",
        "nivelamento", "tutors", "meetings", "alternative_hosts", "users",
    ];

    private const string FilesDir = "_files/public/";
    private const long MaxTableBytes = 256L * 1024 * 1024;
    private const long MaxTotalBytes = 2L * 1024 * 1024 * 1024;

    // Imagens e PDF, nada de HTML/JS no domínio do site. SVG e ICO entram só aqui: o site em Laravel usava logos .svg e
    // favicon .ico, e o backup real os contém. A API serve SVG com CSP "sandbox" (Program.cs), e o upload continua recusando SVG.
    private static readonly HashSet<string> FileExtensions = new(StringComparer.OrdinalIgnoreCase) { ".jpg", ".jpeg", ".png", ".gif", ".webp", ".pdf", ".ico", ".svg" };

    private ISqlGenerationHelper Sql => ((IInfrastructure<IServiceProvider>)db).Instance.GetRequiredService<ISqlGenerationHelper>();
    private string Q(string identifier) => Sql.DelimitIdentifier(identifier);

    /// <summary>Gera o ZIP num arquivo temporário que se apaga ao fechar o stream.</summary>
    public async Task<FileStream> ExportAsync(CancellationToken ct)
    {
        var path = Path.Combine(Path.GetTempPath(), $"univag_bak_{Guid.NewGuid():N}.zip");
        var output = new FileStream(path, FileMode.CreateNew, FileAccess.ReadWrite, FileShare.None, 81920, FileOptions.DeleteOnClose | FileOptions.Asynchronous);
        try
        {
            using (var zip = new ZipArchive(output, ZipArchiveMode.Create, leaveOpen: true))
            {
                await WriteJson(zip, "manifest.json", new { version = Version, app = "univag-ead-dotnet", created_at = DateTime.UtcNow.ToString("yyyy-MM-dd HH:mm:ss"), tables = Tables }, ct);
                foreach (var t in Tables) await WriteJson(zip, $"tables/{t}.json", await ReadTable(t, ct), ct);

                if (Directory.Exists(files.Root))
                    foreach (var f in Directory.EnumerateFiles(files.Root, "*", SearchOption.AllDirectories))
                    {
                        if (Path.GetFileName(f).StartsWith('.')) continue;
                        var rel = Path.GetRelativePath(files.Root, f).Replace('\\', '/');
                        zip.CreateEntryFromFile(f, FilesDir + rel, CompressionLevel.Optimal);
                    }
            }
            output.Position = 0;
            return output;
        }
        catch { await output.DisposeAsync(); throw; }
    }

    public async Task<RestoreResult> ImportAsync(Stream zipStream, bool includeUsers, CancellationToken ct)
    {
        ZipArchive zip;
        try { zip = new ZipArchive(zipStream, ZipArchiveMode.Read, leaveOpen: true); }
        catch (InvalidDataException) { throw new BackupException("Arquivo ZIP inválido ou corrompido."); }

        using (zip)
        {
            if (zip.Entries.Sum(e => e.Length) > MaxTotalBytes) throw new BackupException("Backup grande demais.");
            var manifest = ReadManifest(zip);
            var wanted = manifest.Tables.Where(t => Tables.Contains(t) && (includeUsers || t != "users")).ToList();

            // Decodifica tudo antes de tocar no banco: tabela corrompida não deixa o banco pela metade.
            var data = new Dictionary<string, List<Dictionary<string, JsonElement>>>();
            foreach (var t in wanted)
            {
                var entry = zip.GetEntry($"tables/{t}.json");
                if (entry is null) continue;   // ausente no backup: mantém como está
                if (entry.Length > MaxTableBytes) throw new BackupException($"tables/{t}.json é grande demais.");
                try
                {
                    await using var s = entry.Open();
                    data[t] = await JsonSerializer.DeserializeAsync<List<Dictionary<string, JsonElement>>>(s, cancellationToken: ct)
                              ?? throw new JsonException();
                }
                catch (JsonException) { throw new BackupException($"Backup corrompido: tables/{t}.json não é um JSON válido."); }
            }

            var summary = new Dictionary<string, int>();
            var conn = db.Database.GetDbConnection();
            var opened = conn.State != ConnectionState.Open;
            if (opened) await conn.OpenAsync(ct);
            try
            {
                await using var tx = await conn.BeginTransactionAsync(ct);
                foreach (var t in data.Keys.Reverse()) await Exec(conn, tx, $"DELETE FROM {Q(t)}", null, ct);   // filhos primeiro
                foreach (var (t, rows) in data) summary[t] = await InsertRows(conn, tx, t, rows, ct);
                await tx.CommitAsync(ct);
            }
            finally { if (opened) await conn.CloseAsync(); }

            var (restored, skipped) = RestoreFiles(zip);
            content.Invalidate();
            return new RestoreResult(manifest.CreatedAt, summary, restored, skipped);
        }
    }

    // ---- leitura/escrita genérica de tabelas ----

    private async Task<List<Dictionary<string, object?>>> ReadTable(string table, CancellationToken ct)
    {
        var conn = db.Database.GetDbConnection();
        var opened = conn.State != ConnectionState.Open;
        if (opened) await conn.OpenAsync(ct);
        try
        {
            await using var cmd = conn.CreateCommand();
            cmd.CommandText = $"SELECT * FROM {Q(table)}";
            await using var r = await cmd.ExecuteReaderAsync(ct);
            var rows = new List<Dictionary<string, object?>>();
            while (await r.ReadAsync(ct))
            {
                var row = new Dictionary<string, object?>();
                for (var i = 0; i < r.FieldCount; i++) row[r.GetName(i)] = Plain(r.IsDBNull(i) ? null : r.GetValue(i));
                rows.Add(row);
            }
            return rows;
        }
        finally { if (opened) await conn.CloseAsync(); }
    }

    // Mesmos formatos que o Laravel grava: datas "Y-m-d H:i:s", booleanos como 0/1, decimais como número.
    private static object? Plain(object? v) => v switch
    {
        null => null,
        DateTime d => d.ToString("yyyy-MM-dd HH:mm:ss", CultureInfo.InvariantCulture),
        DateTimeOffset d => d.UtcDateTime.ToString("yyyy-MM-dd HH:mm:ss", CultureInfo.InvariantCulture),
        DateOnly d => d.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture),
        TimeSpan t => t.ToString(@"hh\:mm\:ss", CultureInfo.InvariantCulture),
        bool b => b ? 1 : 0,
        byte[] => null,
        _ => v,
    };

    private async Task<int> InsertRows(DbConnection conn, DbTransaction tx, string table, List<Dictionary<string, JsonElement>> rows, CancellationToken ct)
    {
        // Colunas que existem de fato no banco; as que sobraram ou faltam desde o backup são toleradas.
        HashSet<string> columns;
        await using (var probe = conn.CreateCommand())
        {
            probe.Transaction = tx;
            probe.CommandText = $"SELECT * FROM {Q(table)} WHERE 1 = 0";
            await using var r = await probe.ExecuteReaderAsync(ct);
            columns = Enumerable.Range(0, r.FieldCount).Select(r.GetName).ToHashSet();
        }

        var count = 0;
        foreach (var row in rows)
        {
            var cols = row.Keys.Where(columns.Contains).ToList();
            if (cols.Count == 0) continue;
            await using var cmd = conn.CreateCommand();
            cmd.Transaction = tx;
            cmd.CommandText = $"INSERT INTO {Q(table)} ({string.Join(", ", cols.Select(Q))}) VALUES ({string.Join(", ", cols.Select((_, i) => "@p" + i))})";
            for (var i = 0; i < cols.Count; i++)
            {
                var p = cmd.CreateParameter();
                p.ParameterName = "@p" + i;
                p.Value = FromJson(row[cols[i]]);
                cmd.Parameters.Add(p);
            }
            await cmd.ExecuteNonQueryAsync(ct);
            count++;
        }
        return count;
    }

    private static object FromJson(JsonElement e) => e.ValueKind switch
    {
        JsonValueKind.Null or JsonValueKind.Undefined => DBNull.Value,
        JsonValueKind.String => e.GetString()!,
        JsonValueKind.True => 1,
        JsonValueKind.False => 0,
        JsonValueKind.Number => e.TryGetInt64(out var l) ? l : e.GetDecimal(),
        _ => e.GetRawText(),
    };

    private static async Task Exec(DbConnection conn, DbTransaction tx, string sql, object? _, CancellationToken ct)
    {
        await using var cmd = conn.CreateCommand();
        cmd.Transaction = tx;
        cmd.CommandText = sql;
        await cmd.ExecuteNonQueryAsync(ct);
    }

    // ---- arquivos ----

    private (int Restored, int Skipped) RestoreFiles(ZipArchive zip)
    {
        var root = Path.GetFullPath(files.Root) + Path.DirectorySeparatorChar;
        int restored = 0, skipped = 0;
        foreach (var e in zip.Entries)
        {
            if (!e.FullName.StartsWith(FilesDir, StringComparison.Ordinal) || e.FullName.EndsWith('/')) continue;
            var rel = e.FullName[FilesDir.Length..];
            // Zip-slip: nada de sair da pasta de armazenamento; só extensões conhecidas.
            if (rel.Length == 0 || rel.Contains("..") || rel.StartsWith('/') || rel.Contains('\\') || rel.Contains(':')
                || Path.GetFileName(rel).StartsWith('.') || !FileExtensions.Contains(Path.GetExtension(rel)))
            { skipped++; continue; }

            var full = Path.GetFullPath(Path.Combine(files.Root, rel.Replace('/', Path.DirectorySeparatorChar)));
            if (!full.StartsWith(root, StringComparison.Ordinal)) { skipped++; continue; }
            Directory.CreateDirectory(Path.GetDirectoryName(full)!);
            e.ExtractToFile(full, overwrite: true);
            restored++;
        }
        return (restored, skipped);
    }

    // ---- manifest ----

    private record Manifest(string? CreatedAt, List<string> Tables);

    private static Manifest ReadManifest(ZipArchive zip)
    {
        var entry = zip.GetEntry("manifest.json");
        if (entry is null)
        {
            var first = zip.Entries.FirstOrDefault()?.FullName ?? "";
            if (first.Contains('/') && zip.GetEntry(first[..first.IndexOf('/')] + "/manifest.json") is not null)
                throw new BackupException("Este é um backup do CMS antigo (formato 1.x, com imagens em BLOB) e não pode ser restaurado aqui.");
            throw new BackupException("Backup inválido: manifest.json não encontrado.");
        }
        if (entry.Length > 1024 * 1024) throw new BackupException("Backup inválido: manifest.json malformado.");
        try
        {
            using var doc = JsonDocument.Parse(entry.Open());
            var root = doc.RootElement;
            var version = root.GetProperty("version").GetString() ?? "";
            if (!version.StartsWith("2.", StringComparison.Ordinal)) throw new BackupException($"Versão de backup incompatível ({version}).");
            var tables = root.GetProperty("tables").EnumerateArray().Select(t => t.GetString() ?? "").ToList();
            return new Manifest(root.TryGetProperty("created_at", out var c) ? c.GetString() : null, tables);
        }
        catch (Exception e) when (e is JsonException or KeyNotFoundException or InvalidOperationException)
        {
            throw new BackupException("Backup inválido: manifest.json malformado.");
        }
    }

    private static async Task WriteJson(ZipArchive zip, string name, object value, CancellationToken ct)
    {
        var entry = zip.CreateEntry(name, CompressionLevel.Optimal);
        await using var s = entry.Open();
        await JsonSerializer.SerializeAsync(s, value, new JsonSerializerOptions { Encoder = System.Text.Encodings.Web.JavaScriptEncoder.UnsafeRelaxedJsonEscaping }, ct);
    }
}

public class BackupException(string message) : Exception(message);
