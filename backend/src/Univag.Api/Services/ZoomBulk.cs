using System.Collections.Concurrent;
using System.Globalization;
using System.Text;
using System.Text.Json.Nodes;
using System.Text.RegularExpressions;
using ClosedXML.Excel;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;

namespace Univag.Api.Services;

public class SheetException(string message) : Exception(message);

public record SheetRow(int Row, string Email, string Topico, string Curso, string Professor, bool Recorrente, List<string> Anfitrioes);

/// <summary>Leitura/geração das planilhas de reuniões em lote (porta do MeetingSheetReader/Writer).</summary>
public static partial class MeetingSheets
{
    private static readonly string[][] Aliases =
    [
        ["e-mail", "email", "conta zoom", "e mail"],
        ["reuniao zoom", "topico", "nome da reuniao", "assunto"],
        ["curso"],
        ["professor", "nome do professor", "docente"],
        ["reuniao recorrente", "recorrente", "marcar reuniao recorrente"],
        ["anfitriao alternativo 1", "anfitriao alternativo", "host alternativo 1"],
        ["anfitriao alternativo 2", "host alternativo 2"],
    ];
    private static readonly string[] TrueValues = ["sim", "s", "true", "verdadeiro", "1", "x", "yes", "y"];

    public static string Normalize(string text)
    {
        var d = text.Trim().ToLowerInvariant().Normalize(NormalizationForm.FormD);
        var sb = new StringBuilder();
        foreach (var ch in d) if (CharUnicodeInfo.GetUnicodeCategory(ch) != UnicodeCategory.NonSpacingMark) sb.Append(ch);
        return Spaces().Replace(sb.ToString(), " ").Trim();
    }

    public static List<SheetRow> Read(Stream xlsx)
    {
        XLWorkbook wb;
        try { wb = new XLWorkbook(xlsx); }
        catch (Exception) { throw new SheetException("Não foi possível ler a planilha. Envie um arquivo .xlsx válido."); }
        using var _ = wb;
        var ws = wb.Worksheets.FirstOrDefault() ?? throw new SheetException("Planilha vazia.");
        var range = ws.RangeUsed() ?? throw new SheetException("Planilha vazia.");
        var first = range.FirstRow().RowNumber();
        var cols = range.ColumnCount();
        var startCol = range.FirstColumn().ColumnNumber();

        var headers = Enumerable.Range(0, cols).Select(i => Paren().Replace(Normalize(ws.Cell(first, startCol + i).GetString()), "").Trim()).ToList();
        int? Find(string[] aliases)
        {
            foreach (var a in aliases) { var i = headers.IndexOf(Normalize(a)); if (i >= 0) return startCol + i; }
            return null;
        }
        var c = Aliases.Select(Find).ToArray();
        var missing = new List<string>();
        if (c[0] is null) missing.Add("E-mail");
        if (c[1] is null) missing.Add("Reunião Zoom");
        if (missing.Count > 0) throw new SheetException("Colunas obrigatórias não encontradas na planilha: " + string.Join(", ", missing));

        string S(IXLRangeRow r, int? col) => col is null ? "" : ws.Cell(r.RowNumber(), col.Value).GetString().Trim();
        var result = new List<SheetRow>();
        foreach (var row in range.RowsUsed().Where(r => r.RowNumber() > first))
        {
            var email = S(row, c[0]); var topico = S(row, c[1]);
            if (email.Length == 0 && topico.Length == 0) continue;
            var rawRec = S(row, c[4]);
            var recorrente = rawRec.Length == 0 || TrueValues.Contains(Normalize(rawRec));
            var hosts = new[] { c[5], c[6] }.Select(x => S(row, x)).Where(x => x.Length > 0).ToList();
            result.Add(new SheetRow(row.RowNumber(), email, topico, S(row, c[2]), S(row, c[3]), recorrente, hosts));
        }
        if (result.Count == 0) throw new SheetException("Nenhuma linha válida encontrada na planilha.");
        return result;
    }

    private static byte[] Save(XLWorkbook wb)
    {
        using var ms = new MemoryStream();
        wb.SaveAs(ms);
        return ms.ToArray();
    }

