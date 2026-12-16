using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text.Json;
using Univag.Api.Data;

namespace Univag.Api.Tests;

public class AdminApiTests : IClassFixture<ApiFactory>
{
    private static readonly byte[] Png = [0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 0, 0, 0, 0, 0, 0];
    private readonly ApiFactory _f;
    private readonly HttpClient _anon;
    private readonly HttpClient _admin;
    private readonly HttpClient _editor;

    public AdminApiTests(ApiFactory f)
    {
        _f = f;
        f.Seed(db =>
        {
            if (db.Users.Any()) return;
            db.Users.Add(new User { Username = "admin", Role = "admin", Email = "a@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
            db.Users.Add(new User { Username = "editor", Role = "editor", Email = "e@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
            db.ManualCategories.Add(new ManualCategory { CategoryKey = "aluno", Title = "Aluno" });
        });
        _anon = f.CreateClient();
        _admin = Login("admin");
        _editor = Login("editor");
    }

    private HttpClient Login(string user)
    {
        var c = _f.CreateClient();
        var r = c.PostAsJsonAsync("/api/auth/login", new { username = user, password = "secret123" }).Result;
        var token = r.Content.ReadFromJsonAsync<JsonElement>().Result.GetProperty("token").GetString();
        c.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", token);
        return c;
    }

    private static async Task<JsonElement> Json(HttpResponseMessage r) => await r.Content.ReadFromJsonAsync<JsonElement>();

    private async Task<string> UploadPng(HttpClient c, string folder, byte[]? bytes = null, string name = "a.png")
    {
        using var form = new MultipartFormDataContent
        {
            { new ByteArrayContent(bytes ?? Png), "file", name },
            { new StringContent(folder), "folder" },
        };
        var r = await c.PostAsync("/api/admin/uploads", form);
        Assert.Equal(HttpStatusCode.OK, r.StatusCode);
        return (await Json(r)).GetProperty("path").GetString()!;
    }

    private string Disk(string path) => Path.Combine(_f.StorageDir, path.Replace('/', Path.DirectorySeparatorChar));

    [Theory]
    [InlineData("/api/admin/modalities")]
    [InlineData("/api/admin/news")]
    [InlineData("/api/admin/users")]
    [InlineData("/api/admin/content")]
    public async Task Admin_routes_require_a_token(string url) =>
        Assert.Equal(HttpStatusCode.Unauthorized, (await _anon.GetAsync(url)).StatusCode);

    [Fact]
    public async Task Uploads_validate_real_file_type_and_folder()
    {
        var path = await UploadPng(_admin, "modalities");
        Assert.True(File.Exists(Disk(path)));
        Assert.EndsWith(".png", path);

        foreach (var (bytes, name, folder) in new[]
        {
            ("<svg onload=alert(1)/>"u8.ToArray(), "x.svg", "modalities"),
            ("<?php echo 1;"u8.ToArray(), "x.png", "modalities"),   // extensão mentirosa
            (Png, "x.png", "../etc"),                                // pasta fora da lista
        })
        {
            using var form = new MultipartFormDataContent { { new ByteArrayContent(bytes), "file", name }, { new StringContent(folder), "folder" } };
            Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsync("/api/admin/uploads", form)).StatusCode);
        }
    }

    [Fact]
    public async Task Modality_crud_audit_and_file_cleanup()
    {
        var img1 = await UploadPng(_admin, "modalities");
        var create = await _admin.PostAsJsonAsync("/api/admin/modalities", new { title = "Presencial", imagePath = img1, sortOrder = 3 });
        Assert.Equal(HttpStatusCode.Created, create.StatusCode);
        var id = (await Json(create)).GetProperty("id").GetInt64();

        // título obrigatório
        var bad = await _admin.PostAsJsonAsync("/api/admin/modalities", new { title = " " });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, bad.StatusCode);

        // caminho de outra pasta / com ".." é ignorado (mantém o atual)
        var evil = await _admin.PutAsJsonAsync($"/api/admin/modalities/{id}", new { title = "Presencial", imagePath = "../../appsettings.json" });
        Assert.Equal(img1, (await Json(evil)).GetProperty("imagePath").GetString());

        // trocar a imagem apaga a antiga
        var img2 = await UploadPng(_admin, "modalities");
        await _admin.PutAsJsonAsync($"/api/admin/modalities/{id}", new { title = "Presencial", imagePath = img2 });
        Assert.False(File.Exists(Disk(img1)));
        Assert.True(File.Exists(Disk(img2)));

        var toggled = await Json(await _admin.PostAsync($"/api/admin/modalities/{id}/toggle", null));
        Assert.False(toggled.GetProperty("active").GetBoolean());   // PUT sem "active" => padrão true; toggle => false

        Assert.Equal(HttpStatusCode.NoContent, (await _admin.DeleteAsync($"/api/admin/modalities/{id}")).StatusCode);
        Assert.False(File.Exists(Disk(img2)));
        Assert.Equal(HttpStatusCode.NotFound, (await _admin.GetAsync($"/api/admin/modalities/{id}")).StatusCode);

        var logs = await Json(await _admin.GetAsync("/api/admin/logs?q=modalities"));
        Assert.True(logs.GetProperty("total").GetInt32() >= 4);
    }

    [Fact]
    public async Task Only_one_news_item_can_be_featured()
    {
        async Task<long> Add(string t, bool featured)
        {
            var r = await _admin.PostAsJsonAsync("/api/admin/news", new { title = t, publishedAt = "2026-05-01", featured });
            Assert.Equal(HttpStatusCode.Created, r.StatusCode);
            return (await Json(r)).GetProperty("id").GetInt64();
        }
        var a = await Add("A", true);
        var b = await Add("B", true);
        var list = (await Json(await _admin.GetAsync("/api/admin/news"))).EnumerateArray().ToList();
        Assert.False(list.First(n => n.GetProperty("id").GetInt64() == a).GetProperty("featured").GetBoolean());
        Assert.True(list.First(n => n.GetProperty("id").GetInt64() == b).GetProperty("featured").GetBoolean());

        await _admin.PostAsync($"/api/admin/news/{a}/featured", null);
        list = (await Json(await _admin.GetAsync("/api/admin/news"))).EnumerateArray().ToList();
        Assert.Single(list, n => n.GetProperty("featured").GetBoolean());

        Assert.Equal(HttpStatusCode.UnprocessableEntity,
            (await _admin.PostAsJsonAsync("/api/admin/news", new { title = "X", publishedAt = "2026-01-01", url = "javascript:alert(1)" })).StatusCode);
    }

    [Fact]
    public async Task Contact_card_keeps_only_maps_src_and_sanitizes_icons()
    {
        var iframe = "<iframe src=\"https://www.google.com/maps/embed?pb=abc&amp;x=1\" width=\"600\"></iframe>";
        var r = await _admin.PostAsJsonAsync("/api/admin/contact-cards", new
        {
            title = "Sec", phones = "(65) 1\n\n(65) 2", mapsEmbed = iframe,
            iconConfig = new { phone = new { icon = "bi-x-circle", color = "#abcdef" }, email = new { icon = "javascript:1", color = "red" } },
        });
        Assert.Equal(HttpStatusCode.Created, r.StatusCode);
        var c = await Json(r);
        Assert.Equal("https://www.google.com/maps/embed?pb=abc&x=1", c.GetProperty("mapsEmbed").GetString());
        Assert.Equal(2, c.GetProperty("phones").GetArrayLength());
        Assert.Equal("#abcdef", c.GetProperty("iconConfig").GetProperty("phone").GetProperty("color").GetString());
        Assert.Equal("bi-envelope-fill", c.GetProperty("iconConfig").GetProperty("email").GetProperty("icon").GetString());

        var bad = await _admin.PostAsJsonAsync("/api/admin/contact-cards", new { title = "x", mapsEmbed = "https://evil.example/map" });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, bad.StatusCode);

        // aparece no site público
        var pub = await Json(await _anon.GetAsync("/api/contact"));
        Assert.Contains(pub.GetProperty("cards").EnumerateArray(), x => x.GetProperty("title").GetString() == "Sec");
    }

