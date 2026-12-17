using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.RateLimiting;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

[ApiController]
[Authorize(Roles = "admin")]
[Route("api/admin/backup")]
public class BackupController(BackupService backups, AuditService audit) : ControllerBase
{
    private const long MaxUpload = 512L * 1024 * 1024;

    [HttpGet]
    public async Task<IActionResult> Download(CancellationToken ct)
    {
        var stream = await backups.ExportAsync(ct);
        await audit.LogAsync("backup_downloaded", "Backup completo exportado");
        return File(stream, "application/zip", $"univag_backup_{DateTime.Now:yyyy-MM-dd_HH-mm-ss}.zip");
    }

    [HttpPost("restore")]
    [RequestSizeLimit(MaxUpload)]
    [RequestFormLimits(MultipartBodyLengthLimit = MaxUpload)]
    public async Task<IActionResult> Restore(IFormFile? file, [FromForm] bool includeUsers, [FromForm] bool confirmed, CancellationToken ct)
    {
        if (file is null || file.Length == 0) return UnprocessableEntity(new { error = "Envie o arquivo de backup (.zip)." });
        if (!confirmed) return UnprocessableEntity(new { error = "Confirme que entende que o conteúdo atual será substituído." });

        var temp = Path.Combine(Path.GetTempPath(), $"univag_restore_{Guid.NewGuid():N}.zip");
        try
        {
            await using (var o = System.IO.File.Create(temp)) await file.CopyToAsync(o, ct);
            await using var s = System.IO.File.OpenRead(temp);
            var r = await backups.ImportAsync(s, includeUsers, ct);
            await audit.LogAsync("backup_restored",
                "Restore de backup: " + string.Join(", ", r.Tables.Select(t => $"{t.Key}({t.Value})")), "warning");
            return Ok(r);
        }
        catch (BackupException e)
        {
            return UnprocessableEntity(new { error = e.Message });
        }
        finally { try { System.IO.File.Delete(temp); } catch (IOException) { } }
    }
}