    private static void Header(IXLWorksheet ws, string[] headers)
    {
        for (var i = 0; i < headers.Length; i++) ws.Cell(1, i + 1).Value = headers[i];
        var r = ws.Range(1, 1, 1, headers.Length);
        r.Style.Fill.BackgroundColor = XLColor.FromHtml("#2D5F8A");
        r.Style.Font.Bold = true; r.Style.Font.FontColor = XLColor.White;
        r.Style.Alignment.Horizontal = XLAlignmentHorizontalValues.Center;
    }

    public static byte[] Template()
    {
        using var wb = new XLWorkbook();
        var ws = wb.AddWorksheet("Reuniões");
        Header(ws, ["E-mail", "Reunião Zoom", "Curso (opcional)", "Professor (opcional)", "Reunião Recorrente (Sim/Não)", "Anfitrião Alternativo 1", "Anfitrião Alternativo 2"]);
        string[] sample = ["professor@univag.edu.br", "Cálculo I - Turma A", "Engenharia Civil", "Fulano da Silva", "Sim", "coordenador@univag.edu.br", ""];
        for (var i = 0; i < sample.Length; i++) ws.Cell(2, i + 1).Value = sample[i];
        ws.Columns().AdjustToContents();
        return Save(wb);
    }

    public static byte[] Result(IEnumerable<BulkRow> rows)
    {
        using var wb = new XLWorkbook();
        var ws = wb.AddWorksheet("Resultado");
        Header(ws, ["E-mail", "Reunião Zoom", "Curso", "Professor", "Reunião Recorrente", "Anfitriões Alternativos", "Status", "Link de Convite (Join URL)", "ID da Reunião", "Mensagem"]);
        var n = 2;
        foreach (var r in rows)
        {
            string[] v = [r.Email, r.Topico, r.Curso, r.Professor, r.Recorrente ? "Sim" : "Não", string.Join(", ", r.Anfitrioes), r.Status == "sucesso" ? "Sucesso" : "Erro", r.JoinUrl, r.MeetingId, r.Mensagem];
            for (var i = 0; i < v.Length; i++) ws.Cell(n, i + 1).SetValue(v[i]);
            ws.Range(n, 1, n, v.Length).Style.Fill.BackgroundColor = XLColor.FromHtml(r.Status == "sucesso" ? "#DFF5DF" : "#FBE0E0");
            n++;
        }
        ws.Columns().AdjustToContents();
        return Save(wb);
    }

    [GeneratedRegex(@"\s+")] private static partial Regex Spaces();
    [GeneratedRegex(@"\(.*?\)")] private static partial Regex Paren();
}

public class BulkRow
{
    public int Row { get; init; }
    public string Email { get; init; } = "";
    public string Topico { get; init; } = "";
    public string Curso { get; init; } = "";
    public string Professor { get; init; } = "";
    public bool Recorrente { get; init; }
    public List<string> Anfitrioes { get; init; } = [];
    public string Status { get; set; } = "pendente";
    public string Mensagem { get; set; } = "";
    public string JoinUrl { get; set; } = "";
    public string MeetingId { get; set; } = "";
}

public class BulkJob
{
    public required string Id { get; init; }
    public DateTime CreatedAt { get; init; } = DateTime.UtcNow;
    public required List<BulkRow> Rows { get; init; }
    public bool Finished { get; set; }
    public byte[]? ResultFile { get; set; }
}

