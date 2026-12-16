using System.Text.RegularExpressions;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

// ── Calendário ──────────────────────────────────────────────────────────

[Route("api/admin/calendar/events")]
public class CalendarEventsAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<CalendarEvent>(db, a, f)
{
    private readonly AppDbContext _db = db;
    private readonly AuditService _audit = a;
    protected override string Key => "calendar";
    protected override string Title => "Calendário";
    protected override IQueryable<CalendarEvent> Ordered(IQueryable<CalendarEvent> q) => q.OrderBy(e => e.DateStart).ThenBy(e => e.Id);
    protected override IEnumerable<string?> FilePaths(CalendarEvent e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "title", "título");
        Max(errors, b, "description", "descrição", 5000);
        Required(errors, b, "category", "categoria", 50);
        var start = b.Date("dateStart");
        if (start is null) errors["dateStart"] = "O campo data inicial é obrigatório.";
        var end = b.Date("dateEnd");
        if (!string.IsNullOrWhiteSpace(b.Str("dateEnd")) && end is null) errors["dateEnd"] = "O campo data final não é uma data válida.";
        else if (start is not null && end is not null && end < start) errors["dateEnd"] = "A data final não pode ser anterior à inicial.";
        return errors;
    }
    protected override void Apply(CalendarEvent e, Body b)
    {
        e.Title = b.Str("title")!.Trim();
        e.Description = string.IsNullOrWhiteSpace(b.Str("description")) ? null : b.Str("description")!.Trim();
        e.DateStart = b.Date("dateStart")!.Value;
        e.DateEnd = b.Date("dateEnd");
        e.Category = b.Str("category")!;
        e.Active = b.Bool("active", true);
    }
    protected override void Touch(CalendarEvent e, bool creating) { if (creating) e.CreatedAt = DateTime.UtcNow; }

    /// <summary>Apaga todos os eventos (o cliente deve pedir dupla confirmação).</summary>
    [HttpDelete]
    public async Task<IActionResult> DeleteAll()
    {
        var count = await _db.CalendarEvents.CountAsync();
        await _db.CalendarEvents.ExecuteDeleteAsync();
        await _audit.LogAsync("calendar.all_deleted", $"Todos os eventos do calendário excluídos ({count})", "warning");
        return Ok(new { deleted = count });
    }
}

[Route("api/admin/calendar/categories")]
public partial class CalendarCategoriesAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<CalendarCategory>(db, a, f)
{
    protected override string Key => "calendar.category";
    protected override string Title => "Categorias do calendário";
    protected override IQueryable<CalendarCategory> Ordered(IQueryable<CalendarCategory> q) => q.OrderBy(c => c.SortOrder).ThenBy(c => c.Id);
    protected override IEnumerable<string?> FilePaths(CalendarCategory e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome da categoria", 100);
        if (!ColorRegex().IsMatch(b.Str("colorPrimary") ?? "")) errors["colorPrimary"] = "Informe uma cor no formato #RRGGBB.";
        return errors;
    }
    protected override void Apply(CalendarCategory e, Body b)
    {
        e.Name = b.Str("name")!.Trim();
        e.ColorPrimary = e.ColorSecondary = b.Str("colorPrimary")!;
        if (e.Id == 0) e.SortOrder = (Db.CalendarCategories.Max(c => (int?)c.SortOrder) ?? 0) + 1;
        if (e.Slug == "") e.Slug = "pending";
    }
    // Slug "cat_{id}" só existe depois do insert.
    protected override async Task AfterSave(CalendarCategory e)
    {
        if (e.Slug == "pending") { e.Slug = $"cat_{e.Id}"; await Db.SaveChangesAsync(); }
    }
    [GeneratedRegex("^#[0-9a-fA-F]{6}$")] private static partial Regex ColorRegex();
}

// ── FAQ ─────────────────────────────────────────────────────────────────

[Route("api/admin/faqs")]
public class FaqsAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<Faq>(db, a, f)
{
    protected override string Key => "faq";
    protected override string Title => "FAQ";
    protected override IQueryable<Faq> Ordered(IQueryable<Faq> q) => q.OrderBy(x => x.SortOrder).ThenBy(x => x.Id);
    protected override IEnumerable<string?> FilePaths(Faq e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "question", "pergunta", 500);
        Required(errors, b, "answer", "resposta", 10000);
        Required(errors, b, "category", "categoria", 50);
        return errors;
    }
    protected override void Apply(Faq e, Body b)
    {
        e.Question = b.Str("question")!.Trim();
        e.Answer = b.Str("answer")!.Trim();
        e.Category = b.Str("category")!;
        e.SortOrder = b.Int("sortOrder");
        e.Active = b.Bool("active", true);
    }
    protected override void Touch(Faq e, bool creating) { if (creating) e.CreatedAt = DateTime.UtcNow; }
}

