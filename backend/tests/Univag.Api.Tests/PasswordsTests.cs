using Microsoft.Extensions.DependencyInjection;
using System.Net.Http.Json;
using System.Text.Json;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Tests;

public class PasswordsTests
{
    [Fact]
    public void Verifies_reference_argon2id_vector()
    {
        // Vetor do repositório de referência do Argon2 (senha "password", salt "somesalt", t=2, m=65536, p=1).
        const string phc = "$argon2id$v=19$m=65536,t=2,p=1$c29tZXNhbHQ$CTFhFdXPJO1aFaMaO6Mm5c8y7cJHAph8ArZWb2GRPPc";
        Assert.True(Passwords.Verify("password", phc));
        Assert.False(Passwords.Verify("Password", phc));
    }

    [Fact]
    public void Roundtrip_uses_laravel_cost_and_reads_bcrypt_y_prefix()
    {
        var h = Passwords.Hash("segredo-123");
        Assert.StartsWith("$argon2id$v=19$m=65536,t=4,p=2$", h);
        Assert.True(Passwords.Verify("segredo-123", h));
        Assert.False(Passwords.Verify("outra", h));
        Assert.False(Passwords.NeedsRehash(h));

        var bcrypt = BCrypt.Net.BCrypt.HashPassword("abc12345", 4).Replace("$2a$", "$2y$");   // formato do PHP
        Assert.True(Passwords.Verify("abc12345", bcrypt));
        Assert.True(Passwords.NeedsRehash(bcrypt));
    }

    [Fact]
    public void Rejects_garbage_and_oversized_parameters()
    {
        Assert.False(Passwords.Verify("x", null));
        Assert.False(Passwords.Verify("x", "texto-puro"));
        Assert.False(Passwords.Verify("x", "$argon2id$v=19$m=4294967295,t=1,p=1$c29tZXNhbHQ$AAAA"));
        Assert.False(Passwords.Verify("x", "$argon2id$v=19$m=1024,t=1,p=1$@@@$AAAA"));
    }
}

public class LegacyHashLoginTests : IClassFixture<ApiFactory>
{
    [Fact]
    public async Task Login_accepts_bcrypt_and_upgrades_hash_to_argon2id()
    {
        _f.Seed(db => db.Users.Add(new User { Username = "legado", Role = "editor", Email = "l@x.com", Password = BCrypt.Net.BCrypt.HashPassword("senha-antiga", 4).Replace("$2a$", "$2y$") }));
        var c = _f.CreateClient();
        Assert.Equal(System.Net.HttpStatusCode.Unauthorized, (await c.PostAsJsonAsync("/api/auth/login", new { username = "legado", password = "errada" })).StatusCode);
        var ok = await c.PostAsJsonAsync("/api/auth/login", new { username = "legado", password = "senha-antiga" });
        Assert.Equal(System.Net.HttpStatusCode.OK, ok.StatusCode);

        using var scope = _f.Services.CreateScope();
        var stored = scope.ServiceProvider.GetRequiredService<AppDbContext>().Users.Single(u => u.Username == "legado").Password;
        Assert.StartsWith("$argon2id$", stored);
        Assert.Equal(System.Net.HttpStatusCode.OK, (await c.PostAsJsonAsync("/api/auth/login", new { username = "legado", password = "senha-antiga" })).StatusCode);
    }

    private readonly ApiFactory _f;
    public LegacyHashLoginTests(ApiFactory f) => _f = f;
}
