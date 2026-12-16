using System.Text.Json;
using System.Text.Json.Nodes;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

[ApiController]
[Authorize]
[Route("api/admin")]
public class AdminMiscController(AppDbContext db, FileStore files, SiteContentService content, AuditService audit) : ControllerBase
{
    /// <summary>Upload de imagem/arquivo para uma pasta conhecida; o cliente depois envia o caminho no JSON do recurso.</summary>
    [HttpPost("uploads")]
    [RequestSizeLimit(12 * 1024 * 1024)]
    public async Task<IActionResult> Upload([FromForm] IFormFile file, [FromForm] string folder, [FromForm] string kind = "image")
    {
        var (stored, error) = await files.SaveAsync(file, folder, pdfOnly: kind == "pdf", maxKb: kind == "pdf" ? 5120 : 5120);
        return stored is null ? UnprocessableEntity(new { errors = new { file = error } }) : Ok(new { path = stored.Path, filename = stored.Filename, url = stored.Url });
    }

    /// <summary>Upload do editor rico (formato TinyMCE: { location }): imagens ou PDF até 10 MB. SVG não é aceito (XSS).</summary>
    [HttpPost("editor-upload")]
    [RequestSizeLimit(12 * 1024 * 1024)]
    public async Task<IActionResult> EditorUpload([FromForm] IFormFile file)
    {
        var isPdf = Path.GetExtension(file.FileName).Equals(".pdf", StringComparison.OrdinalIgnoreCase);
        var (stored, error) = await files.SaveAsync(file, isPdf ? "media/pages/docs" : "media/pages/images", pdfOnly: isPdf, maxKb: 10240);
        if (stored is null) return UnprocessableEntity(new { error });
        await audit.LogAsync("editor_upload", $"Arquivo enviado pelo editor: {stored.Path}");
        return Ok(new { location = stored.Url });
    }

    // Chaves de conteúdo que as telas de configuração podem gravar (nada fora desta lista).
    private static readonly string[] SettingKeys =
    [
        "news.title", "nivelamento.hero_title", "nivelamento.hero_subtitle",
        "site.contact_form.enabled", "site.contact_form.title", "site.contact_form.subtitle",
        "site.contact_emails", "site.tutoria_enabled", "site.tutoria_button_label",
    ];

    [HttpGet("content")]
    public async Task<IActionResult> Content() => Ok(await content.AllAsync());

    [HttpPut("content")]
    public async Task<IActionResult> SetContent([FromBody] JsonObject values)
    {
        var errors = new Dictionary<string, string>();
        foreach (var (key, value) in values)
        {
            if (!SettingKeys.Contains(key)) { errors[key] = "Configuração desconhecida."; continue; }
            if (key == "site.contact_emails")
            {
                var emails = (value as JsonArray ?? [])
                    .Select(n => n?.GetValue<string>()?.Trim() ?? "").Where(s => s.Length > 0).ToList();
                if (emails.Any(m => !System.Net.Mail.MailAddress.TryCreate(m, out _))) { errors[key] = "Informe e-mails válidos."; continue; }
                values[key] = new JsonArray(emails.Select(m => (JsonNode)JsonValue.Create(m)!).ToArray());
            }
            if (key is "news.title" or "nivelamento.hero_title" && string.IsNullOrWhiteSpace(value?.ToString())) errors[key] = "Campo obrigatório.";
        }
        if (errors.Count > 0) return UnprocessableEntity(new { errors });
        foreach (var (key, value) in values.ToList()) await content.SetAsync(key, value);
        await audit.LogAsync("content.updated", "Configurações de conteúdo atualizadas", context: new { keys = values.Select(kv => kv.Key) });
        return Ok(await content.AllAsync());
    }

    [Authorize(Roles = "admin")]
    [HttpGet("logs")]
    public async Task<IActionResult> Logs([FromQuery] string? q, [FromQuery] string? severity, [FromQuery] int page = 1)
    {
        page = Math.Max(1, page);
        var query = db.AuditLogs.AsNoTracking().AsQueryable();
        if (!string.IsNullOrWhiteSpace(q))
            query = query.Where(l => l.EventType.Contains(q) || (l.User != null && l.User.Contains(q)) || (l.Description != null && l.Description.Contains(q)));
        if (!string.IsNullOrWhiteSpace(severity)) query = query.Where(l => l.Severity == severity);
        var total = await query.CountAsync();
        var items = await query.OrderByDescending(l => l.CreatedAt).ThenByDescending(l => l.Id).Skip((page - 1) * 50).Take(50).ToListAsync();
        return Ok(new { total, page, perPage = 50, items });
    }
}