[Route("api/admin/faq-categories")]
public class FaqCategoriesAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<FaqCategory>(db, a, f)
{
    protected override string Key => "faq.category";
    protected override string Title => "Categorias de FAQ";
    protected override IQueryable<FaqCategory> Ordered(IQueryable<FaqCategory> q) => q.OrderBy(c => c.SortOrder).ThenBy(c => c.Id);
    protected override IEnumerable<string?> FilePaths(FaqCategory e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome da categoria", 100);
        return errors;
    }
    protected override void Apply(FaqCategory e, Body b)
    {
        e.Name = b.Str("name")!.Trim();
        if (e.Id == 0) { e.SortOrder = (Db.FaqCategories.Max(c => (int?)c.SortOrder) ?? 0) + 1; e.Slug = "pending"; }
    }
    protected override async Task AfterSave(FaqCategory e)
    {
        if (e.Slug == "pending") { e.Slug = $"faq_{e.Id}"; await Db.SaveChangesAsync(); }
    }
}

// ── Manuais ─────────────────────────────────────────────────────────────

[Route("api/admin/manuals")]
public class ManualsAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<Manual>(db, a, f)
{
    protected override string Key => "manuals";
    protected override string Title => "Manuais";
    protected override IQueryable<Manual> Ordered(IQueryable<Manual> q) => q.OrderBy(m => m.Category).ThenBy(m => m.SortOrder).ThenBy(m => m.Id);
    protected override IEnumerable<string?> FilePaths(Manual e) => [e.ImagePath, e.PdfPath];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "title", "título");
        Required(errors, b, "category", "categoria", 50);
        if (b.Str("category") is { Length: > 0 } c && !Db.ManualCategories.Any(x => x.CategoryKey == c)) errors["category"] = "Categoria inexistente.";
        if (b.Str("mediaType") is not ("pdf" or "video")) errors["mediaType"] = "Tipo de mídia inválido.";
        Url(errors, b, "pdfUrl", "link do PDF", 2000);
        Url(errors, b, "videoUrl", "link do vídeo", 2000);
        return errors;
    }
    protected override void Apply(Manual e, Body b)
    {
        e.Category = b.Str("category")!;
        e.Title = b.Str("title")!.Trim();
        e.Description = b.Str("description");
        e.MediaType = b.Str("mediaType")!;
        e.PdfUrl = b.Str("pdfUrl");
        e.VideoUrl = b.Str("videoUrl");
        e.ImagePath = FilePath(b, "imagePath", "manuals", e.ImagePath);
        e.ImageFilename = e.ImagePath is null ? null : FileName(b, "imageFilename", e.ImageFilename);
        e.PdfPath = FilePath(b, "pdfPath", "manuals", e.PdfPath);
        e.PdfFilename = e.PdfPath is null ? null : FileName(b, "pdfFilename", e.PdfFilename);
        e.SortOrder = b.Int("sortOrder");
    }
    protected override void Touch(Manual e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }
}

[ApiController, Authorize]
[Route("api/admin/manual-categories")]
public partial class ManualCategoriesAdminController(AppDbContext db, AuditService audit, FileStore files) : ControllerBase
{
    [HttpGet]
    public async Task<IActionResult> List() =>
        Ok(await db.ManualCategories.AsNoTracking().OrderBy(c => c.SortOrder).ThenBy(c => c.CategoryKey)
            .Select(c => new { key = c.CategoryKey, title = c.Title, manualsTitle = c.ManualsTitle, videosTitle = c.VideosTitle, sortOrder = c.SortOrder }).ToListAsync());

    [HttpPost]
    public Task<IActionResult> Create([FromBody] System.Text.Json.JsonElement json) => Save(null, json);

    [HttpPut("{key}")]
    public Task<IActionResult> Update(string key, [FromBody] System.Text.Json.JsonElement json) => Save(key, json);

