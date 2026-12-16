using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text.Json;
using Univag.Api.Data;

namespace Univag.Api.Tests;

// Banco próprio: estes testes rebaixam/removem admins e contaminariam os demais.
public class UsersAdminTests : IClassFixture<ApiFactory>
{
    private readonly ApiFactory _f;

    public UsersAdminTests(ApiFactory f)
    {
        _f = f;
        f.Seed(db =>
        {
            if (db.Users.Any()) return;
            db.Users.Add(new User { Username = "admin", Role = "admin", Email = "a@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
            db.Users.Add(new User { Username = "editor", Role = "editor", Email = "e@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
        });
    }

    private HttpClient As(string user, string password = "secret123")
    {
        var c = _f.CreateClient();
        var token = c.PostAsJsonAsync("/api/auth/login", new { username = user, password }).Result.Content.ReadFromJsonAsync<JsonElement>().Result.GetProperty("token").GetString();
        c.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", token);
        return c;
    }

    private static async Task<JsonElement> Json(HttpResponseMessage r) => await r.Content.ReadFromJsonAsync<JsonElement>();

    [Fact]
    public async Task Users_are_admin_only_and_protect_the_last_admin()
    {
        var admin = As("admin");
        var editor = As("editor");
        Assert.Equal(HttpStatusCode.Forbidden, (await editor.GetAsync("/api/admin/users")).StatusCode);
        Assert.Equal(HttpStatusCode.Forbidden, (await editor.GetAsync("/api/admin/logs")).StatusCode);
        Assert.Equal(HttpStatusCode.OK, (await editor.GetAsync("/api/admin/modalities")).StatusCode);   // editor edita conteúdo

        var users = (await Json(await admin.GetAsync("/api/admin/users"))).EnumerateArray().ToList();
        var adminId = users.First(u => u.GetProperty("username").GetString() == "admin").GetProperty("id").GetInt64();
        Assert.False(users[0].TryGetProperty("password", out _));

        // não pode se rebaixar nem apagar (e é o único admin)
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await admin.PutAsJsonAsync($"/api/admin/users/{adminId}", new { username = "admin", email = "a@x.com", role = "editor", active = true })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await admin.DeleteAsync($"/api/admin/users/{adminId}")).StatusCode);

        // criação: valida senha/e-mail duplicado; o hash criado é aceito no login
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await admin.PostAsJsonAsync("/api/admin/users", new { username = "novo", email = "a@x.com", password = "12345678", passwordConfirmation = "12345678" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await admin.PostAsJsonAsync("/api/admin/users", new { username = "novo", email = "n@x.com", password = "curta", passwordConfirmation = "curta" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await admin.PostAsJsonAsync("/api/admin/users", new { username = "novo", email = "n@x.com", password = "12345678", passwordConfirmation = "outra" })).StatusCode);
        var created = await admin.PostAsJsonAsync("/api/admin/users", new { username = "novo", email = "n@x.com", role = "editor", password = "12345678", passwordConfirmation = "12345678" });
        Assert.Equal(HttpStatusCode.Created, created.StatusCode);
        Assert.Equal(HttpStatusCode.OK, (await _f.CreateClient().PostAsJsonAsync("/api/auth/login", new { username = "novo", password = "12345678" })).StatusCode);

        // com um segundo admin, o primeiro pode ser rebaixado por ele — mas o último continua protegido
        var second = await Json(await admin.PostAsJsonAsync("/api/admin/users", new { username = "adm2", email = "2@x.com", role = "admin", password = "12345678", passwordConfirmation = "12345678" }));
        var adm2 = As("adm2", "12345678");
        Assert.Equal(HttpStatusCode.OK, (await adm2.PutAsJsonAsync($"/api/admin/users/{adminId}", new { username = "admin", email = "a@x.com", role = "editor", active = true })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await adm2.PutAsJsonAsync($"/api/admin/users/{second.GetProperty("id").GetInt64()}", new { username = "adm2", email = "2@x.com", role = "editor", active = true })).StatusCode);
    }

    [Fact]
    public async Task Token_stops_working_when_user_is_deactivated()
    {
        _f.Seed(db =>
        {
            db.Users.Add(new User { Username = "boss", Role = "admin", Email = "b@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
            db.Users.Add(new User { Username = "temp", Role = "editor", Email = "t@x.com", Password = BCrypt.Net.BCrypt.HashPassword("secret123", 4) });
        });
        var boss = As("boss");
        var temp = As("temp");
        Assert.Equal(HttpStatusCode.OK, (await temp.GetAsync("/api/admin/modalities")).StatusCode);

        var id = (await Json(await boss.GetAsync("/api/admin/users"))).EnumerateArray().First(u => u.GetProperty("username").GetString() == "temp").GetProperty("id").GetInt64();
        var off = await boss.PutAsJsonAsync($"/api/admin/users/{id}", new { username = "temp", email = "t@x.com", role = "editor", active = false });
        Assert.Equal(HttpStatusCode.OK, off.StatusCode);
        Assert.Equal(HttpStatusCode.Unauthorized, (await temp.GetAsync("/api/admin/modalities")).StatusCode);
    }
}
