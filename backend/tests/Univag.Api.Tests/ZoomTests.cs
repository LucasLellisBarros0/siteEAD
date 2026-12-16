using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text.Json;
using System.Text.Json.Nodes;
using ClosedXML.Excel;
using Microsoft.AspNetCore.Hosting;
using Microsoft.Extensions.DependencyInjection;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Tests;

/// <summary>Zoom falso: registra as chamadas e responde como a API real.</summary>
public class FakeZoomHandler : HttpMessageHandler
{
    public List<(HttpMethod Method, string Url, string Body)> Calls { get; } = [];
    private int _next = 1000;

    protected override async Task<HttpResponseMessage> SendAsync(HttpRequestMessage req, CancellationToken ct)
    {
        var body = req.Content is null ? "" : await req.Content.ReadAsStringAsync(ct);
        var url = req.RequestUri!.ToString();
        lock (Calls) Calls.Add((req.Method, url, body));
        static HttpResponseMessage Json(object o, HttpStatusCode code = HttpStatusCode.OK) => new(code) { Content = JsonContent.Create(o) };

        if (url.Contains("/oauth/token")) return Json(new { access_token = "tok" });
        if (req.Method == HttpMethod.Post && url.Contains("/users/") && url.EndsWith("/meetings"))
        {
            if (body.Contains("Falha")) return Json(new { message = "Invalid host" }, HttpStatusCode.BadRequest);
            var id = Interlocked.Increment(ref _next);
            return Json(new { id, join_url = $"https://zoom.us/j/{id}", start_url = "https://zoom.us/s/x", created_at = "2026-03-01T10:00:00Z" }, HttpStatusCode.Created);
        }
        if (req.Method == HttpMethod.Get && url.Contains("/users/") && url.Contains("/meetings"))
            return Json(new { meetings = new[] { new { id = 555, created_at = DateTime.UtcNow.AddDays(-2).ToString("O") }, new { id = 556, created_at = "2020-01-01T00:00:00Z" } } });
        if (req.Method == HttpMethod.Get && url.Contains("/meetings/555"))
            return Json(new { id = 555, host_email = "prof@x.com", topic = "Importada", type = 3, agenda = "Curso: ADS\nProfessor: Ana", join_url = "j", start_url = "s", created_at = DateTime.UtcNow.AddDays(-2).ToString("O"), settings = new { alternative_hosts = "a@x.com;b@x.com" } });
        if (req.Method == HttpMethod.Delete) return new HttpResponseMessage(HttpStatusCode.NoContent);
        if (req.Method == HttpMethod.Patch) return new HttpResponseMessage(HttpStatusCode.NoContent);
        return new HttpResponseMessage(HttpStatusCode.NotFound) { Content = JsonContent.Create(new { message = "nope" }) };
    }
}

public class ZoomFactory : ApiFactory
{
    public FakeZoomHandler Zoom { get; } = new();
    public string HostsFile { get; } = Path.Combine(Path.GetTempPath(), $"hosts-{Guid.NewGuid():N}.txt");

    protected override void ConfigureWebHost(IWebHostBuilder builder)
    {
        base.ConfigureWebHost(builder);
        File.WriteAllText(HostsFile, "# hosts\nprof@x.com\n");
        builder.UseSetting("Zoom:AccountId", "acc");
        builder.UseSetting("Zoom:ClientId", "cid");
        builder.UseSetting("Zoom:ClientSecret", "sec");
        builder.UseSetting("Zoom:BulkDelayMs", "0");
        builder.UseSetting("Zoom:BackfillDelayMs", "0");
        builder.UseSetting("Zoom:HostsFile", HostsFile);
        builder.ConfigureServices(s => s.AddHttpClient<ZoomClient>().ConfigurePrimaryHttpMessageHandler(() => Zoom));
    }
}

public class ZoomTests : IClassFixture<ZoomFactory>
{
    private readonly ZoomFactory _f;
    private readonly HttpClient _admin;