public static class MeetingStore
{
    /// <summary>Upsert pelo id do Zoom; o horário original da reunião é preservado em atualizações.</summary>
    public static async Task SaveAsync(AppDbContext db, string zoomId, string host, string topic, string curso, string professor, bool recurring,
        string? joinUrl, string? startUrl, DateTime? createdAt, IEnumerable<string> alternativeHosts)
    {
        var m = await db.Meetings.Include(x => x.AlternativeHosts).FirstOrDefaultAsync(x => x.ZoomMeetingId == zoomId);
        if (m is null) db.Meetings.Add(m = new Meeting { ZoomMeetingId = zoomId, ScheduledAt = createdAt ?? DateTime.UtcNow, CreatedAt = DateTime.UtcNow });
        m.HostEmail = host; m.Topic = topic; m.Curso = curso.Length > 0 ? curso : null; m.Professor = professor.Length > 0 ? professor : null;
        m.Recurring = recurring; m.JoinUrl = joinUrl; m.StartUrl = startUrl; m.UpdatedAt = DateTime.UtcNow;
        foreach (var e in alternativeHosts.Select(x => x.Trim()).Where(x => x.Length > 0).Distinct(StringComparer.OrdinalIgnoreCase))
            if (!m.AlternativeHosts.Any(a => a.Email.Equals(e, StringComparison.OrdinalIgnoreCase))) m.AlternativeHosts.Add(new AlternativeHost { Email = e, CreatedAt = DateTime.UtcNow });
        await db.SaveChangesAsync();
    }

    public static DateTime? ParseDate(JsonNode? n) =>
        n?.ToString() is { Length: > 0 } s && DateTimeOffset.TryParse(s, CultureInfo.InvariantCulture, DateTimeStyles.AssumeUniversal, out var d) ? d.UtcDateTime : null;
}

/// <summary>Criação em lote em segundo plano (substitui Bus::batch do Laravel). Estado em memória: vale para uma única instância da API.</summary>
public class BulkMeetingService(IServiceScopeFactory scopes, IConfiguration config, ILogger<BulkMeetingService> log)
{
    private readonly ConcurrentDictionary<string, BulkJob> _jobs = new();

    public BulkJob? Get(string id) => _jobs.GetValueOrDefault(id);

    public BulkJob Start(List<SheetRow> sheet)
    {
        foreach (var old in _jobs.Values.Where(j => j.CreatedAt < DateTime.UtcNow.AddHours(-24)).ToList()) _jobs.TryRemove(old.Id, out _);
        var job = new BulkJob
        {
            Id = Guid.NewGuid().ToString("N"),
            Rows = sheet.Select(r => new BulkRow { Row = r.Row, Email = r.Email, Topico = r.Topico, Curso = r.Curso, Professor = r.Professor, Recorrente = r.Recorrente, Anfitrioes = r.Anfitrioes }).ToList(),
        };
        _jobs[job.Id] = job;
        _ = Task.Run(() => RunAsync(job));
        return job;
    }

    private async Task RunAsync(BulkJob job)
    {
        var delay = config.GetValue("Zoom:BulkDelayMs", 1000);
        try
        {
            foreach (var row in job.Rows)
            {
                row.Status = "processando";
                try
                {
                    if (row.Email.Length == 0 || row.Topico.Length == 0) throw new ZoomApiException("Linha sem E-mail ou Reunião Zoom preenchida.");
                    await using var scope = scopes.CreateAsyncScope();
                    var zoom = scope.ServiceProvider.GetRequiredService<ZoomClient>();
                    var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();
                    var data = await zoom.CreateMeetingAsync(row.Email, row.Topico, row.Recorrente, row.Anfitrioes, ZoomAgenda.Build(row.Curso, row.Professor));
                    row.JoinUrl = data["join_url"]?.ToString() ?? "";
                    row.MeetingId = data["id"]?.ToString() ?? "";
                    await MeetingStore.SaveAsync(db, row.MeetingId, row.Email, row.Topico, row.Curso, row.Professor, row.Recorrente,
                        row.JoinUrl, data["start_url"]?.ToString(), MeetingStore.ParseDate(data["created_at"]), row.Anfitrioes);
                    row.Status = "sucesso"; row.Mensagem = "Reunião criada com sucesso.";
                }
                catch (ZoomApiException e) { row.Status = "erro"; row.Mensagem = e.Message; }
                catch (Exception e) { log.LogError(e, "Erro inesperado na linha {Row}", row.Row); row.Status = "erro"; row.Mensagem = "Erro inesperado ao processar a linha."; }
                if (delay > 0) await Task.Delay(delay);
            }
        }
        finally
        {
            job.ResultFile = MeetingSheets.Result(job.Rows);
            job.Finished = true;
        }
    }
}

