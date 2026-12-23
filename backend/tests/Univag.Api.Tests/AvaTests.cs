using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text.Json;
using Univag.Api.Data;

namespace Univag.Api.Tests;

public class AvaTests : IClassFixture<ApiFactory>
{
    private readonly HttpClient _anon, _admin, _editor;

    public AvaTests(ApiFactory f)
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

    private static object Sheet(string term) => new
    {
        term,
        courses = new[] { new { code = "EDF", name = "Educação Física - Bacharelado", area = "Saúde" } },
        offerings = new[]
        {
            new { phase = 1, groupLabel = "Saúde/Humanas", courseCode = "EDF", disciplineName = "Filosofia", moodleId = "2-9-1", classType = "d/ mãe", classLetter = "A", status = "Pronto no AVA", linkSent = "Enviado", source = "Estágio Novo" },
            new { phase = 2, groupLabel = "Saúde/Humanas", courseCode = "EDF", disciplineName = "Anatomia", moodleId = "2-9-2", classType = "Percorre", classLetter = "A", status = "Pendente", linkSent = "Pendente", source = "Sagah" },
        },
        recorded = new[] { new { phase = 1, disciplineName = "Filosofia", courseName = "Educação Física - Bacharelado", moodleId = "2-9-1",
            slots = new[] { new { slot = 1, weekLabel = "Semana 1", interactionDate = "2026-08-29T00:00:00", status = "Concluída" }, new { slot = 2, weekLabel = "Semana 2", interactionDate = "2026-09-05T00:00:00", status = "Status Novo" } } } },
        controls = new[] { new { phase = 1, courseName = "Educação Física - Bacharelado", responsible = "Ana", contentsStatus = "✅ Enviado" } },
        termDates = new[] { new { modality = "Presencial", audience = "Calouros", startDate = "2026-02-19T00:00:00" } },
        formats = new[] { new { courseName = "Administração", presencialNoturno = "✔ Noturno", eadDigital = "✔ Noturno" } },
    };

    [Fact]
    public async Task Requires_auth()
    {
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/ava/offerings")).StatusCode);
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/ava/meta")).StatusCode);
    }

    [Fact]
    public async Task Default_options_are_seeded()
    {
        var meta = await Json(await _editor.GetAsync("/api/admin/ava/meta"));
        var status = meta.GetProperty("options").GetProperty("status").EnumerateArray().Select(o => o.GetProperty("name").GetString()).ToList();
        Assert.Contains("Pronto no AVA", status);
        Assert.Contains("Falta Link", status);
    }

    [Fact]
    public async Task Import_is_admin_only_and_blocks_reimport_without_replace()
    {
        Assert.Equal(HttpStatusCode.Forbidden, (await _editor.PostAsJsonAsync("/api/admin/ava/import", Sheet("2099/1"))).StatusCode);
        var ok = await _admin.PostAsJsonAsync("/api/admin/ava/import", Sheet("2099/1"));
        Assert.Equal(HttpStatusCode.OK, ok.StatusCode);
        var r = await Json(ok);
        Assert.Equal(2, r.GetProperty("offerings").GetInt32());
        Assert.Equal(HttpStatusCode.Conflict, (await _admin.PostAsJsonAsync("/api/admin/ava/import", Sheet("2099/1"))).StatusCode);
        var again = await _admin.PostAsJsonAsync("/api/admin/ava/import?replace=true", Sheet("2099/1"));
        Assert.Equal(HttpStatusCode.OK, again.StatusCode);

        var meta = await Json(await _admin.GetAsync("/api/admin/ava/meta"));
        Assert.Contains(meta.GetProperty("options").GetProperty("source").EnumerateArray(), o => o.GetProperty("name").GetString() == "Estágio Novo"); // valor novo vira opção
        var term = meta.GetProperty("terms").EnumerateArray().First(t => t.GetProperty("name").GetString() == "2099/1").GetProperty("id").GetInt64();
        var list = await Json(await _admin.GetAsync($"/api/admin/ava/offerings?termId={term}"));
        Assert.Equal(2, list.GetProperty("total").GetInt32()); // replace não duplica
        var first = list.GetProperty("data").EnumerateArray().First(o => o.GetProperty("disciplineName").GetString() == "Filosofia");
        Assert.Equal("D/ Mãe", first.GetProperty("classType").GetString()); // normalizado
        Assert.Equal("EDF", first.GetProperty("courseCode").GetString());
        var rec = await Json(await _admin.GetAsync($"/api/admin/ava/recorded?termId={term}"));
        Assert.Equal(2, rec.GetProperty("data")[0].GetProperty("slots").GetArrayLength());
    }

