using System.Text.Json;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

[ApiController, Authorize]
[Route("api/admin/zoom")]
public class ZoomController(AppDbContext db, ZoomClient zoom, BulkMeetingService bulk, BackfillService backfill, AuditService audit, IConfiguration config, IWebHostEnvironment env) : ControllerBase
{
    private const string Xlsx = "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet";

    private static object View(Meeting m) => new
    {
        m.Id, zoomMeetingId = m.ZoomMeetingId, m.HostEmail, m.Topic, m.Curso, m.Professor, m.Recurring, m.JoinUrl, m.StartUrl, m.ScheduledAt,
        alternativeHosts = m.AlternativeHosts.Select(a => a.Email).OrderBy(e => e).ToList(),
    };

    [HttpGet("status")]
    public IActionResult Status() => Ok(new { configured = zoom.IsConfigured });

    [HttpGet("meetings")]
    public async Task<IActionResult> Meetings([FromQuery] string? hostEmail, [FromQuery] string? altHostEmail, [FromQuery] string? curso,
        [FromQuery] string? professor, [FromQuery] string? topico, [FromQuery] int page = 1)
    {
        var q = db.Meetings.AsNoTracking().AsQueryable();
        if (!string.IsNullOrWhiteSpace(hostEmail)) q = q.Where(m => m.HostEmail.Contains(hostEmail.Trim()));
        if (!string.IsNullOrWhiteSpace(altHostEmail)) q = q.Where(m => m.AlternativeHosts.Any(a => a.Email.Contains(altHostEmail.Trim())));
        if (!string.IsNullOrWhiteSpace(curso)) q = q.Where(m => m.Curso != null && m.Curso.Contains(curso.Trim()));
        if (!string.IsNullOrWhiteSpace(professor)) q = q.Where(m => m.Professor != null && m.Professor.Contains(professor.Trim()));
        if (!string.IsNullOrWhiteSpace(topico)) q = q.Where(m => m.Topic.Contains(topico.Trim()));
        page = Math.Max(1, page);
        var total = await q.CountAsync();
        var items = await q.Include(m => m.AlternativeHosts).OrderByDescending(m => m.ScheduledAt).ThenByDescending(m => m.Id).Skip((page - 1) * 20).Take(20).ToListAsync();
        return Ok(new { total, page, perPage = 20, items = items.Select(View) });
    }

    /// <summary>Atualiza no Zoom primeiro; só grava localmente se o Zoom aceitar.</summary>
    [HttpPut("meetings/{id:long}")]
    public async Task<IActionResult> Update(long id, [FromBody] JsonElement json)
    {
        var b = new Body(json);
        var topic = (b.Str("topic") ?? "").Trim();
        if (topic.Length == 0 || topic.Length > 255) return UnprocessableEntity(new { errors = new { topic = "O tópico é obrigatório (até 255 caracteres)." } });
        var m = await db.Meetings.Include(x => x.AlternativeHosts).FirstOrDefaultAsync(x => x.Id == id);
        if (m is null) return NotFound();
        var curso = (b.Str("curso") ?? "").Trim();
        var professor = (b.Str("professor") ?? "").Trim();
        var hosts = b.Lines("alternativeHosts").Distinct(StringComparer.OrdinalIgnoreCase).ToList();
        if (hosts.Any(h => !System.Net.Mail.MailAddress.TryCreate(h, out _))) return UnprocessableEntity(new { errors = new { alternativeHosts = "Informe e-mails válidos, um por linha." } });
        try
        {
            await zoom.UpdateDetailsAsync(m.ZoomMeetingId, topic, ZoomAgenda.Build(curso, professor));
            await zoom.UpdateAlternativeHostsAsync(m.ZoomMeetingId, hosts);
        }
        catch (ZoomApiException e) { return StatusCode(502, new { errors = new { topic = $"Falha ao atualizar no Zoom: {e.Message}" } }); }

        m.Topic = topic; m.Curso = curso.Length > 0 ? curso : null; m.Professor = professor.Length > 0 ? professor : null; m.UpdatedAt = DateTime.UtcNow;
        db.AlternativeHosts.RemoveRange(m.AlternativeHosts);
        m.AlternativeHosts = hosts.Select(h => new AlternativeHost { Email = h, CreatedAt = DateTime.UtcNow }).ToList();
        await db.SaveChangesAsync();
        await audit.LogAsync("zoom.meeting_updated", $"Reunião Zoom #{id} atualizada");
        return Ok(View(m));
    }

