using System.Text.Json;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

internal static class AvaRules
{
    /// <summary>Campos de oferta que guardam o nome de uma opção: chave JSON → (lista, leitura, gravação).</summary>
    public static readonly (string Key, string Kind, Func<AvaOffering, string?> Get, Action<AvaOffering, string?> Set)[] OfferingFields =
    [
        ("classType", "classtype", o => o.ClassType, (o, v) => o.ClassType = v),
        ("source", "source", o => o.Source, (o, v) => o.Source = v),
        ("status", "status", o => o.Status, (o, v) => o.Status = v),
        ("contentStatus", "content", o => o.ContentStatus, (o, v) => o.ContentStatus = v),
        ("scheduleReceived", "check", o => o.ScheduleReceived, (o, v) => o.ScheduleReceived = v),
        ("schedulePdf", "check", o => o.SchedulePdf, (o, v) => o.SchedulePdf = v),
        ("restrictDate", "check", o => o.RestrictDate, (o, v) => o.RestrictDate = v),
        ("feedbackDate", "check", o => o.FeedbackDate, (o, v) => o.FeedbackDate = v),
        ("visibility", "visibility", o => o.Visibility, (o, v) => o.Visibility = v),
        ("linkGenerated", "check", o => o.LinkGenerated, (o, v) => o.LinkGenerated = v),
        ("linkInAva", "check", o => o.LinkInAva, (o, v) => o.LinkInAva = v),
        ("linkSent", "linksent", o => o.LinkSent, (o, v) => o.LinkSent = v),
    ];

    public static async Task<Dictionary<string, List<AvaOption>>> Options(AppDbContext db) =>
        (await db.AvaOptions.AsNoTracking().ToListAsync()).GroupBy(o => o.Kind).ToDictionary(g => g.Key, g => g.ToList());

    /// <summary>Nome oficial da opção (sem diferenciar maiúsculas) ou null.</summary>
    public static string? Canon(Dictionary<string, List<AvaOption>> opts, string kind, string? v) =>
        string.IsNullOrWhiteSpace(v) ? null : opts.GetValueOrDefault(kind)?.FirstOrDefault(o => string.Equals(o.Name, v.Trim(), StringComparison.OrdinalIgnoreCase))?.Name;
}

// ---------- Cadastros simples (CRUD genérico) ----------

[Route("api/admin/ava/terms")]
public class AvaTermsController(AppDbContext db, AuditService a, FileStore f) : ResourceController<AvaTerm>(db, a, f)
{
    protected override string Key => "ava-terms";
    protected override string Title => "Montagem AVA · Períodos";
    protected override IQueryable<AvaTerm> Ordered(IQueryable<AvaTerm> q) => q.OrderByDescending(t => t.Name);
    protected override IEnumerable<string?> FilePaths(AvaTerm e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "período", 20);
        var name = b.Str("name")?.Trim(); var self = (long)b.Int("id", 0);
        if (errors.Count == 0 && Db.AvaTerms.Any(t => t.Name == name && t.Id != self)) errors["name"] = "Já existe esse período.";
        return errors;
    }
    protected override void Apply(AvaTerm e, Body b) { e.Name = b.Str("name")!.Trim(); e.Active = b.Bool("active", true); }
    protected override void Touch(AvaTerm e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }
}

[Route("api/admin/ava/courses")]
public class AvaCoursesController(AppDbContext db, AuditService a, FileStore f) : ResourceController<AvaCourse>(db, a, f)
{
    protected override string Key => "ava-courses";
    protected override string Title => "Montagem AVA · Cursos";
    protected override IQueryable<AvaCourse> Ordered(IQueryable<AvaCourse> q) => q.OrderBy(c => c.Area).ThenBy(c => c.Name);
    protected override IEnumerable<string?> FilePaths(AvaCourse e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome", 150); Max(errors, b, "code", "sigla", 20); Max(errors, b, "area", "área", 80);
        var name = b.Str("name")?.Trim(); var self = (long)b.Int("id", 0);
        if (errors.Count == 0 && Db.AvaCourses.Any(c => c.Name == name && c.Id != self)) errors["name"] = "Já existe um curso com esse nome.";
        return errors;
    }
    protected override void Apply(AvaCourse e, Body b)
    {
        e.Name = b.Str("name")!.Trim(); e.Code = string.IsNullOrWhiteSpace(b.Str("code")) ? null : b.Str("code")!.Trim().ToUpperInvariant();
        e.Area = string.IsNullOrWhiteSpace(b.Str("area")) ? null : b.Str("area")!.Trim(); e.Active = b.Bool("active", true);
    }
    protected override void Touch(AvaCourse e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }
}

