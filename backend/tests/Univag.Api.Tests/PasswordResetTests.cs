using System.Net;
using System.Net.Http.Json;
using System.Text.Json;
using Microsoft.Extensions.DependencyInjection;
using Univag.Api.Data;

namespace Univag.Api.Tests;

public class PasswordResetTests : IClassFixture<ApiFactory>
{
    private readonly ApiFactory _f;

    public PasswordResetTests(ApiFactory f)
    {
        _f = f;
        f.Seed(db =>
        {
            if (db.Users.Any()) return;
            db.Users.Add(new User { Username = "ana", Name = "Ana", Role = "editor", Email = "ana@x.com", Password = BCrypt.Net.BCrypt.HashPassword("antiga123", 4) });
            db.Users.Add(new User { Username = "off", Role = "editor", Email = "off@x.com", Active = false, Password = BCrypt.Net.BCrypt.HashPassword("antiga123", 4) });
        });
    }

    private static (string Token, string Email) Parse(string url)
    {
        var uri = new Uri(url);
        var token = uri.AbsolutePath.Split('/').Last();
        var email = System.Web.HttpUtility.ParseQueryString(uri.Query)["email"]!;
        return (token, email);
    }

    private async Task<string?> WaitForLink(string to)
    {
        for (var i = 0; i < 50; i++)
        {
            lock (_f.Mailer.Resets)
            {
                var hit = _f.Mailer.Resets.LastOrDefault(r => r.To == to);
                if (hit.To is not null) return hit.Url;
            }
            await Task.Delay(40);
        }
        return null;
    }

    private async Task<HttpStatusCode> Login(string user, string pw) =>
        (await _f.CreateClient().PostAsJsonAsync("/api/auth/login", new { username = user, password = pw })).StatusCode;

    [Fact]
    public async Task Full_flow_resets_password_once_and_logs_in_with_the_new_one()
    {
        var c = _f.CreateClient();
        var r = await c.PostAsJsonAsync("/api/auth/forgot", new { email = "ana@x.com" });
        Assert.Equal(HttpStatusCode.OK, r.StatusCode);

        var url = await WaitForLink("ana@x.com");
        Assert.NotNull(url);
        Assert.StartsWith("https://ead.example.test/admin/redefinir-senha/", url);
        var (token, email) = Parse(url!);
        Assert.Equal("ana@x.com", email);

        // O token não fica em claro no banco.
        using (var scope = _f.Services.CreateScope())
        {
            var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();
            Assert.DoesNotContain(db.PasswordResetTokens.ToList(), t => t.Token == token);
        }

        // Token errado, confirmação diferente e senha curta são recusados.
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await c.PostAsJsonAsync("/api/auth/reset", new { email, token = "errado", password = "nova12345", passwordConfirmation = "nova12345" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await c.PostAsJsonAsync("/api/auth/reset", new { email, token, password = "nova12345", passwordConfirmation = "outra" })).StatusCode);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await c.PostAsJsonAsync("/api/auth/reset", new { email, token, password = "curta", passwordConfirmation = "curta" })).StatusCode);
        Assert.Equal(HttpStatusCode.OK, await Login("ana", "antiga123"));   // nada mudou ainda

        Assert.Equal(HttpStatusCode.OK, (await c.PostAsJsonAsync("/api/auth/reset", new { email, token, password = "nova12345", passwordConfirmation = "nova12345" })).StatusCode);
        Assert.Equal(HttpStatusCode.OK, await Login("ana", "nova12345"));
        Assert.Equal(HttpStatusCode.Unauthorized, await Login("ana", "antiga123"));

        // Uso único.
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await c.PostAsJsonAsync("/api/auth/reset", new { email, token, password = "outra12345", passwordConfirmation = "outra12345" })).StatusCode);
    }

    [Fact]
    public async Task Forgot_answers_the_same_for_unknown_and_inactive_users_and_sends_nothing()
    {
        var c = _f.CreateClient();
        var before = _f.Mailer.Resets.Count;
        foreach (var e in new[] { "ninguem@x.com", "off@x.com" })
        {
            var r = await c.PostAsJsonAsync("/api/auth/forgot", new { email = e });
            Assert.Equal(HttpStatusCode.OK, r.StatusCode);
            Assert.True((await r.Content.ReadFromJsonAsync<JsonElement>()).GetProperty("sent").GetBoolean());
        }
        await Task.Delay(300);
        Assert.Equal(before, _f.Mailer.Resets.Count);
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await c.PostAsJsonAsync("/api/auth/forgot", new { email = "nao-e-email" })).StatusCode);
    }

    [Fact]
    public async Task Expired_token_is_rejected_and_repeated_requests_are_throttled()
    {
        var c = _f.CreateClient();
        var count = () => { lock (_f.Mailer.Resets) return _f.Mailer.Resets.Count(x => x.To == "ana@x.com"); };
        var start = count();
        await c.PostAsJsonAsync("/api/auth/forgot", new { email = "ana@x.com" });
        var url = await WaitForLink("ana@x.com");
        await c.PostAsJsonAsync("/api/auth/forgot", new { email = "ana@x.com" });   // dentro de 60s: ignorado
        await Task.Delay(300);
        Assert.Equal(start + 1, count());

        var (token, email) = Parse(_f.Mailer.Resets.Last(x => x.To == "ana@x.com").Url);
        _f.Seed(db => db.PasswordResetTokens.Single(t => t.Email == "ana@x.com").CreatedAt = DateTime.UtcNow.AddMinutes(-61));
        Assert.Equal(HttpStatusCode.UnprocessableEntity, (await c.PostAsJsonAsync("/api/auth/reset", new { email, token, password = "nova12345", passwordConfirmation = "nova12345" })).StatusCode);
        Assert.NotNull(url);
    }
}