/// <summary>Importa do Zoom reuniões criadas fora do painel (porta do BackfillZoomMeetingsJob).</summary>
public class BackfillService(IServiceScopeFactory scopes, IConfiguration config, ILogger<BackfillService> log)
{
    public class State
    {
        public bool Running { get; set; }
        public bool Finished { get; set; }
        public int TotalHosts { get; set; }
        public int HostsProcessados { get; set; }
        public int Encontradas { get; set; }
        public int Novas { get; set; }
        public List<string> Avisos { get; set; } = [];
        public string? ErroFatal { get; set; }
    }

    private readonly object _lock = new();
    public State? Status { get; private set; }
    public bool Running => Status?.Running ?? false;

    public bool TryStart(List<string> hosts)
    {
        State state;
        lock (_lock)
        {
            if (Running) return false;
            Status = state = new State { Running = true, TotalHosts = hosts.Count };
        }
        _ = Task.Run(() => RunAsync(state, hosts));
        return true;
    }

    private async Task RunAsync(State st, List<string> hosts)
    {
        var delay = config.GetValue("Zoom:BackfillDelayMs", 500);
        var cutoff = DateTime.UtcNow.AddDays(-config.GetValue("Zoom:BackfillDays", 60));
        try
        {
            await using var scope = scopes.CreateAsyncScope();
            var zoom = scope.ServiceProvider.GetRequiredService<ZoomClient>();
            var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();
            foreach (var host in hosts)
            {
                var candidates = new List<JsonNode>();
                string? next = null;
                do
                {
                    JsonNode page;
                    try { page = await zoom.ListUserMeetingsAsync(host, next); }
                    catch (ZoomApiException e) when (e.Status is not (0 or 401)) { st.Avisos.Add($"Falha ao listar reuniões de {host}: {e.Message}"); break; }
                    foreach (var m in page["meetings"] as JsonArray ?? [])
                        if (m is not null && MeetingStore.ParseDate(m["created_at"]) is { } c && c >= cutoff) candidates.Add(m);
                    next = page["next_page_token"]?.ToString() is { Length: > 0 } t ? t : null;
                    if (delay > 0) await Task.Delay(delay);
                } while (next is not null);

                st.Encontradas += candidates.Count;
                var ids = candidates.Select(m => m["id"]!.ToString()).ToList();
                var known = (await db.Meetings.Where(m => ids.Contains(m.ZoomMeetingId)).Select(m => m.ZoomMeetingId).ToListAsync()).ToHashSet();
                foreach (var cand in candidates.Where(m => !known.Contains(m["id"]!.ToString())))
                {
                    var id = cand["id"]!.ToString();
                    try
                    {
                        var d = await zoom.GetMeetingAsync(id);
                        var (curso, prof) = ZoomAgenda.Extract(d["agenda"]?.ToString());
                        var alts = Regex.Split(d["settings"]?["alternative_hosts"]?.ToString() ?? "", "[,;]+");
                        await MeetingStore.SaveAsync(db, d["id"]?.ToString() ?? id, d["host_email"]?.ToString() ?? host, d["topic"]?.ToString() ?? "", curso, prof,
                            d["type"]?.ToString() == "3", d["join_url"]?.ToString(), d["start_url"]?.ToString(), MeetingStore.ParseDate(d["created_at"]), alts);
                        st.Novas++;
                    }
                    catch (Exception e) when (e is ZoomApiException or DbUpdateException) { log.LogWarning(e, "Backfill: falha na reunião {Id}", id); db.ChangeTracker.Clear(); }
                    if (delay > 0) await Task.Delay(delay);
                }
                st.HostsProcessados++;
            }
        }
        catch (ZoomApiException e) { st.ErroFatal = $"Credenciais Zoom inválidas: {e.Message}"; }
        catch (Exception e) { log.LogError(e, "Backfill falhou"); st.ErroFatal = "Erro inesperado na atualização."; }
        finally { st.Running = false; st.Finished = true; }
    }
}