[Route("api/admin/ava/term-dates")]
public class AvaTermDatesController(AppDbContext db, AuditService a, FileStore f) : ResourceController<AvaTermDate>(db, a, f)
{
    protected override string Key => "ava-term-dates";
    protected override string Title => "Montagem AVA · Início das aulas";
    protected override IQueryable<AvaTermDate> Ordered(IQueryable<AvaTermDate> q) => q.OrderBy(t => t.StartDate);
    protected override IEnumerable<string?> FilePaths(AvaTermDate e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "modality", "modalidade", 60); Max(errors, b, "audience", "público", 60);
        var term = (long)b.Int("termId", 0);
        if (!Db.AvaTerms.Any(t => t.Id == term)) errors["termId"] = "Selecione o período.";
        return errors;
    }
    protected override void Apply(AvaTermDate e, Body b)
    {
        e.TermId = b.Int("termId"); e.Modality = b.Str("modality")!.Trim(); e.Audience = string.IsNullOrWhiteSpace(b.Str("audience")) ? null : b.Str("audience")!.Trim();
        e.StartDate = b.Date("startDate") is { } d ? d.ToDateTime(TimeOnly.MinValue) : null;
    }
    protected override object View(AvaTermDate e) => new { e.Id, e.TermId, e.Modality, e.Audience, startDate = e.StartDate };
}

[Route("api/admin/ava/offer-formats")]
public class AvaOfferFormatsController(AppDbContext db, AuditService a, FileStore f) : ResourceController<AvaOfferFormat>(db, a, f)
{
    protected override string Key => "ava-offer-formats";
    protected override string Title => "Montagem AVA · Formato de oferta";
    protected override IQueryable<AvaOfferFormat> Ordered(IQueryable<AvaOfferFormat> q) => q.OrderBy(t => t.CourseName);
    protected override IEnumerable<string?> FilePaths(AvaOfferFormat e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "courseName", "curso", 150);
        foreach (var k in new[] { "presencialPremium", "presencialNoturno", "semipresencial", "eadAoVivo", "eadDigital" }) Max(errors, b, k, "formato", 60);
        var term = (long)b.Int("termId", 0);
        if (!Db.AvaTerms.Any(t => t.Id == term)) errors["termId"] = "Selecione o período.";
        return errors;
    }
    private static string? N(string? s) => string.IsNullOrWhiteSpace(s) ? null : s.Trim();
    protected override void Apply(AvaOfferFormat e, Body b)
    {
        e.TermId = b.Int("termId"); e.CourseName = b.Str("courseName")!.Trim();
        e.PresencialPremium = N(b.Str("presencialPremium")); e.PresencialNoturno = N(b.Str("presencialNoturno")); e.Semipresencial = N(b.Str("semipresencial"));
        e.EadAoVivo = N(b.Str("eadAoVivo")); e.EadDigital = N(b.Str("eadDigital"));
    }
}

