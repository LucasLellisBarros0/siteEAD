using System.Text.RegularExpressions;
using Microsoft.EntityFrameworkCore;

namespace Univag.Api.Data;

/// <summary>
/// Cria só as tabelas mat_* que ainda não existem. EnsureCreated não serve: num banco que já tem
/// as tabelas do site ele não faz nada. Usa o script do próprio EF, então vale para MySQL e SQLite.
/// </summary>
public static partial class MaterialsSchema
{
    public static void Ensure(AppDbContext db, ILogger log)
    {
        var script = db.Database.GenerateCreateScript();
        var created = new HashSet<string>();
        foreach (var raw in Regex.Split(script, @";\s*\r?\n"))
        {
            var sql = raw.Trim();
            var t = TableStmt().Match(sql);
            if (t.Success)
            {
                var table = t.Groups["t"].Value;
                if (Exists(db, table)) continue;
                created.Add(table);
            }
            else
            {
                var i = IndexStmt().Match(sql);
                if (!i.Success || !created.Contains(i.Groups["t"].Value)) continue;   // só índices de tabela recém-criada
            }
            db.Database.ExecuteSqlRaw(sql.Replace("{", "{{").Replace("}", "}}"));
        }
        SeedStatuses(db);
        SeedAvaOptions(db);
        if (created.Count > 0) log.LogInformation("Tabelas do módulo Materiais criadas: {Tables}", string.Join(", ", created));
    }

    private static void SeedStatuses(AppDbContext db)
    {
        if (db.MatStatuses.Any()) return;
        var i = 0;
        foreach (var (name, color, done) in MaterialsCatalog.DefaultStatuses)
            db.MatStatuses.Add(new MatStatus { Name = name, Color = color, IsDone = done, SortOrder = i++, CreatedAt = DateTime.UtcNow, UpdatedAt = DateTime.UtcNow });
        db.SaveChanges();
    }

    private static void SeedAvaOptions(AppDbContext db)
    {
        if (!db.AvaOptions.Any())
        {
            var i = 0;
            foreach (var (kind, name, color, done) in AvaCatalog.Defaults) db.AvaOptions.Add(new AvaOption { Kind = kind, Name = name, Color = color, IsDone = done, SortOrder = i++ });
            db.SaveChanges();
        }
    }

    private static bool Exists(AppDbContext db, string table)
    {
        // ADO direto: o EF registraria cada sondagem que falha como erro no log.
        var conn = db.Database.GetDbConnection();
        var wasClosed = conn.State != System.Data.ConnectionState.Open;
        if (wasClosed) conn.Open();
        try
        {
            using var cmd = conn.CreateCommand();
            cmd.CommandText = $"SELECT 1 FROM `{table}` WHERE 1=0";   // crase vale em MySQL e SQLite
            cmd.ExecuteScalar();
            return true;
        }
        catch (System.Data.Common.DbException) { return false; }
        finally { if (wasClosed) conn.Close(); }
    }

    [GeneratedRegex(@"^CREATE\s+TABLE\s+[`""\[]?(?<t>(?:mat|ava)_\w+)", RegexOptions.IgnoreCase)]
    private static partial Regex TableStmt();

    [GeneratedRegex(@"^CREATE\s+(?:UNIQUE\s+)?INDEX\s+.*?\s+ON\s+[`""\[]?(?<t>(?:mat|ava)_\w+)", RegexOptions.IgnoreCase | RegexOptions.Singleline)]
    private static partial Regex IndexStmt();
}