    [Fact]
    public async Task Offering_crud_and_quick_field_update()
    {
        await _admin.PostAsJsonAsync("/api/admin/ava/import?replace=true", Sheet("2099/2"));
        var meta = await Json(await _admin.GetAsync("/api/admin/ava/meta"));
        var term = meta.GetProperty("terms").EnumerateArray().First(t => t.GetProperty("name").GetString() == "2099/2").GetProperty("id").GetInt64();

        var bad = await _editor.PostAsJsonAsync("/api/admin/ava/offerings", new { termId = term, phase = 1, disciplineName = "X", status = "Inexistente" });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, bad.StatusCode);

        var created = await _editor.PostAsJsonAsync("/api/admin/ava/offerings", new { termId = term, phase = 1, disciplineName = "Fisiologia", status = "pendente", visibility = "Mostrar" });
        Assert.Equal(HttpStatusCode.Created, created.StatusCode);
        var o = await Json(created);
        var id = o.GetProperty("id").GetInt64();
        Assert.Equal("Pendente", o.GetProperty("status").GetString());

        var patch = await _editor.PatchAsJsonAsync($"/api/admin/ava/offerings/{id}/field", new { field = "status", value = "Pronto no AVA" });
        Assert.Equal("Pronto no AVA", (await Json(patch)).GetProperty("status").GetString());
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PatchAsJsonAsync($"/api/admin/ava/offerings/{id}/field", new { field = "status", value = "Nada" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _editor.PatchAsJsonAsync($"/api/admin/ava/offerings/{id}/field", new { field = "naoExiste", value = "x" })).StatusCode);

        var dash = await Json(await _editor.GetAsync($"/api/admin/ava/dashboard?termId={term}"));
        Assert.Equal(3, dash.GetProperty("totals").GetProperty("offerings").GetInt32());