    [Fact]
    public async Task Tutor_nivelamento_and_manual_video_validate()
    {
        Assert.Equal(HttpStatusCode.UnprocessableEntity,
            (await _admin.PostAsJsonAsync("/api/admin/tutors", new { name = "Ana", email = "nope", avaChatUrl = "ftp://x" })).StatusCode);
        var t = await _admin.PostAsJsonAsync("/api/admin/tutors", new { name = "Ana", email = "ana@x.com", courses = "ADS\nDireito" });
        Assert.Equal(2, (await Json(t)).GetProperty("courses").GetArrayLength());

        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsJsonAsync("/api/admin/nivelamento", new { title = "Mat" })).StatusCode);
        var n = await _admin.PostAsJsonAsync("/api/admin/nivelamento", new { title = "Mat", ementa = "<p>x</p>", registrationStart = "2026-02-01" });
        Assert.Equal(HttpStatusCode.Created, n.StatusCode);
        Assert.Equal("2026-02-01", (await Json(n)).GetProperty("registrationStart").GetString());

        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsJsonAsync("/api/admin/manual-videos", new { title = "V", category = "nao-existe" })).StatusCode);
        Assert.Equal(HttpStatusCode.Created, (await _admin.PostAsJsonAsync("/api/admin/manual-videos", new { title = "V", category = "aluno" })).StatusCode);
    }

    [Fact]
    public async Task Content_settings_whitelist_and_effect_on_public_api()
    {
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/content", new Dictionary<string, object> { ["hero.slides"] = "x" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PutAsJsonAsync("/api/admin/content", new Dictionary<string, object> { ["site.contact_emails"] = new[] { "invalido" } })).StatusCode);

        var ok = await _admin.PutAsJsonAsync("/api/admin/content", new Dictionary<string, object>
        {
            ["site.contact_form.title"] = "Fale conosco", ["site.tutoria_button_label"] = "Tutores", ["site.contact_emails"] = new[] { " a@x.com ", "" },
        });
        Assert.Equal(HttpStatusCode.OK, ok.StatusCode);
        var pub = await Json(await _anon.GetAsync("/api/contact"));
        Assert.Equal("Fale conosco", pub.GetProperty("form").GetProperty("title").GetString());
        Assert.Equal("Tutores", pub.GetProperty("tutoriaLabel").GetString());
        // o resto do conteúdo (defaults) continua intacto
        Assert.Equal("UNIVAG EAD", (await Json(await _anon.GetAsync("/api/site"))).GetProperty("site").GetProperty("site_name").GetString());
    }

    [Fact]
    public async Task Editor_upload_returns_location_and_rejects_svg()
    {
        using var ok = new MultipartFormDataContent { { new ByteArrayContent(Png), "file", "foto.png" } };
        var r = await _admin.PostAsync("/api/admin/editor-upload", ok);
        Assert.Equal(HttpStatusCode.OK, r.StatusCode);
        Assert.StartsWith("/storage/media/pages/images/", (await Json(r)).GetProperty("location").GetString());

        using var bad = new MultipartFormDataContent { { new ByteArrayContent("<svg/>"u8.ToArray()), "file", "x.svg" } };
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await _admin.PostAsync("/api/admin/editor-upload", bad)).StatusCode);
    }

    [Fact]
    public async Task Uploaded_files_are_served_publicly_under_storage()
    {
        var path = await UploadPng(_admin, "modalities");
        var r = await _anon.GetAsync("/storage/" + path);
        Assert.Equal(HttpStatusCode.OK, r.StatusCode);
    }
}