[Route("api/admin/ava/controls")]
public class AvaControlsController(AppDbContext db, AuditService a, FileStore f) : ResourceController<AvaCourseControl>(db, a, f)
{
    protected override string Key => "ava-controls";
    protected override string Title => "Montagem AVA · Controle por curso";
    protected override IQueryable<AvaCourseControl> Ordered(IQueryable<AvaCourseControl> q) => q.OrderByDescending(c => c.TermId).ThenBy(c => c.Phase).ThenBy(c => c.CourseId);
    protected override IEnumerable<string?> FilePaths(AvaCourseControl e) => [];
    private static string? N(string? s) => string.IsNullOrWhiteSpace(s) ? null : s.Trim();
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        var term = (long)b.Int("termId", 0); var course = (long)b.Int("courseId", 0); var phase = b.Int("phase", 0); var self = (long)b.Int("id", 0);
        if (!Db.AvaTerms.Any(t => t.Id == term)) errors["termId"] = "Selecione o período.";
        if (!Db.AvaCourses.Any(c => c.Id == course)) errors["courseId"] = "Selecione o curso.";
        if (phase is not (1 or 2)) errors["phase"] = "Fase inválida.";
        Max(errors, b, "responsible", "responsável", 80);
        var opts = AvaRules.Options(Db).GetAwaiter().GetResult();
        foreach (var k in new[] { "contentsStatus", "offersStatus", "schedulesStatus" })
            if (b.Str(k) is { Length: > 0 } v && AvaRules.Canon(opts, "delivery", v) is null) errors[k] = "Opção inválida.";
        if (errors.Count == 0 && Db.AvaCourseControls.Any(c => c.TermId == term && c.CourseId == course && c.Phase == phase && c.Id != self)) errors["courseId"] = "Esse curso já tem controle nessa fase e período.";
        return errors;
    }
    protected override void Apply(AvaCourseControl e, Body b)
    {
        var opts = AvaRules.Options(Db).GetAwaiter().GetResult();
        e.TermId = b.Int("termId"); e.CourseId = b.Int("courseId"); e.Phase = b.Int("phase"); e.Responsible = N(b.Str("responsible"));
        e.ContentsReceivedAt = b.Date("contentsReceivedAt") is { } a ? a.ToDateTime(TimeOnly.MinValue) : null;
        e.OffersReceivedAt = b.Date("offersReceivedAt") is { } c ? c.ToDateTime(TimeOnly.MinValue) : null;
        e.SchedulesReceivedAt = b.Date("schedulesReceivedAt") is { } d ? d.ToDateTime(TimeOnly.MinValue) : null;
        e.ContentsStatus = AvaRules.Canon(opts, "delivery", b.Str("contentsStatus")); e.OffersStatus = AvaRules.Canon(opts, "delivery", b.Str("offersStatus"));
        e.SchedulesStatus = AvaRules.Canon(opts, "delivery", b.Str("schedulesStatus")); e.Notes = N(b.Str("notes"));
    }
}

// ---------- Listas de opções (status etc.) ----------

[Route("api/admin/ava/options")]
public class AvaOptionsController(AppDbContext db, AuditService a, FileStore f) : ResourceController<AvaOption>(db, a, f)
{
    protected override string Key => "ava-options";
    protected override string Title => "Montagem AVA · Listas de opções";
    protected override IQueryable<AvaOption> Ordered(IQueryable<AvaOption> q) => q.OrderBy(o => o.Kind).ThenBy(o => o.SortOrder).ThenBy(o => o.Id);
    protected override IEnumerable<string?> FilePaths(AvaOption e) => [];
    private string? _oldName;

    [HttpGet("by-kind/{kind}")]
    public async Task<IActionResult> ByKind(string kind) =>
        Ok(await Db.AvaOptions.AsNoTracking().Where(o => o.Kind == kind && o.Active).OrderBy(o => o.SortOrder).ThenBy(o => o.Id).Select(o => new { o.Name, o.Color }).ToListAsync());

