using System.IO.Compression;
using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text;
using System.Text.Json;
using Microsoft.Extensions.DependencyInjection;
using Univag.Api.Data;

namespace Univag.Api.Tests;

public class BackupTests : IClassFixture<ApiFactory>
{
    private readonly ApiFactory _f;
    private static readonly byte[] Png = [0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 1, 2, 3];

    public BackupTests(ApiFactory f)
    {
        _f = f;
        f.Seed(db =>
        {
            if (db.Users.Any()) return;
            db.Users.Add(new User { Username = "admin", Role = "admin", Email = "a@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
            db.Users.Add(new User { Username = "editor", Role = "editor", Email = "e@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
            db.Modalities.Add(new Modality { Title = "Graduação EAD", Content = "<p>Olá ção</p>", ImagePath = "modalities/a.png", SortOrder = 2, CreatedAt = new DateTime(2026, 1, 2, 3, 4, 5) });
            db.SiteSettings.Add(new SiteSetting { Key = "news.title", Value = "Notícias" });
        });
        var dir = Path.Combine(f.StorageDir, "modalities");
        Directory.CreateDirectory(dir);
        File.WriteAllBytes(Path.Combine(dir, "a.png"), Png);
    }

    private HttpClient As(string user)
    {
        var c = _f.CreateClient();
        var t = c.PostAsJsonAsync("/api/auth/login", new { username = user, password = "secret123" }).Result.Content.ReadFromJsonAsync<JsonElement>().Result.GetProperty("token").GetString();
        c.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", t);
        return c;
    }

    private static MultipartFormDataContent Form(byte[] zip, bool confirmed = true, bool users = false) => new()
    {
        { new ByteArrayContent(zip), "file", "b.zip" },
        { new StringContent(confirmed ? "true" : "false"), "confirmed" },
        { new StringContent(users ? "true" : "false"), "includeUsers" },
    };

    private static byte[] MakeZip(Action<ZipArchive> fill)
    {
        var ms = new MemoryStream();
        using (var z = new ZipArchive(ms, ZipArchiveMode.Create, true)) fill(z);
        return ms.ToArray();
    }

    private static void Add(ZipArchive z, string name, byte[] bytes) { using var s = z.CreateEntry(name).Open(); s.Write(bytes); }
    private static void Add(ZipArchive z, string name, string text) => Add(z, name, Encoding.UTF8.GetBytes(text));

    [Fact]
    public async Task Only_admins_can_use_backup()
    {
        var ed = As("editor");
        Assert.Equal(HttpStatusCode.Forbidden, (await ed.GetAsync("/api/admin/backup")).StatusCode);
        Assert.Equal(HttpStatusCode.Forbidden, (await ed.PostAsync("/api/admin/backup/restore", Form([]))).StatusCode);
        Assert.Equal(HttpStatusCode.Unauthorized, (await _f.CreateClient().GetAsync("/api/admin/backup")).StatusCode);
    }

    [Fact]
    public async Task Export_then_restore_brings_back_rows_and_files_but_not_users_by_default()
    {
        var admin = As("admin");
        var res = await admin.GetAsync("/api/admin/backup");
        Assert.Equal("application/zip", res.Content.Headers.ContentType!.MediaType);
        var zipBytes = await res.Content.ReadAsByteArrayAsync();

        using (var z = new ZipArchive(new MemoryStream(zipBytes)))
        {
            Assert.NotNull(z.GetEntry("manifest.json"));
            Assert.NotNull(z.GetEntry("tables/modalities.json"));
            Assert.NotNull(z.GetEntry("_files/public/modalities/a.png"));
            using var r = new StreamReader(z.GetEntry("tables/modalities.json")!.Open());
            var json = await r.ReadToEndAsync();
            Assert.Contains("\"created_at\":\"2026-01-02 03:04:05\"", json);   // formato do Laravel
            Assert.Contains("\"active\":1", json);                              // booleano como 0/1
            Assert.Contains("Olá ção", json);                                   // UTF-8 sem escapar
        }

        // Estraga o estado e restaura.
        _f.Seed(db =>
        {
            db.Modalities.RemoveRange(db.Modalities);
            db.Modalities.Add(new Modality { Title = "Lixo" });
            db.Users.Add(new User { Username = "novo", Email = "n@x.com", Password = "x" });
        });
        File.Delete(Path.Combine(_f.StorageDir, "modalities", "a.png"));

        var rr = await admin.PostAsync("/api/admin/backup/restore", Form(zipBytes));
        Assert.Equal(HttpStatusCode.OK, rr.StatusCode);
        var body = await rr.Content.ReadFromJsonAsync<JsonElement>();
        Assert.Equal(1, body.GetProperty("tables").GetProperty("modalities").GetInt32());
        Assert.False(body.GetProperty("tables").TryGetProperty("users", out _));
        Assert.Equal(1, body.GetProperty("files").GetInt32());

        using var scope = _f.Services.CreateScope();
        var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();
        var m = Assert.Single(db.Modalities.ToList());
        Assert.Equal("Graduação EAD", m.Title);
        Assert.Equal(new DateTime(2026, 1, 2, 3, 4, 5), m.CreatedAt);
        Assert.True(m.Active);
        Assert.Contains(db.Users, u => u.Username == "novo");   // usuários intactos
        Assert.Equal(Png, File.ReadAllBytes(Path.Combine(_f.StorageDir, "modalities", "a.png")));
        db.Users.Remove(db.Users.Single(u => u.Username == "novo")); db.SaveChanges();
    }

    [Fact]
    public async Task Restore_requires_confirmation_and_rejects_bad_or_legacy_archives()
    {
        var admin = As("admin");
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await admin.PostAsync("/api/admin/backup/restore", Form([1, 2], confirmed: false))).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await admin.PostAsync("/api/admin/backup/restore", Form(Encoding.UTF8.GetBytes("não é zip")))).StatusCode);

        var legacy = MakeZip(z => Add(z, "univag_backup_2020/manifest.json", """{"version":"1.0","tables":[]}"""));
        var r = await admin.PostAsync("/api/admin/backup/restore", Form(legacy));
        Assert.Equal(HttpStatusCode.UnprocessableEntity, r.StatusCode);
        Assert.Contains("antigo", await r.Content.ReadAsStringAsync());

        // Tabela corrompida: nada é apagado.
        var broken = MakeZip(z =>
        {
            Add(z, "manifest.json", """{"version":"2.0","tables":["modalities","news"]}""");
            Add(z, "tables/modalities.json", "[]");
            Add(z, "tables/news.json", "{{{");
        });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await admin.PostAsync("/api/admin/backup/restore", Form(broken))).StatusCode);
        using var scope = _f.Services.CreateScope();
        Assert.NotEmpty(scope.ServiceProvider.GetRequiredService<AppDbContext>().Modalities.ToList());
    }

    [Fact]
    public async Task Restore_does_not_write_outside_storage_or_dangerous_file_types_and_ignores_unknown_columns()
    {
        var admin = As("admin");
        var evil = MakeZip(z =>
        {
            Add(z, "manifest.json", """{"version":"2.1","created_at":"2026-01-01 00:00:00","tables":["site_settings","bogus"]}""");
            Add(z, "tables/site_settings.json", """[{"key":"k1","value":"v1","coluna_nova":"x","created_at":null}]""");
            Add(z, "_files/public/../escape.png", Png);
            Add(z, "_files/public/slides/ok.png", Png);
            Add(z, "_files/public/slides/logo.svg", "<svg xmlns='http://www.w3.org/2000/svg'/>");
            Add(z, "_files/public/slides/favicon.ico", "ico");
            Add(z, "_files/public/slides/run.js", "alert(1)");
            Add(z, "_files/public/slides/page.html", "<script>1</script>");
            Add(z, "_files/public/.htaccess", "x");
        });
        var rr = await admin.PostAsync("/api/admin/backup/restore", Form(evil));
        Assert.Equal(HttpStatusCode.OK, rr.StatusCode);
        var body = await rr.Content.ReadFromJsonAsync<JsonElement>();
        Assert.Equal(3, body.GetProperty("files").GetInt32());
        Assert.Equal(4, body.GetProperty("skippedFiles").GetInt32());

        Assert.True(File.Exists(Path.Combine(_f.StorageDir, "slides", "ok.png")));
        Assert.False(File.Exists(Path.Combine(_f.StorageDir, "slides", "run.js")));
        var svg = await _f.CreateClient().GetAsync("/storage/slides/logo.svg");
        Assert.Equal(HttpStatusCode.OK, svg.StatusCode);
        Assert.Contains("sandbox", string.Join(";", svg.Headers.GetValues("Content-Security-Policy")));
        Assert.False(File.Exists(Path.Combine(_f.StorageDir, "slides", "page.html")));
        Assert.False(File.Exists(Path.Combine(Path.GetDirectoryName(_f.StorageDir)!, "escape.png")));

        using var scope = _f.Services.CreateScope();
        var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();
        Assert.Equal("v1", Assert.Single(db.SiteSettings.ToList()).Value);
    }
}