    [HttpDelete("meetings/{id:long}")]
    public async Task<IActionResult> Delete(long id)
    {
        var m = await db.Meetings.FindAsync(id);
        if (m is null) return NotFound();
        try { await zoom.DeleteMeetingAsync(m.ZoomMeetingId); }
        catch (ZoomApiException e) { return StatusCode(502, new { error = $"Falha ao excluir no Zoom: {e.Message}" }); }
        db.Meetings.Remove(m);
        await db.SaveChangesAsync();
        await audit.LogAsync("zoom.meeting_deleted", $"Reunião Zoom #{id} excluída", "warning");
        return NoContent();
    }

    // ── Criação em lote ────────────────────────────────────────────────

    [HttpGet("bulk/template")]
    public IActionResult Template() => File(MeetingSheets.Template(), Xlsx, "modelo_reunioes_zoom.xlsx");

    [HttpPost("bulk")]
    [RequestSizeLimit(10 * 1024 * 1024)]
    public async Task<IActionResult> Upload([FromForm] IFormFile file)
    {
        if (!zoom.IsConfigured) return UnprocessableEntity(new { errors = new { file = "Credenciais do Zoom ausentes no servidor." } });
        if (!Path.GetExtension(file.FileName).Equals(".xlsx", StringComparison.OrdinalIgnoreCase)) return UnprocessableEntity(new { errors = new { file = "Envie uma planilha .xlsx." } });
        List<SheetRow> rows;
        try { await using var s = file.OpenReadStream(); rows = MeetingSheets.Read(s); }
        catch (SheetException e) { return UnprocessableEntity(new { errors = new { file = e.Message } }); }
        var job = bulk.Start(rows);
        await audit.LogAsync("zoom.bulk_started", $"Criação em lote iniciada ({rows.Count} linhas)");
        return Accepted(new { id = job.Id });
    }

    [HttpGet("bulk/{id}")]
    public IActionResult Progress(string id)
    {
        var j = bulk.Get(id);
        if (j is null) return NotFound();
        return Ok(new
        {
            id = j.Id, finished = j.Finished, resultReady = j.ResultFile is not null,
            total = j.Rows.Count, done = j.Rows.Count(r => r.Status is "sucesso" or "erro"),
            rows = j.Rows.Select(r => new { r.Row, r.Email, r.Topico, r.Status, r.Mensagem, r.JoinUrl, r.MeetingId }),
        });
    }

    [HttpGet("bulk/{id}/result")]
    public IActionResult Result(string id) =>
        bulk.Get(id)?.ResultFile is { } f ? File(f, Xlsx, "resultado_reunioes_zoom.xlsx") : NotFound();

    // ── Importar reuniões já existentes no Zoom ────────────────────────

    private string HostsFile => config["Zoom:HostsFile"] is { Length: > 0 } f ? f : Path.Combine(env.ContentRootPath, "zoom", "hosts_backfill.txt");

    [HttpGet("backfill")]
    public IActionResult BackfillStatus() => Ok(new { status = backfill.Status });

    [HttpPost("backfill")]
    public async Task<IActionResult> StartBackfill()
    {
        if (!zoom.IsConfigured) return UnprocessableEntity(new { error = "Credenciais do Zoom ausentes no servidor." });
        if (backfill.Running) return Conflict(new { error = "Já existe uma atualização em andamento." });
        var hosts = System.IO.File.Exists(HostsFile)
            ? (await System.IO.File.ReadAllLinesAsync(HostsFile)).Select(l => l.Trim()).Where(l => l.Length > 0 && !l.StartsWith('#')).ToList()
            : [];
        if (hosts.Count == 0) return UnprocessableEntity(new { error = "Nenhum host cadastrado no arquivo de hosts do Zoom." });
        if (!backfill.TryStart(hosts)) return Conflict(new { error = "Já existe uma atualização em andamento." });
        await audit.LogAsync("zoom.backfill_started", $"Atualização do painel iniciada ({hosts.Count} hosts)");
        return Accepted(new { status = backfill.Status });
    }
}
