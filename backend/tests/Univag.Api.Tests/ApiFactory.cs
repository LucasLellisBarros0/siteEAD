using Microsoft.AspNetCore.Hosting;
using Microsoft.AspNetCore.Mvc.Testing;
using Microsoft.Extensions.DependencyInjection;
using Microsoft.Extensions.DependencyInjection.Extensions;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Tests;

public class FakeMailer : IContactMailer
{
    public List<(string[] To, ContactMessage Msg)> Sent { get; } = [];
    public Task SendAsync(IEnumerable<string> recipients, ContactMessage msg, CancellationToken ct)
    {
        Sent.Add((recipients.ToArray(), msg));
        return Task.CompletedTask;
    }

    public List<(string To, string Url, int Minutes)> Resets { get; } = [];
    public Task SendPasswordResetAsync(string to, string displayName, string url, int minutes, CancellationToken ct)
    {
        lock (Resets) Resets.Add((to, url, minutes));
        return Task.CompletedTask;
    }
}

public class ApiFactory : WebApplicationFactory<Program>
{
    public string StorageDir { get; } = Path.Combine(Path.GetTempPath(), $"univag-storage-{Guid.NewGuid():N}");
    private readonly string _db = Path.Combine(Path.GetTempPath(), $"univag-test-{Guid.NewGuid():N}.db");
    public FakeMailer Mailer { get; } = new();

    protected override void ConfigureWebHost(IWebHostBuilder builder)
    {
        builder.UseSetting("ConnectionStrings:Default", $"Data Source={_db}");
        builder.UseSetting("Storage:Root", StorageDir);
        builder.UseSetting("RateLimit:Login", "100000");
        builder.UseSetting("RateLimit:Forgot", "100000");
        builder.UseSetting("RateLimit:Reset", "100000");
        builder.UseSetting("App:PublicUrl", "https://ead.example.test");
        builder.UseSetting("Seed:AdminUser", "");
        builder.UseSetting("Jwt:Key", "test-key-test-key-test-key-test-key-1234");
        builder.UseSetting("Jwt:Issuer", "univag-ead");
        builder.UseSetting("Jwt:Audience", "univag-ead-admin");
        builder.ConfigureServices(s =>
        {
            s.RemoveAll<IContactMailer>();
            s.AddSingleton<IContactMailer>(Mailer);
        });
    }

    public void Seed(Action<AppDbContext> seed)
    {
        using var scope = Services.CreateScope();
        var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();
        db.Database.EnsureCreated();
        seed(db);
        db.SaveChanges();
        scope.ServiceProvider.GetRequiredService<Microsoft.Extensions.Caching.Memory.IMemoryCache>()
            .Remove(SiteContentService.CacheKey);
    }

    protected override void Dispose(bool disposing)
    {
        base.Dispose(disposing);
        try { File.Delete(_db); Directory.Delete(StorageDir, true); } catch (IOException) { } catch (UnauthorizedAccessException) { }
    }
}