    [HttpGet("kinds")]
    public IActionResult Kinds() => Ok(AvaCatalog.Kinds.Select(k => new { kind = k.Kind, label = k.Label }));

    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome", 60);
        var kind = b.Str("kind") ?? "";
        if (!AvaCatalog.Kinds.Any(k => k.Kind == kind)) errors["kind"] = "Lista inválida.";
        var color = b.Str("color");
        if (string.IsNullOrWhiteSpace(color) || !System.Text.RegularExpressions.Regex.IsMatch(color, "^#[0-9a-fA-F]{6}$")) errors["color"] = "Informe uma cor no formato #RRGGBB.";
        var name = b.Str("name")?.Trim(); var self = (long)b.Int("id", 0);
        if (errors.Count == 0 && Db.AvaOptions.Any(o => o.Kind == kind && o.Name == name && o.Id != self)) errors["name"] = "Já existe essa opção nessa lista.";
        return errors;
    }
    protected override void Apply(AvaOption e, Body b)
    {
        _oldName = e.Id == 0 ? null : e.Name;
        if (e.Id == 0) e.Kind = b.Str("kind")!;   // a lista não muda depois de criada
        e.Name = b.Str("name")!.Trim(); e.Color = b.Str("color")!.ToLowerInvariant(); e.IsDone = b.Bool("isDone"); e.SortOrder = b.Int("sortOrder"); e.Active = b.Bool("active", true);
    }

    protected override async Task AfterSave(AvaOption e)
    {
        if (_oldName is null || _oldName == e.Name) return;
        var (o, n) = (_oldName, e.Name);
        switch (e.Kind)
        {
            case "status": await Db.AvaOfferings.Where(x => x.Status == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.Status, n)); break;
            case "content": await Db.AvaOfferings.Where(x => x.ContentStatus == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.ContentStatus, n)); break;
            case "source": await Db.AvaOfferings.Where(x => x.Source == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.Source, n)); break;
            case "visibility": await Db.AvaOfferings.Where(x => x.Visibility == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.Visibility, n)); break;
            case "linksent": await Db.AvaOfferings.Where(x => x.LinkSent == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.LinkSent, n)); break;
            case "classtype": await Db.AvaOfferings.Where(x => x.ClassType == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.ClassType, n)); break;
            case "check":
                await Db.AvaOfferings.Where(x => x.ScheduleReceived == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.ScheduleReceived, n));
                await Db.AvaOfferings.Where(x => x.SchedulePdf == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.SchedulePdf, n));
                await Db.AvaOfferings.Where(x => x.RestrictDate == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.RestrictDate, n));
                await Db.AvaOfferings.Where(x => x.FeedbackDate == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.FeedbackDate, n));
                await Db.AvaOfferings.Where(x => x.LinkGenerated == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.LinkGenerated, n));
                await Db.AvaOfferings.Where(x => x.LinkInAva == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.LinkInAva, n)); break;
            case "recorded": await Db.AvaRecordedSlots.Where(x => x.Status == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.Status, n)); break;
            case "delivery":
                await Db.AvaCourseControls.Where(x => x.ContentsStatus == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.ContentsStatus, n));
                await Db.AvaCourseControls.Where(x => x.OffersStatus == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.OffersStatus, n));
                await Db.AvaCourseControls.Where(x => x.SchedulesStatus == o).ExecuteUpdateAsync(x => x.SetProperty(y => y.SchedulesStatus, n)); break;
        }
    }

    private async Task<int> Usage(AvaOption s)
    {
        var n = s.Name;
        return s.Kind switch
        {
            "status" => await Db.AvaOfferings.CountAsync(x => x.Status == n),
            "content" => await Db.AvaOfferings.CountAsync(x => x.ContentStatus == n),
            "source" => await Db.AvaOfferings.CountAsync(x => x.Source == n),
            "visibility" => await Db.AvaOfferings.CountAsync(x => x.Visibility == n),
            "linksent" => await Db.AvaOfferings.CountAsync(x => x.LinkSent == n),
            "classtype" => await Db.AvaOfferings.CountAsync(x => x.ClassType == n),
            "check" => await Db.AvaOfferings.CountAsync(x => x.ScheduleReceived == n || x.SchedulePdf == n || x.RestrictDate == n || x.FeedbackDate == n || x.LinkGenerated == n || x.LinkInAva == n),
            "recorded" => await Db.AvaRecordedSlots.CountAsync(x => x.Status == n),
            "delivery" => await Db.AvaCourseControls.CountAsync(x => x.ContentsStatus == n || x.OffersStatus == n || x.SchedulesStatus == n),
            _ => 0,
        };
    }

    public override async Task<IActionResult> Delete(long id)
    {
        var s = await Db.AvaOptions.FindAsync(id);
        if (s is null) return NotFound();
        var used = await Usage(s);
        if (used > 0) return UnprocessableEntity(new { errors = new Dictionary<string, string>(), message = $"\"{s.Name}\" está em uso em {used} registro(s). Desative-a em vez de excluir." });
        return await base.Delete(id);
    }
}