    public ZoomTests(ZoomFactory f)
    {
        _f = f;
        f.Seed(db =>
        {
            if (db.Users.Any()) return;
            db.Users.Add(new User { Username = "admin", Role = "admin", Email = "a@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
        });
        _admin = f.CreateClient();
        var r = _admin.PostAsJsonAsync("/api/auth/login", new { username = "admin", password = "secret123" }).Result;
        _admin.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", r.Content.ReadFromJsonAsync<JsonElement>().Result.GetProperty("token").GetString());
    }

    private static byte[] Sheet(params string[][] rows)
    {
        using var wb = new XLWorkbook();
        var ws = wb.AddWorksheet("Reuniões");
        string[] head = ["E-mail", "Reunião Zoom", "Curso (opcional)", "Professor (opcional)", "Reunião Recorrente (Sim/Não)", "Anfitrião Alternativo 1"];
        for (var i = 0; i < head.Length; i++) ws.Cell(1, i + 1).Value = head[i];
        for (var r = 0; r < rows.Length; r++) for (var c = 0; c < rows[r].Length; c++) ws.Cell(r + 2, c + 1).Value = rows[r][c];
        using var ms = new MemoryStream();
        wb.SaveAs(ms);
        return ms.ToArray();
    }

    private async Task<JsonElement> Json(HttpResponseMessage r) => await r.Content.ReadFromJsonAsync<JsonElement>();

    private async Task<JsonElement> WaitBulk(string id)
    {
        for (var i = 0; i < 100; i++)
        {
            var p = await Json(await _admin.GetAsync($"/api/admin/zoom/bulk/{id}"));
            if (p.GetProperty("finished").GetBoolean()) return p;
            await Task.Delay(50);
        }
        throw new TimeoutException("lote não terminou");
    }

    [Fact]
    public async Task Requires_auth_and_reports_configuration()
    {
        Assert.Equal(HttpStatusCode.Unauthorized, (await _f.CreateClient().GetAsync("/api/admin/zoom/meetings")).StatusCode);
        Assert.True((await Json(await _admin.GetAsync("/api/admin/zoom/status"))).GetProperty("configured").GetBoolean());
    }

    [Fact]
    public async Task Bulk_creates_meetings_reports_row_errors_and_builds_result_file()
    {
        var xlsx = Sheet(
            ["prof@x.com", "Cálculo I", "ADS", "Ana", "Não", "coord@x.com"],
            ["", "", "", "", "", ""],
            ["prof2@x.com", "Falha aqui", "", "", "", ""],
            ["", "Sem email", "", "", "", ""]);
        using var form = new MultipartFormDataContent { { new ByteArrayContent(xlsx), "file", "lote.xlsx" } };
        var start = await _admin.PostAsync("/api/admin/zoom/bulk", form);
        Assert.Equal(HttpStatusCode.Accepted, start.StatusCode);
        var id = (await Json(start)).GetProperty("id").GetString()!;

        var p = await WaitBulk(id);
        var rows = p.GetProperty("rows").EnumerateArray().ToList();
        Assert.Equal(3, rows.Count);   // linha vazia ignorada
        Assert.Equal("sucesso", rows[0].GetProperty("status").GetString());
        Assert.Equal("erro", rows[1].GetProperty("status").GetString());
        Assert.Contains("Invalid host", rows[1].GetProperty("mensagem").GetString());
        Assert.Contains("sem E-mail", rows[2].GetProperty("mensagem").GetString());

        // payload enviado ao Zoom: não recorrente (type 1), agenda e anfitrião alternativo
        var create = _f.Zoom.Calls.First(c => c.Method == HttpMethod.Post && c.Body.Contains("Cálculo") || c.Body.Contains("C\\u00E1lculo"));
        var sent = JsonNode.Parse(create.Body)!;
        Assert.Equal(1, sent["type"]!.GetValue<int>());
        Assert.Equal("Curso: ADS\nProfessor: Ana", sent["agenda"]!.GetValue<string>());
        Assert.Equal("coord@x.com", sent["settings"]!["alternative_hosts"]!.GetValue<string>());

        // listagem local + resultado em planilha
        var list = await Json(await _admin.GetAsync("/api/admin/zoom/meetings?topico=lculo"));
        Assert.Equal(1, list.GetProperty("total").GetInt32());
        Assert.Contains("coord@x.com", list.GetProperty("items")[0].GetProperty("alternativeHosts").ToString());
        var result = await _admin.GetByteArrayAsync($"/api/admin/zoom/bulk/{id}/result");
        using var wb = new XLWorkbook(new MemoryStream(result));
        Assert.Equal("Sucesso", wb.Worksheet(1).Cell(2, 7).GetString());
        Assert.Equal("Erro", wb.Worksheet(1).Cell(3, 7).GetString());
    }

    [Fact]
    public async Task Bulk_rejects_bad_files_and_missing_columns()
    {
        using var notXlsx = new MultipartFormDataContent { { new ByteArrayContent([1, 2, 3]), "file", "x.txt" } };
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsync("/api/admin/zoom/bulk", notXlsx)).StatusCode);
        using var garbage = new MultipartFormDataContent { { new ByteArrayContent([1, 2, 3]), "file", "x.xlsx" } };
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsync("/api/admin/zoom/bulk", garbage)).StatusCode);

        using var wb = new XLWorkbook();
        wb.AddWorksheet("a").Cell(1, 1).Value = "Outra coisa";
        using var ms = new MemoryStream(); wb.SaveAs(ms);
        using var noCols = new MultipartFormDataContent { { new ByteArrayContent(ms.ToArray()), "file", "x.xlsx" } };
        var r = await _admin.PostAsync("/api/admin/zoom/bulk", noCols);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, r.StatusCode);
        Assert.Contains("Colunas obrigatórias", (await Json(r)).ToString());

        var template = await _admin.GetByteArrayAsync("/api/admin/zoom/bulk/template");
        using var t = new XLWorkbook(new MemoryStream(template));
        Assert.Equal("E-mail", t.Worksheet(1).Cell(1, 1).GetString());
    }

    [Fact]
    public async Task Edit_and_delete_go_to_zoom_first()
    {
        _f.Seed(db => db.Meetings.Add(new Meeting { ZoomMeetingId = "777", HostEmail = "h@x.com", Topic = "Velha", ScheduledAt = DateTime.UtcNow }));
        var id = (await Json(await _admin.GetAsync("/api/admin/zoom/meetings?hostEmail=h@x.com"))).GetProperty("items")[0].GetProperty("id").GetInt64();

        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync($"/api/admin/zoom/meetings/{id}", new { topic = "" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync($"/api/admin/zoom/meetings/{id}", new { topic = "Nova", alternativeHosts = "nao-e-email" })).StatusCode);
        var ok = await _admin.PutAsJsonAsync($"/api/admin/zoom/meetings/{id}", new { topic = "Nova", curso = "ADS", professor = "Ana", alternativeHosts = "x@x.com\ny@x.com" });
        Assert.Equal(HttpStatusCode.OK, ok.StatusCode);
        Assert.Equal("Nova", (await Json(ok)).GetProperty("topic").GetString());
        Assert.Contains(_f.Zoom.Calls, c => c.Method == HttpMethod.Patch && c.Url.EndsWith("/meetings/777"));

        Assert.Equal(HttpStatusCode.NoContent, (await _admin.DeleteAsync($"/api/admin/zoom/meetings/{id}")).StatusCode);
        Assert.Equal(HttpStatusCode.NotFound, (await _admin.DeleteAsync($"/api/admin/zoom/meetings/{id}")).StatusCode);
    }

    [Fact]
    public async Task Backfill_imports_only_recent_unknown_meetings()
    {
        var start = await _admin.PostAsync("/api/admin/zoom/backfill", null);
        Assert.Equal(HttpStatusCode.Accepted, start.StatusCode);
        JsonElement st = default;
        for (var i = 0; i < 100; i++)
        {
            st = (await Json(await _admin.GetAsync("/api/admin/zoom/backfill"))).GetProperty("status");
            if (st.GetProperty("finished").GetBoolean()) break;
            await Task.Delay(50);
        }
        Assert.Equal(1, st.GetProperty("encontradas").GetInt32());   // a de 2020 fica fora da janela
        Assert.Equal(1, st.GetProperty("novas").GetInt32());

        var m = (await Json(await _admin.GetAsync("/api/admin/zoom/meetings?topico=Importada"))).GetProperty("items")[0];
        Assert.Equal("ADS", m.GetProperty("curso").GetString());
        Assert.Equal("Ana", m.GetProperty("professor").GetString());
        Assert.True(m.GetProperty("recurring").GetBoolean());
        Assert.Equal(2, m.GetProperty("alternativeHosts").GetArrayLength());   // "a;b" separado por ; e ,
    }
}

public class ZoomUnitTests
{
    [Fact]
    public void Agenda_roundtrip()
    {
        Assert.Null(ZoomAgenda.Build("", ""));
        var a = ZoomAgenda.Build("ADS", "Ana");
        Assert.Equal(("ADS", "Ana"), ZoomAgenda.Extract(a));
        Assert.Equal(("", ""), ZoomAgenda.Extract(null));
    }

    [Fact]
    public void Header_normalization_ignores_accents_and_parentheses()
    {
        Assert.Equal("reuniao zoom", MeetingSheets.Normalize("  Reunião   Zoom "));
    }
}