        Assert.Equal(HttpStatusCode.NoContent, (await _editor.DeleteAsync($"/api/admin/ava/offerings/{id}")).StatusCode);
    }

    [Fact]
    public async Task Recorded_save_replaces_slots()
    {
        await _admin.PostAsJsonAsync("/api/admin/ava/import?replace=true", Sheet("2099/3"));
        var meta = await Json(await _admin.GetAsync("/api/admin/ava/meta"));
        var term = meta.GetProperty("terms").EnumerateArray().First(t => t.GetProperty("name").GetString() == "2099/3").GetProperty("id").GetInt64();
        var res = await _editor.PostAsJsonAsync("/api/admin/ava/recorded", new { termId = term, phase = 2, disciplineName = "Teste", slots = new object[] { new { slot = 1, weekLabel = "Semana 1", status = "Concluída" }, new { slot = 7, weekLabel = "x" } } });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, res.StatusCode);
        var ok = await _editor.PostAsJsonAsync("/api/admin/ava/recorded", new { termId = term, phase = 2, disciplineName = "Teste", slots = new[] { new { slot = 1, weekLabel = "Semana 1", status = "Concluída" } } });
        Assert.Equal(HttpStatusCode.Created, ok.StatusCode);
        var id = (await Json(ok)).GetProperty("id").GetInt64();
        var upd = await _editor.PutAsJsonAsync($"/api/admin/ava/recorded/{id}", new { termId = term, phase = 2, disciplineName = "Teste", slots = new object[] { new Dictionary<string, object?> { ["slot"] = 1, ["weekLabel"] = null, ["status"] = null }, new { slot = 2, weekLabel = "Semana 2", status = "Pendente" } } });
        var slots = (await Json(upd)).GetProperty("slots");
        Assert.Equal(1, slots.GetArrayLength());
        Assert.Equal(2, slots[0].GetProperty("slot").GetInt32());
    }

    [Fact]
    public async Task Option_rename_cascades_and_delete_is_blocked_when_in_use()
    {
        await _admin.PostAsJsonAsync("/api/admin/ava/import?replace=true", Sheet("2099/4"));
        var all = await Json(await _admin.GetAsync("/api/admin/ava/options?pageSize=500"));
        var opt = all.EnumerateArray().First(o => o.GetProperty("kind").GetString() == "status" && o.GetProperty("name").GetString() == "Pronto no AVA");
        var id = opt.GetProperty("id").GetInt64();
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.DeleteAsync($"/api/admin/ava/options/{id}")).StatusCode);
        var put = await _admin.PutAsJsonAsync($"/api/admin/ava/options/{id}", new { kind = "status", name = "Concluído no AVA", color = "#16a34a", isDone = true, sortOrder = 9, active = true });
        Assert.Equal(HttpStatusCode.OK, put.StatusCode);
        var meta = await Json(await _admin.GetAsync("/api/admin/ava/meta"));
        var term = meta.GetProperty("terms").EnumerateArray().First(t => t.GetProperty("name").GetString() == "2099/4").GetProperty("id").GetInt64();
        var list = await Json(await _admin.GetAsync($"/api/admin/ava/offerings?termId={term}"));
        Assert.Contains(list.GetProperty("data").EnumerateArray(), o => o.GetProperty("status").GetString() == "Concluído no AVA");
        await _admin.PutAsJsonAsync($"/api/admin/ava/options/{id}", new { kind = "status", name = "Pronto no AVA", color = "#16a34a", isDone = true, sortOrder = 9, active = true });
    }

    [Fact]
    public async Task Pending_and_links_reports_list_only_open_items()
    {
        await _admin.PostAsJsonAsync("/api/admin/ava/import?replace=true", Sheet("2099/5"));
        var meta = await Json(await _admin.GetAsync("/api/admin/ava/meta"));
        var term = meta.GetProperty("terms").EnumerateArray().First(t => t.GetProperty("name").GetString() == "2099/5").GetProperty("id").GetInt64();
        // Sheet: Filosofia = Pronto no AVA + link Enviado (resolvida); Anatomia = Pendente + link Pendente
        var pend = await Json(await _editor.GetAsync($"/api/admin/ava/reports/pending?termId={term}"));
        var names = pend.GetProperty("rows").EnumerateArray().Select(r => r.GetProperty("disciplineName").GetString()).ToList();
        Assert.Contains("Anatomia", names);
        Assert.DoesNotContain("Filosofia", names);
        var links = await Json(await _editor.GetAsync($"/api/admin/ava/reports/links?termId={term}"));
        var lrow = links.GetProperty("rows").EnumerateArray().First(r => r.GetProperty("disciplineName").GetString() == "Anatomia");
        Assert.True(lrow.GetProperty("pendingSend").GetBoolean());
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/ava/reports/pending")).StatusCode);
    }

    [Fact]
    public async Task Recorded_funnel_and_issues_reports()
    {
        var sheet = new
        {
            term = "2099/6",
            courses = new[] { new { code = "EDF", name = "Educação Física - Bacharelado", area = "Saúde" } },
            offerings = new[]
            {
                new { phase = 1, courseCode = "EDF", disciplineName = "Sem Moodle", moodleId = (string?)null, classType = "D/ Filha", status = "Pronto no AVA", linkSent = "Pendente" },
                new { phase = 1, courseCode = "EDF", disciplineName = "Ok", moodleId = (string?)"1-2-3", classType = "D/ Mãe", status = "Pronto no AVA", linkSent = "Enviado" },
            },
            recorded = new[] { new { phase = 1, disciplineName = "Ok", courseName = "EDF", moodleId = "1-2-3", slots = new[] {
                new { slot = 1, weekLabel = "Semana 1", interactionDate = "2020-01-10T00:00:00", status = "Pendente" },
                new { slot = 2, weekLabel = "Semana 2", interactionDate = "2999-01-10T00:00:00", status = "Em execução" },
                new { slot = 3, weekLabel = "Semana 3", interactionDate = "2020-01-10T00:00:00", status = "Concluída" } } } },
            controls = new[] { new { phase = 1, courseName = "Educação Física - Bacharelado", responsible = "Ana", contentsStatus = "✅ Enviado", offersStatus = "✅ Enviado", schedulesStatus = "Aguardando" } },
        };
        Assert.Equal(HttpStatusCode.OK, (await _admin.PostAsJsonAsync("/api/admin/ava/import?replace=true", sheet)).StatusCode);
        var meta = await Json(await _admin.GetAsync("/api/admin/ava/meta"));
        var term = meta.GetProperty("terms").EnumerateArray().First(t => t.GetProperty("name").GetString() == "2099/6").GetProperty("id").GetInt64();

        var rec = (await Json(await _editor.GetAsync($"/api/admin/ava/reports/recorded?termId={term}"))).GetProperty("rows").EnumerateArray().ToList();
        Assert.Equal(2, rec.Count);                                   // concluída não entra
        Assert.True(rec[0].GetProperty("overdue").GetBoolean());      // vencida vem primeiro
        Assert.False(rec[1].GetProperty("overdue").GetBoolean());

        var fun = (await Json(await _editor.GetAsync($"/api/admin/ava/reports/funnel?termId={term}"))).GetProperty("rows").EnumerateArray().First();
        Assert.Equal(2, fun.GetProperty("offerings").GetInt32());
        Assert.False(fun.GetProperty("complete").GetBoolean());       // cronograma ainda "Aguardando"

        var issues = (await Json(await _editor.GetAsync($"/api/admin/ava/reports/issues?termId={term}"))).GetProperty("rows").EnumerateArray().Select(r => r.GetProperty("code").GetString()).ToList();
        Assert.Contains("sem-moodle", issues);
        Assert.Contains("pronta-sem-link", issues);
        Assert.Contains("filha-sem-curso", issues);
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync("/api/admin/ava/reports/issues")).StatusCode);
    }
}
