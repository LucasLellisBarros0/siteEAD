using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text.Json;
using Univag.Api.Data;

namespace Univag.Api.Tests;

public class MaterialsTests : IClassFixture<ApiFactory>
{
    private readonly HttpClient _anon, _admin, _editor;

    public MaterialsTests(ApiFactory f)
    {
        f.Seed(db =>
        {
            if (db.Users.Any()) return;
            db.Users.Add(new User { Username = "admin", Role = "admin", Email = "a@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
            db.Users.Add(new User { Username = "editor", Role = "editor", Email = "e@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
        });
        _anon = f.CreateClient();
        _admin = Login(f, "admin");
        _editor = Login(f, "editor");
    }

    private static HttpClient Login(ApiFactory f, string user)
    {
        var c = f.CreateClient();
        var r = c.PostAsJsonAsync("/api/auth/login", new { username = user, password = "secret123" }).Result;
        c.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", r.Content.ReadFromJsonAsync<JsonElement>().Result.GetProperty("token").GetString());
        return c;
    }

    private static async Task<JsonElement> Json(HttpResponseMessage r) => await r.Content.ReadFromJsonAsync<JsonElement>();

    private static string? Item(JsonElement content, string type) =>
        content.GetProperty("items").EnumerateArray().FirstOrDefault(i => i.GetProperty("type").GetString() == type).GetProperty("status").GetString();

    private static readonly object Sheet = new
    {
        courses = new[] { new {
            name = "Pedagogia",
            disciplines = new[] { new {
                name = "Currículo", workloadHours = 60, author = "Mikael Maia", designer = "Romário", deadlineText = "2027/01", status = "Em Edição", notes = "obs",
                contents = new[] {
                    new { title = "Aula 1", phase = "1ª Fase", status = "Montagem da SAGAH", items = new Dictionary<string, string> { ["Desafio"] = "Montegem SAGAH", ["Infográfico"] = "Concluído" } },
                    new { title = "Aula 2", phase = "1ª Fase", status = "Pendente", items = new Dictionary<string, string>() },
                } } },
        } },
        contracts = new[] { new { discipline = "Currículo", author = "Mikael Maia", cpf = "123.456.789-09", course = "Pedagogia", year = 2024 } },
    };

    [Fact]
    public async Task Requires_auth()
    {
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/materials/contents")).StatusCode);
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/materials/courses")).StatusCode);
    }

    [Fact]
    public async Task Import_is_admin_only_and_repeatable_and_normalizes_status()
    {
        Assert.Equal(HttpStatusCode.Forbidden, (await _editor.PostAsJsonAsync("/api/admin/materials/import", Sheet)).StatusCode);
        Assert.Equal(HttpStatusCode.OK, (await _admin.PostAsJsonAsync("/api/admin/materials/import", Sheet)).StatusCode);   // (a classe compartilha o banco: outro teste pode ter importado antes)
        var again = await Json(await _admin.PostAsJsonAsync("/api/admin/materials/import", Sheet));
        Assert.Equal(0, again.GetProperty("contents").GetInt32());
        Assert.Equal(0, again.GetProperty("contracts").GetInt32());

        var list = await Json(await _editor.GetAsync("/api/admin/materials/contents?q=Aula"));
        var row = list.GetProperty("data").EnumerateArray().First(x => x.GetProperty("title").GetString() == "Aula 1");
        Assert.Equal("Montagem SAGAH", row.GetProperty("status").GetString());
        Assert.Equal("Montagem SAGAH", Item(row, "Desafio"));
        Assert.Equal("Mikael Maia", row.GetProperty("authorName").GetString());
        Assert.Equal("Romário", row.GetProperty("designerName").GetString());
    }

    [Fact]
    public async Task Cpf_is_visible_to_admin_only()
    {
        await _admin.PostAsJsonAsync("/api/admin/materials/import", Sheet);
        var asAdmin = await Json(await _admin.GetAsync("/api/admin/materials/people"));
        var asEditor = await Json(await _editor.GetAsync("/api/admin/materials/people"));
        Assert.Contains("123.456.789-09", asAdmin.ToString());
        Assert.DoesNotContain("123.456.789-09", asEditor.ToString());
        Assert.Equal(HttpStatusCode.Forbidden, (await _editor.GetAsync("/api/admin/materials/author-contracts")).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PostAsJsonAsync("/api/admin/materials/people", new { name = "Fulano", cpf = "111" })).StatusCode);
    }

    [Fact]
    public async Task Content_crud_item_patch_and_dashboard()
    {
        var course = await Json(await _editor.PostAsJsonAsync("/api/admin/materials/courses", new { name = "Direito" }));
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PostAsJsonAsync("/api/admin/materials/courses", new { name = "Direito" })).StatusCode);
        var cid = course.GetProperty("id").GetInt64();
        var disc = await Json(await _editor.PostAsJsonAsync("/api/admin/materials/disciplines", new { courseId = cid, name = "Civil I", status = "Pendente" }));
        var did = disc.GetProperty("id").GetInt64();
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PostAsJsonAsync("/api/admin/materials/disciplines", new { courseId = cid, name = "Civil I" })).StatusCode);

        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PostAsJsonAsync("/api/admin/materials/contents", new { disciplineId = did, title = "", status = "Inventado" })).StatusCode);
        var created = await _editor.PostAsJsonAsync("/api/admin/materials/contents", new { disciplineId = did, title = "Contratos", phase = "2ª Fase", items = new Dictionary<string, string> { ["Desafio"] = "Pendente" } });
        Assert.True(created.StatusCode == HttpStatusCode.Created, await created.Content.ReadAsStringAsync());
        var id = (await Json(created)).GetProperty("id").GetInt64();
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PostAsJsonAsync("/api/admin/materials/contents", new { disciplineId = did, title = "Contratos" })).StatusCode);

        var patched = await Json(await _editor.PatchAsJsonAsync($"/api/admin/materials/contents/{id}/item", new { type = "Desafio", status = "Concluído" }));
        Assert.Equal("Concluído", Item(patched, "Desafio"));
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PatchAsJsonAsync($"/api/admin/materials/contents/{id}/item", new { type = "Foo", status = "Concluído" })).StatusCode);
        await _editor.PatchAsJsonAsync($"/api/admin/materials/contents/{id}/item", new { type = "_status", status = "Concluído" });

        var dash = await Json(await _editor.GetAsync("/api/admin/materials/dashboard"));
        var d = dash.GetProperty("courses").EnumerateArray().First(c => c.GetProperty("name").GetString() == "Direito");
        Assert.Equal(1, d.GetProperty("contents").GetInt32());
        Assert.Equal(1, d.GetProperty("done").GetInt32());

        Assert.Equal(HttpStatusCode.NoContent, (await _editor.DeleteAsync($"/api/admin/materials/contents/{id}")).StatusCode);
        Assert.Equal(HttpStatusCode.NotFound, (await _editor.GetAsync($"/api/admin/materials/contents/{id}")).StatusCode);
    }

    [Fact]
    public async Task Status_crud_rename_cascades_and_in_use_cannot_be_deleted()
    {
        var meta = await Json(await _editor.GetAsync("/api/admin/materials/meta"));
        Assert.Contains("Concluído", meta.GetProperty("statuses").ToString());   // cadastro inicial

        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PostAsJsonAsync("/api/admin/materials/statuses", new { name = "Novo", color = "azul" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PostAsJsonAsync("/api/admin/materials/statuses", new { name = "Pendente", color = "#112233" })).StatusCode);
        var st = await Json(await _editor.PostAsJsonAsync("/api/admin/materials/statuses", new { name = "Aguardando autor", color = "#112233", isDone = false }));
        var sid = st.GetProperty("id").GetInt64();

        var course = await Json(await _editor.PostAsJsonAsync("/api/admin/materials/courses", new { name = "Status-curso" }));
        var disc = await Json(await _editor.PostAsJsonAsync("/api/admin/materials/disciplines", new { courseId = course.GetProperty("id").GetInt64(), name = "D", status = "Aguardando autor" }));
        var content = await Json(await _editor.PostAsJsonAsync("/api/admin/materials/contents", new { disciplineId = disc.GetProperty("id").GetInt64(), title = "A1", status = "Aguardando autor", items = new Dictionary<string, string> { ["Desafio"] = "Aguardando autor" } }));
        var cid = content.GetProperty("id").GetInt64();

        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.DeleteAsync($"/api/admin/materials/statuses/{sid}")).StatusCode);   // em uso

        var renamed = await _editor.PutAsJsonAsync($"/api/admin/materials/statuses/{sid}", new { id = sid, name = "Com o autor", color = "#112233", isDone = true, active = true });
        Assert.Equal(HttpStatusCode.OK, renamed.StatusCode);
        var after = await Json(await _editor.GetAsync($"/api/admin/materials/contents/{cid}"));
        Assert.Equal("Com o autor", after.GetProperty("status").GetString());
        Assert.Equal("Com o autor", Item(after, "Desafio"));

        var dash = await Json(await _editor.GetAsync("/api/admin/materials/dashboard"));   // isDone = true passa a contar como concluído
        Assert.Equal(1, dash.GetProperty("courses").EnumerateArray().First(c => c.GetProperty("name").GetString() == "Status-curso").GetProperty("done").GetInt32());

        await _editor.DeleteAsync($"/api/admin/materials/contents/{cid}");
        await _editor.DeleteAsync($"/api/admin/materials/disciplines/{disc.GetProperty("id").GetInt64()}");
        Assert.Equal(HttpStatusCode.NoContent, (await _editor.DeleteAsync($"/api/admin/materials/statuses/{sid}")).StatusCode);
    }

    [Fact]
    public async Task Workload_report_computes_delivered_and_proportional_hours()
    {
        await _admin.PostAsJsonAsync("/api/admin/materials/import", Sheet);
        var rep = await Json(await _editor.GetAsync("/api/admin/materials/reports/workload"));
        var disc = rep.GetProperty("disciplines").EnumerateArray().First(d => d.GetProperty("name").GetString() == "Currículo");
        Assert.Equal(60, disc.GetProperty("workloadHours").GetInt32());
        var n = disc.GetProperty("contents").GetInt32();
        Assert.True(n >= 2);   // (a classe compartilha o banco: outros testes podem acrescentar conteúdos)
        var done = disc.GetProperty("done").GetInt32();
        // entregue só quando TODOS os conteúdos estão concluídos; proporcional = carga × concluídos / total
        Assert.Equal(done == n ? 60 : 0, disc.GetProperty("delivered").GetInt32());
        Assert.Equal(60.0 * done / n, disc.GetProperty("proportional").GetDouble(), 1);
        Assert.True(rep.GetProperty("totals").GetProperty("hours").GetInt32() >= 60);
        Assert.Contains(rep.GetProperty("people").EnumerateArray(), p => p.GetProperty("name").GetString() == "Mikael Maia");
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/materials/reports/workload")).StatusCode);
    }

    [Fact]
    public async Task Items_and_deadline_reports()
    {
        await _admin.PostAsJsonAsync("/api/admin/materials/import", Sheet);
        var discs = await Json(await _editor.GetAsync("/api/admin/materials/disciplines"));
        var did = discs.EnumerateArray().First(d => d.GetProperty("name").GetString() == "Currículo").GetProperty("id").GetInt64();
        var tag = "Prazo-" + Guid.NewGuid().ToString("N")[..6];
        Assert.Equal(HttpStatusCode.Created, (await _editor.PostAsJsonAsync("/api/admin/materials/contents", new { disciplineId = did, title = tag, deadlineText = "2020/1 (Maio)", status = "Pendente", items = new Dictionary<string, string> { ["Desafio"] = "Pendente" } })).StatusCode);
        Assert.Equal(HttpStatusCode.Created, (await _editor.PostAsJsonAsync("/api/admin/materials/contents", new { disciplineId = did, title = tag + "b", deadlineText = "2999", status = "Pendente" })).StatusCode);

        var dl = await Json(await _editor.GetAsync("/api/admin/materials/reports/deadlines"));
        var rows = dl.GetProperty("rows").EnumerateArray().ToList();
        var old = rows.First(r => r.GetProperty("title").GetString() == tag);
        Assert.True(old.GetProperty("overdue").GetBoolean());
        Assert.Equal("2020/1", old.GetProperty("period").GetString());
        Assert.True(old.GetProperty("daysLate").GetInt32() > 0);
        Assert.False(rows.First(r => r.GetProperty("title").GetString() == tag + "b").GetProperty("overdue").GetBoolean());

        var it = await Json(await _editor.GetAsync("/api/admin/materials/reports/items"));
        Assert.Contains(it.GetProperty("types").EnumerateArray(), t => t.GetProperty("type").GetString() == "Desafio" && t.GetProperty("pending").GetInt32() >= 1);
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/materials/reports/deadlines")).StatusCode);
    }

    [Fact]
    public async Task Contracts_report_is_admin_only_and_includes_cpf()
    {
        await _admin.PostAsJsonAsync("/api/admin/materials/import", Sheet);
        Assert.Equal(HttpStatusCode.Forbidden, (await _editor.GetAsync("/api/admin/materials/reports/contracts")).StatusCode);
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/materials/reports/contracts")).StatusCode);
        var rep = await Json(await _admin.GetAsync("/api/admin/materials/reports/contracts"));
        var mikael = rep.GetProperty("rows").EnumerateArray().First(r => r.GetProperty("name").GetString() == "Mikael Maia");
        Assert.False(string.IsNullOrEmpty(mikael.GetProperty("cpf").GetString()));
        Assert.True(mikael.GetProperty("contracts").GetArrayLength() >= 1);
        Assert.False(mikael.GetProperty("withoutContract").GetBoolean());
        var logs = await Json(await _admin.GetAsync("/api/admin/logs"));
        Assert.Contains("materials.contracts-report", logs.ToString());   // o acesso a CPF fica registrado
    }
}