    private async Task<IActionResult> Save(string? existing, System.Text.Json.JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        var key = existing ?? Unsafe().Replace((b.Str("key") ?? "").ToLowerInvariant(), "");
        var title = b.Str("title")?.Trim();
        if (existing is null)
        {
            if (key.Length == 0) errors["key"] = "O campo chave é obrigatório.";
            else if (key.Length > 50) errors["key"] = "A chave deve ter no máximo 50 caracteres.";
            else if (await db.ManualCategories.AnyAsync(c => c.CategoryKey == key)) errors["key"] = "Essa chave já está em uso.";
        }
        if (string.IsNullOrWhiteSpace(title)) errors["title"] = "O campo título é obrigatório.";
        else if (title.Length > 255) errors["title"] = "O título deve ter no máximo 255 caracteres.";
        if ((b.Str("manualsTitle")?.Length ?? 0) > 255) errors["manualsTitle"] = "Máximo de 255 caracteres.";
        if ((b.Str("videosTitle")?.Length ?? 0) > 255) errors["videosTitle"] = "Máximo de 255 caracteres.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        var c = existing is null ? null : await db.ManualCategories.FindAsync(existing);
        if (existing is not null && c is null) return NotFound();
        var creating = c is null;
        c ??= new ManualCategory { CategoryKey = key };
        c.Title = title!;
        c.ManualsTitle = string.IsNullOrWhiteSpace(b.Str("manualsTitle")) ? null : b.Str("manualsTitle");
        c.VideosTitle = string.IsNullOrWhiteSpace(b.Str("videosTitle")) ? null : b.Str("videosTitle");
        c.SortOrder = b.Int("sortOrder");
        if (creating) db.ManualCategories.Add(c);
        await db.SaveChangesAsync();
        await audit.LogAsync("manuals.category_saved", $"Categoria '{c.Title}' salva");
        return Ok(new { key = c.CategoryKey, title = c.Title, manualsTitle = c.ManualsTitle, videosTitle = c.VideosTitle, sortOrder = c.SortOrder });
    }

    /// <summary>Remove a categoria e, em cascata, manuais e vídeos (com os arquivos dos manuais).</summary>
    [HttpDelete("{key}")]
    public async Task<IActionResult> Delete(string key)
    {
        var c = await db.ManualCategories.FindAsync(key);
        if (c is null) return NotFound();
        var manuals = await db.Manuals.Where(m => m.Category == key).ToListAsync();
        var paths = manuals.SelectMany(m => new[] { m.ImagePath, m.PdfPath }).ToArray();
        db.Manuals.RemoveRange(manuals);
        db.ManualVideos.RemoveRange(db.ManualVideos.Where(v => v.Category == key));
        db.ManualCategories.Remove(c);
        await db.SaveChangesAsync();
        files.Delete(paths);
        await audit.LogAsync("manuals.category_deleted", $"Categoria '{key}' e seus manuais removidos", "warning");
        return NoContent();
    }

    [HttpGet("/api/admin/manual-page")]
    public async Task<IActionResult> PageConfig()
    {
        var cfg = await db.ManualPageConfigs.AsNoTracking().ToDictionaryAsync(x => x.ConfigKey, x => x.ConfigValue);
        return Ok(new { title = cfg.GetValueOrDefault("title") ?? "Manuais e Tutoriais", intro = cfg.GetValueOrDefault("intro") ?? "" });
    }

    [HttpPut("/api/admin/manual-page")]
    public async Task<IActionResult> SavePageConfig([FromBody] System.Text.Json.JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        if (string.IsNullOrWhiteSpace(b.Str("title"))) errors["title"] = "O campo título é obrigatório.";
        else if (b.Str("title")!.Length > 255) errors["title"] = "Máximo de 255 caracteres.";
        if ((b.Str("intro")?.Length ?? 0) > 5000) errors["intro"] = "Máximo de 5000 caracteres.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });
        foreach (var (k, v) in new[] { ("title", b.Str("title")!), ("intro", b.Str("intro") ?? "") })
        {
            var row = await db.ManualPageConfigs.FindAsync(k);
            if (row is null) db.ManualPageConfigs.Add(new ManualPageConfig { ConfigKey = k, ConfigValue = v });
            else row.ConfigValue = v;
        }
        await db.SaveChangesAsync();
        await audit.LogAsync("manuals.page_config_updated", "Configuração da página de manuais salva");
        return Ok(new { title = b.Str("title"), intro = b.Str("intro") ?? "" });
    }

    [GeneratedRegex("[^a-z0-9_\\-]")] private static partial Regex Unsafe();
}
