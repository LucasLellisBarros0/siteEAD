using System.Security.Claims;
using System.Text.Json;
using Univag.Api.Data;

namespace Univag.Api.Services;

/// <summary>Registro de auditoria (tabela audit_log). Nunca quebra a ação que o disparou.</summary>
public class AuditService(AppDbContext db, IHttpContextAccessor http, ILogger<AuditService> log)
{
    public async Task LogAsync(string eventType, string description = "", string severity = "info", object? context = null, string? user = null)
    {
        var ctx = http.HttpContext;
        try
        {
            db.AuditLogs.Add(new AuditLog
            {
                EventType = Trunc(eventType, 50)!, Severity = severity,
                User = Trunc(user ?? ctx?.User.FindFirstValue(ClaimTypes.Name), 100),
                Ip = ctx?.Connection.RemoteIpAddress?.ToString(),
                UserAgent = Trunc(ctx?.Request.Headers.UserAgent.ToString(), 500),
                Description = description,
                Context = context is null ? null : JsonSerializer.Serialize(context),
                CreatedAt = DateTime.UtcNow,
            });
            await db.SaveChangesAsync();
        }
        catch (Exception e)
        {
            log.LogWarning(e, "[AUDIT] [{Severity}] {Event} | {Description}", severity, eventType, description);
        }
    }

    private static string? Trunc(string? s, int n) => s is null ? null : s.Length <= n ? s : s[..n];
}
