using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text.Json;
using Univag.Api.Data;

namespace Univag.Api.Tests;

public class ContentAdminTests : IClassFixture<ApiFactory>
{
    private readonly HttpClient _anon;
    private readonly HttpClient _admin;

    public ContentAdminTests(ApiFactory f)
    {
        f.Seed(db =>
        {
            if (db.Users.Any()) return;
            db.Users.Add(new User { Username = "admin", Role = "admin", Email = "a@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
        });
        _anon = f.CreateClient();
        _admin = f.CreateClient();
        var r = _admin.PostAsJsonAsync("/api/auth/login", new { username = "admin", password = "secret123" }).Result;
        var token = r.Content.ReadFromJsonAsync<JsonElement>().Result.GetProperty("token").GetString();
        _admin.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", token);
    }

    private static async Task<JsonElement> Json(HttpResponseMessage r) => await r.Content.ReadFromJsonAsync<JsonElement>();

    [Fact]
    public async Task Requires_auth()
    {
        foreach (var url in new[] { "/api/admin/calendar/events", "/api/admin/faqs", "/api/admin/manuals", "/api/admin/manual-categories" })
            Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync(url)).StatusCode);
    }

    [Fact]
    public async Task Calendar_category_gets_slug_and_event_validates_dates()
    {
        var cat = await Json(await _admin.PostAsJsonAsync("/api/admin/calendar/categories", new { name = "Provas", colorPrimary = "#ff0000" }));
        Assert.Equal($"cat_{cat.GetProperty("id").GetInt64()}", cat.GetProperty("slug").GetString());
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsJsonAsync("/api/admin/calendar/categories", new { name = "x", colorPrimary = "red" })).StatusCode);

        var bad = await _admin.PostAsJsonAsync("/api/admin/calendar/events", new { title = "P1", dateStart = "2026-05-10", dateEnd = "2026-05-01", category = "other" });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, bad.StatusCode);
        var ok = await _admin.PostAsJsonAsync("/api/admin/calendar/events", new { title = "P1", dateStart = "2026-05-10", dateEnd = "2026-05-12", category = cat.GetProperty("slug").GetString() });
        Assert.Equal(HttpStatusCode.Created, ok.StatusCode);

        var pub = await Json(await _anon.GetAsync("/api/calendar"));
        Assert.Contains("P1", pub.ToString());

        Assert.Equal(HttpStatusCode.OK, (await _admin.DeleteAsync("/api/admin/calendar/events")).StatusCode);
        Assert.Equal(0, (await Json(await _admin.GetAsync("/api/admin/calendar/events"))).GetArrayLength());
    }

    [Fact]
    public async Task Faq_crud_and_category_slug()
    {
        var cat = await Json(await _admin.PostAsJsonAsync("/api/admin/faq-categories", new { name = "Matrícula" }));
        Assert.StartsWith("faq_", cat.GetProperty("slug").GetString());
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsJsonAsync("/api/admin/faqs", new { question = "", answer = "a", category = "x" })).StatusCode);
        var faq = await Json(await _admin.PostAsJsonAsync("/api/admin/faqs", new { question = "Como?", answer = "Assim.", category = cat.GetProperty("slug").GetString() }));
        var id = faq.GetProperty("id").GetInt64();
        var toggled = await Json(await _admin.PostAsync($"/api/admin/faqs/{id}/toggle", null));
        Assert.False(toggled.GetProperty("active").GetBoolean());
        Assert.Equal(HttpStatusCode.NoContent, (await _admin.DeleteAsync($"/api/admin/faqs/{id}")).StatusCode);
    }

    [Fact]
    public async Task Manual_categories_and_cascade()
    {
        var r = await _admin.PostAsJsonAsync("/api/admin/manual-categories", new { key = "Prof Tutor!", title = "Professores" });
        Assert.Equal(HttpStatusCode.OK, r.StatusCode);
        Assert.Equal("proftutor", (await Json(r)).GetProperty("key").GetString());
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsJsonAsync("/api/admin/manual-categories", new { key = "proftutor", title = "Dup" })).StatusCode);

        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsJsonAsync("/api/admin/manuals", new { title = "M", category = "nao-existe", mediaType = "pdf" })).StatusCode);
        var m = await _admin.PostAsJsonAsync("/api/admin/manuals", new { title = "Guia", category = "proftutor", mediaType = "video", videoUrl = "https://youtu.be/dQw4w9WgXcQ" });
        Assert.Equal(HttpStatusCode.Created, m.StatusCode);

        Assert.Equal(HttpStatusCode.NoContent, (await _admin.DeleteAsync("/api/admin/manual-categories/proftutor")).StatusCode);
        Assert.DoesNotContain("Guia", (await _admin.GetAsync("/api/admin/manuals")).Content.ReadAsStringAsync().Result);

        var cfg = await _admin.PutAsJsonAsync("/api/admin/manual-page", new { title = "Manuais", intro = "Oi" });
        Assert.Equal(HttpStatusCode.OK, cfg.StatusCode);
        Assert.Equal("Manuais", (await Json(await _admin.GetAsync("/api/admin/manual-page"))).GetProperty("title").GetString());
    }

    private static readonly byte[] Png = [0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 0, 0, 0, 0, 0, 0];

    private async Task<string> Upload(string folder)
    {
        using var form = new MultipartFormDataContent { { new ByteArrayContent(Png), "file", "a.png" }, { new StringContent(folder), "folder" } };
        return (await Json(await _admin.PostAsync("/api/admin/uploads", form))).GetProperty("path").GetString()!;
    }

    [Fact]
    public async Task Pages_slugify_rename_and_conflict()
    {
        var r = await Json(await _admin.PutAsJsonAsync("/api/admin/pages", new { slug = "Pré-Matrícula 2026!", title = "Pré", contentHtml = "<p>x</p>" }));
        Assert.Equal("pre-matricula-2026", r.GetProperty("slug").GetString());
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/pages", new { slug = "", title = "x" })).StatusCode);

        await _admin.PutAsJsonAsync("/api/admin/pages", new { slug = "outra", title = "Outra" });
        var conflict = await _admin.PutAsJsonAsync("/api/admin/pages", new { oldSlug = "outra", slug = "pre-matricula-2026", title = "Outra" });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, conflict.StatusCode);

        await _admin.PutAsJsonAsync("/api/admin/pages", new { oldSlug = "outra", slug = "renomeada", title = "Outra" });
        Assert.Equal(HttpStatusCode.NotFound, (await _admin.GetAsync("/api/admin/pages/outra")).StatusCode);
        Assert.Equal(HttpStatusCode.OK, (await _anon.GetAsync("/api/pages/renomeada")).StatusCode);
        Assert.Equal(HttpStatusCode.NoContent, (await _admin.DeleteAsync("/api/admin/pages/renomeada")).StatusCode);
    }

    [Fact]
    public async Task Banners_require_desktop_image_and_appear_on_home()
    {
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/banners", new { ctaLabel = "Oi" })).StatusCode);
        var path = await Upload("slides");
        var b = await Json(await _admin.PutAsJsonAsync("/api/admin/banners", new { imagePath = path, ctaLabel = "Saiba mais", ctaUrl = "/x" }));
        var id = b.GetProperty("id").GetString();
        Assert.Contains(id!, (await Json(await _anon.GetAsync("/api/home"))).GetProperty("heroSlides").ToString());

        await _admin.PostAsync($"/api/admin/banners/{id}/toggle", null);
        Assert.DoesNotContain(id!, (await Json(await _anon.GetAsync("/api/home"))).GetProperty("heroSlides").ToString());
        // caminho fora da pasta "slides" é ignorado
        var bad = await _admin.PutAsJsonAsync("/api/admin/banners", new { imagePath = "../../etc/passwd" });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, bad.StatusCode);
        Assert.Equal(HttpStatusCode.NoContent, (await _admin.DeleteAsync($"/api/admin/banners/{id}")).StatusCode);
    }

    [Fact]
    public async Task Sobre_ava_and_named_images()
    {
        Assert.Equal(HttpStatusCode.OK, (await _admin.PutAsJsonAsync("/api/admin/sobre", new { title = "Sobre", subtitle = "s", contentHtml = "<p>a</p>" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/sobre", new { title = "" })).StatusCode);

        using var form = new MultipartFormDataContent { { new ByteArrayContent(Png), "file", "a.png" } };
        Assert.Equal(HttpStatusCode.OK, (await _admin.PutAsync("/api/admin/images/sobre_hero", form)).StatusCode);
        using var form3 = new MultipartFormDataContent { { new ByteArrayContent(Png), "file", "a.png" } };
        Assert.Equal(HttpStatusCode.BadRequest, (await _admin.PutAsync("/api/admin/images/qualquer_coisa", form3)).StatusCode);
        Assert.Contains("sobre_hero", await _admin.GetStringAsync("/api/admin/images"));

        using var s1 = new MultipartFormDataContent { { new ByteArrayContent(Png), "file", "a.png" } };
        Assert.Equal(HttpStatusCode.OK, (await _admin.PostAsync("/api/admin/sobre/slides", s1)).StatusCode);
        Assert.Contains("sobre_slide_1", await _admin.GetStringAsync("/api/admin/images?prefix=sobre_slide_"));

        var ava = await _admin.PutAsJsonAsync("/api/admin/ava-guide", new { enabled = true, title = "Guia", steps = new[] { new { imgKey = "0", title = "Passo 1" }, new { imgKey = "1", title = "Passo 2" } } });
        Assert.Equal(HttpStatusCode.OK, ava.StatusCode);
        Assert.Equal(2, (await Json(ava)).GetProperty("steps").GetArrayLength());
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/ava-guide", new { title = "G", steps = new[] { new { title = "" } } })).StatusCode);
    }

    [Fact]
    public async Task Dashboard_and_profile()
    {
        var d = await Json(await _admin.GetAsync("/api/admin/dashboard"));
        Assert.Contains("Notícias", d.ToString());

        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/profile/theme", new { uiColor = "azul", uiFont = "Comic" })).StatusCode);
        var t = await Json(await _admin.PutAsJsonAsync("/api/admin/profile/theme", new { uiColor = "#112233", uiGradDeg = 90, uiFont = "Inter" }));
        Assert.Equal("#112233", t.GetProperty("uiColor").GetString());
        var reset = await Json(await _admin.DeleteAsync("/api/admin/profile/theme"));
        Assert.Equal(135, reset.GetProperty("uiGradDeg").GetInt32());

        var wrong = await _admin.PutAsJsonAsync("/api/admin/profile/password", new { currentPassword = "errada", password = "novasenha1", passwordConfirmation = "novasenha1" });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, wrong.StatusCode);
        using var form = new MultipartFormDataContent { { new ByteArrayContent(Png), "file", "a.png" } };
        var av = await Json(await _admin.PutAsync("/api/admin/profile/avatar", form));
        Assert.StartsWith("/storage/avatars/", av.GetProperty("avatar").GetString());
    }

    [Fact]
    public async Task Site_content_editor_validates_cleans_and_preserves_other_sections()
    {
        await _admin.PutAsJsonAsync("/api/admin/pages", new { slug = "keep-me", title = "Keep" });
        var cur = await Json(await _admin.GetAsync("/api/admin/site-content"));
        var site = JsonSerializer.Deserialize<Dictionary<string, object>>(cur.GetProperty("content").GetProperty("site").GetRawText())!;

        site["site_name"] = "";
        var bad = await _admin.PutAsJsonAsync("/api/admin/site-content", new { site });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, bad.StatusCode);

        site["site_name"] = "UNIVAG EAD";
        site["main_menu"] = new object[] { new { label = "Início", url = "/" }, new { label = "", url = "" } };   // linha vazia é descartada
        site["social_links"] = new object[] { new { icon = "bi-myspace", color = "#fff", label = "x", url = "javascript:alert(1)" } };
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/site-content", new { site })).StatusCode);

        site["social_links"] = Array.Empty<object>();
        var courses = new { items = new[] { new { title = "ADS", image = "/storage/site-content/a.png", tags = "A\n\nB", url = "/x" } } };
        var ok = await _admin.PutAsJsonAsync("/api/admin/site-content", new { site, courses });
        Assert.Equal(HttpStatusCode.OK, ok.StatusCode);
        var saved = (await Json(ok)).GetProperty("content");
        Assert.Equal(1, saved.GetProperty("site").GetProperty("main_menu").GetArrayLength());
        Assert.Equal(2, saved.GetProperty("courses").GetProperty("items")[0].GetProperty("tags").GetArrayLength());
        Assert.Equal(HttpStatusCode.OK, (await _anon.GetAsync("/api/pages/keep-me")).StatusCode);
    }

    [Fact]
    public async Task Custom_code_validates_scss()
    {
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/custom-code", new { scss = "a { color: ", head = "", body = "" })).StatusCode);
        Assert.Equal(HttpStatusCode.NoContent, (await _admin.PutAsJsonAsync("/api/admin/custom-code", new { scss = "$c: red; a { color: $c; }", head = "<meta name=x>", body = "" })).StatusCode);
        Assert.Contains("red", await _anon.GetStringAsync("/custom-style"));
        Assert.Equal("<meta name=x>", (await Json(await _admin.GetAsync("/api/admin/custom-code"))).GetProperty("head").GetString());
    }
}
