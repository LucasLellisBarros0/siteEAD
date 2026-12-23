using System.Text.Json;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

/// <summary>Montagem AVA: ofertas (abas 1ª/2ª Fase), aulas gravadas, painel e importação da planilha.</summary>
[ApiController, Authorize]
[Route("api/admin/ava")]
public class AvaMainController(AppDbContext db, AuditService audit) : ControllerBase
{
    private static string? N(string? s) => string.IsNullOrWhiteSpace(s) ? null : s.Trim();

    [HttpGet("meta")]
    public async Task<IActionResult> Meta()
    {
        var opts = await AvaRules.Options(db);
        return Ok(new
        {
            terms = await db.AvaTerms.AsNoTracking().OrderByDescending(t => t.Name).Select(t => new { t.Id, t.Name, t.Active }).ToListAsync(),
            courses = await db.AvaCourses.AsNoTracking().Where(c => c.Active).OrderBy(c => c.Name).Select(c => new { c.Id, c.Code, c.Name, c.Area }).ToListAsync(),
            options = opts.ToDictionary(k => k.Key, k => k.Value.Where(o => o.Active).OrderBy(o => o.SortOrder).ThenBy(o => o.Id).Select(o => new { o.Name, o.Color, o.IsDone })),
            phases = new[] { 1, 2 },
        });
    }

    // ---------- Ofertas ----------

    private object OfferingView(AvaOffering o, Dictionary<long, AvaCourse> courses) => new
    {
        o.Id, o.TermId, o.Phase, o.GroupLabel, o.CourseId, courseCode = o.CourseId is { } c ? courses.GetValueOrDefault(c)?.Code : null, courseName = o.CourseId is { } c2 ? courses.GetValueOrDefault(c2)?.Name : null,
        o.DisciplineName, o.MoodleId, o.ClassType, o.ClassLetter, o.IntegratingCourse, o.Source, o.Status, o.ContentStatus, o.ScheduleReceived, o.SchedulePdf, o.RestrictDate, o.FeedbackDate,
        o.Visibility, o.LinkGenerated, o.LinkInAva, o.LinkSent, o.ZoomUrl, o.BackupUrl, o.Notes, o.SortOrder,
    };

    [HttpGet("offerings")]
    public async Task<IActionResult> Offerings([FromQuery] long? termId, [FromQuery] int? phase, [FromQuery] long? courseId, [FromQuery] string? status, [FromQuery] string? q, [FromQuery] int page = 1, [FromQuery] int pageSize = 50)
    {
        pageSize = Math.Clamp(pageSize, 1, 200); page = Math.Max(page, 1);
        var query = db.AvaOfferings.AsNoTracking().AsQueryable();
        if (termId is > 0) query = query.Where(o => o.TermId == termId);
        if (phase is 1 or 2) query = query.Where(o => o.Phase == phase);
        if (courseId is > 0) query = query.Where(o => o.CourseId == courseId);
        if (!string.IsNullOrEmpty(status)) query = query.Where(o => o.Status == status);
        if (!string.IsNullOrWhiteSpace(q)) { var t = q.Trim(); query = query.Where(o => o.DisciplineName.Contains(t) || (o.MoodleId != null && o.MoodleId.Contains(t)) || (o.Notes != null && o.Notes.Contains(t)) || (o.IntegratingCourse != null && o.IntegratingCourse.Contains(t))); }
        var total = await query.CountAsync();
        var rows = await query.OrderBy(o => o.Phase).ThenBy(o => o.SortOrder).ThenBy(o => o.Id).Skip((page - 1) * pageSize).Take(pageSize).ToListAsync();
        var courses = await db.AvaCourses.AsNoTracking().ToDictionaryAsync(c => c.Id);
        return Ok(new { total, page, pageSize, data = rows.Select(o => OfferingView(o, courses)) });
    }

    [HttpPost("offerings")]
    public Task<IActionResult> CreateOffering([FromBody] JsonElement json) => SaveOffering(null, json);

    [HttpPut("offerings/{id:long}")]
    public Task<IActionResult> UpdateOffering(long id, [FromBody] JsonElement json) => SaveOffering(id, json);

    private async Task<IActionResult> SaveOffering(long? id, JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        var opts = await AvaRules.Options(db);
        if (string.IsNullOrWhiteSpace(b.Str("disciplineName"))) errors["disciplineName"] = "O campo disciplina é obrigatório.";
        else if (b.Str("disciplineName")!.Length > 250) errors["disciplineName"] = "A disciplina deve ter no máximo 250 caracteres.";
        if (!await db.AvaTerms.AnyAsync(t => t.Id == (long)b.Int("termId", 0))) errors["termId"] = "Selecione o período.";
        if (b.Int("phase", 0) is not (1 or 2)) errors["phase"] = "Fase inválida.";
        var courseId = (long)b.Int("courseId", 0);
        if (courseId > 0 && !await db.AvaCourses.AnyAsync(c => c.Id == courseId)) errors["courseId"] = "Curso inválido.";
        foreach (var (key, kind, _, _) in AvaRules.OfferingFields)
            if (b.Str(key) is { Length: > 0 } v && AvaRules.Canon(opts, kind, v) is null) errors[key] = "Opção inválida.";
        foreach (var (k, max) in new[] { ("moodleId", 60), ("classLetter", 60), ("integratingCourse", 60), ("groupLabel", 60), ("zoomUrl", 500), ("backupUrl", 500) })
            if ((b.Str(k)?.Length ?? 0) > max) errors[k] = $"Máximo de {max} caracteres.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        AvaOffering? e = null;
        if (id is not null && (e = await db.AvaOfferings.FindAsync(id.Value)) is null) return NotFound();
        var creating = e is null;
        e ??= new AvaOffering { CreatedAt = DateTime.UtcNow, SortOrder = (await db.AvaOfferings.Where(o => o.TermId == b.Int("termId", 0) && o.Phase == b.Int("phase", 0)).MaxAsync(o => (int?)o.SortOrder) ?? -1) + 1 };
        e.TermId = b.Int("termId"); e.Phase = b.Int("phase"); e.CourseId = courseId > 0 ? courseId : null;
        e.DisciplineName = b.Str("disciplineName")!.Trim(); e.MoodleId = N(b.Str("moodleId")); e.ClassLetter = N(b.Str("classLetter"));
        e.IntegratingCourse = N(b.Str("integratingCourse")); e.GroupLabel = N(b.Str("groupLabel")); e.ZoomUrl = N(b.Str("zoomUrl")); e.BackupUrl = N(b.Str("backupUrl")); e.Notes = N(b.Str("notes"));
        foreach (var (key, kind, _, set) in AvaRules.OfferingFields) set(e, AvaRules.Canon(opts, kind, b.Str(key)));
        e.UpdatedAt = DateTime.UtcNow;
        if (creating) db.AvaOfferings.Add(e);
        await db.SaveChangesAsync();
        await audit.LogAsync($"ava-offerings.{(creating ? "created" : "updated")}", $"Oferta #{e.Id} salva em Montagem AVA");
        return await OneOffering(e.Id, creating);
    }

    private async Task<IActionResult> OneOffering(long id, bool created = false)
    {
        var o = await db.AvaOfferings.AsNoTracking().FirstAsync(x => x.Id == id);
        var view = OfferingView(o, await db.AvaCourses.AsNoTracking().ToDictionaryAsync(c => c.Id));
        return created ? Created($"/api/admin/ava/offerings/{id}", view) : Ok(view);
    }

    /// <summary>Troca rápida de um campo de lista (status, cronograma, link...) direto no cartão.</summary>
    [HttpPatch("offerings/{id:long}/field")]
    public async Task<IActionResult> SetField(long id, [FromBody] JsonElement json)
    {
        var b = new Body(json);
        var e = await db.AvaOfferings.FindAsync(id);
        if (e is null) return NotFound();
        var f = AvaRules.OfferingFields.FirstOrDefault(x => x.Key == b.Str("field"));
        var opts = await AvaRules.Options(db);
        var value = AvaRules.Canon(opts, f.Kind ?? "", b.Str("value"));
        if (f.Key is null || (value is null && !string.IsNullOrEmpty(b.Str("value"))))
            return UnprocessableEntity(new { errors = new Dictionary<string, string> { ["value"] = "Campo ou opção inválida." } });
        f.Set(e, value);
        e.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
        await audit.LogAsync("ava-offerings.field", $"Oferta #{id}: {f.Key} → {value ?? "(vazio)"}");
        return await OneOffering(id);
    }

    [HttpDelete("offerings/{id:long}")]
    public async Task<IActionResult> DeleteOffering(long id)
    {
        var e = await db.AvaOfferings.FindAsync(id);
        if (e is null) return NotFound();
        db.AvaOfferings.Remove(e);
        await db.SaveChangesAsync();
        await audit.LogAsync("ava-offerings.deleted", $"Oferta #{id} removida de Montagem AVA", "warning");
        return NoContent();
    }

    // ---------- Aulas gravadas ----------

    private static object RecordedView(AvaRecorded r, IEnumerable<AvaRecordedSlot> slots) => new
    {
        r.Id, r.TermId, r.Phase, r.DisciplineName, r.CourseName, r.MoodleId, r.Notes, r.SortOrder,
        slots = slots.OrderBy(s => s.Slot).Select(s => new { s.Slot, s.WeekLabel, interactionDate = s.InteractionDate, s.Status }),
    };

    [HttpGet("recorded")]
    public async Task<IActionResult> Recorded([FromQuery] long? termId, [FromQuery] int? phase, [FromQuery] string? q, [FromQuery] int page = 1, [FromQuery] int pageSize = 50)
    {
        pageSize = Math.Clamp(pageSize, 1, 200); page = Math.Max(page, 1);
        var query = db.AvaRecordeds.AsNoTracking().AsQueryable();
        if (termId is > 0) query = query.Where(r => r.TermId == termId);
        if (phase is 1 or 2) query = query.Where(r => r.Phase == phase);
        if (!string.IsNullOrWhiteSpace(q)) { var t = q.Trim(); query = query.Where(r => r.DisciplineName.Contains(t) || (r.CourseName != null && r.CourseName.Contains(t)) || (r.MoodleId != null && r.MoodleId.Contains(t))); }
        var total = await query.CountAsync();
        var rows = await query.OrderBy(r => r.Phase).ThenBy(r => r.SortOrder).ThenBy(r => r.Id).Skip((page - 1) * pageSize).Take(pageSize).ToListAsync();
        var ids = rows.Select(r => r.Id).ToList();
        var slots = (await db.AvaRecordedSlots.AsNoTracking().Where(s => ids.Contains(s.RecordedId)).ToListAsync()).ToLookup(s => s.RecordedId);
        return Ok(new { total, page, pageSize, data = rows.Select(r => RecordedView(r, slots[r.Id])) });
    }

    [HttpPost("recorded")]
    public Task<IActionResult> CreateRecorded([FromBody] JsonElement json) => SaveRecorded(null, json);

    [HttpPut("recorded/{id:long}")]
    public Task<IActionResult> UpdateRecorded(long id, [FromBody] JsonElement json) => SaveRecorded(id, json);

    private async Task<IActionResult> SaveRecorded(long? id, JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        var opts = await AvaRules.Options(db);
        if (string.IsNullOrWhiteSpace(b.Str("disciplineName"))) errors["disciplineName"] = "O campo disciplina é obrigatório.";
        if (!await db.AvaTerms.AnyAsync(t => t.Id == (long)b.Int("termId", 0))) errors["termId"] = "Selecione o período.";
        if (b.Int("phase", 0) is not (1 or 2)) errors["phase"] = "Fase inválida.";
        var slots = new List<(int Slot, string? Week, DateTime? Date, string? Status)>();
        if (b.Raw("slots") is { ValueKind: JsonValueKind.Array } arr)
            foreach (var el in arr.EnumerateArray())
            {
                var sb = new Body(el); var n = sb.Int("slot", 0);
                var st = AvaRules.Canon(opts, "recorded", sb.Str("status"));
                if (n is < 1 or > 6) { errors["slots"] = "Interação inválida (1 a 6)."; continue; }
                if (!string.IsNullOrWhiteSpace(sb.Str("status")) && st is null) errors[$"slots.{n}.status"] = "Status inválido.";
                if ((sb.Str("weekLabel")?.Length ?? 0) > 60) errors[$"slots.{n}.weekLabel"] = "Máximo de 60 caracteres.";
                slots.Add((n, N(sb.Str("weekLabel")), sb.Date("interactionDate") is { } d ? d.ToDateTime(TimeOnly.MinValue) : null, st));
            }
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        AvaRecorded? e = null;
        if (id is not null && (e = await db.AvaRecordeds.FindAsync(id.Value)) is null) return NotFound();
        var creating = e is null;
        e ??= new AvaRecorded { CreatedAt = DateTime.UtcNow, SortOrder = (await db.AvaRecordeds.Where(o => o.TermId == b.Int("termId", 0) && o.Phase == b.Int("phase", 0)).MaxAsync(o => (int?)o.SortOrder) ?? -1) + 1 };
        e.TermId = b.Int("termId"); e.Phase = b.Int("phase"); e.DisciplineName = b.Str("disciplineName")!.Trim(); e.CourseName = N(b.Str("courseName")); e.MoodleId = N(b.Str("moodleId")); e.Notes = N(b.Str("notes")); e.UpdatedAt = DateTime.UtcNow;
        if (creating) db.AvaRecordeds.Add(e);
        await db.SaveChangesAsync();

        var existing = await db.AvaRecordedSlots.Where(s => s.RecordedId == e.Id).ToListAsync();
        foreach (var (n, week, date, st) in slots.GroupBy(s => s.Slot).Select(g => g.Last()))
        {
            var row = existing.FirstOrDefault(s => s.Slot == n);
            if (week is null && date is null && st is null) { if (row is not null) db.AvaRecordedSlots.Remove(row); continue; }
            if (row is null) db.AvaRecordedSlots.Add(row = new AvaRecordedSlot { RecordedId = e.Id, Slot = n });
            row.WeekLabel = week; row.InteractionDate = date; row.Status = st;
        }
        await db.SaveChangesAsync();
        await audit.LogAsync($"ava-recorded.{(creating ? "created" : "updated")}", $"Aula gravada #{e.Id} salva em Montagem AVA");
        var saved = await db.AvaRecordedSlots.AsNoTracking().Where(s => s.RecordedId == e.Id).ToListAsync();
        var view = RecordedView(e, saved);
        return creating ? Created($"/api/admin/ava/recorded/{e.Id}", view) : Ok(view);
    }

    [HttpDelete("recorded/{id:long}")]
    public async Task<IActionResult> DeleteRecorded(long id)
    {
        var e = await db.AvaRecordeds.FindAsync(id);
        if (e is null) return NotFound();
        db.AvaRecordeds.Remove(e);
        await db.SaveChangesAsync();
        await audit.LogAsync("ava-recorded.deleted", $"Aula gravada #{id} removida de Montagem AVA", "warning");
        return NoContent();
    }

    // ---------- Painel ----------

    [HttpGet("dashboard")]
    public async Task<IActionResult> Dashboard([FromQuery] long? termId)
    {
        var term = termId is > 0 ? await db.AvaTerms.FindAsync(termId) : await db.AvaTerms.OrderByDescending(t => t.Name).FirstOrDefaultAsync();
        if (term is null) return Ok(new { term = (object?)null });
        var opts = await AvaRules.Options(db);
        var done = (opts.GetValueOrDefault("status") ?? []).Where(o => o.IsDone).Select(o => o.Name).ToHashSet();
        var linkDone = (opts.GetValueOrDefault("linksent") ?? []).Where(o => o.IsDone).Select(o => o.Name).ToHashSet();
        var rows = await db.AvaOfferings.AsNoTracking().Where(o => o.TermId == term.Id).Select(o => new { o.Phase, o.CourseId, o.Status, o.LinkSent, o.Visibility }).ToListAsync();
        var courses = await db.AvaCourses.AsNoTracking().OrderBy(c => c.Name).ToListAsync();
        object Agg(IEnumerable<dynamic> r) => new { total = r.Count(), done = r.Count(x => x.Status != null && done.Contains((string)x.Status)), byStatus = r.GroupBy(x => (string)(x.Status ?? "(sem status)")).ToDictionary(g => g.Key, g => g.Count()) };
        return Ok(new
        {
            term = new { term.Id, term.Name },
            totals = new
            {
                offerings = rows.Count, done = rows.Count(r => r.Status != null && done.Contains(r.Status)),
                linkPending = rows.Count(r => r.LinkSent == null || !linkDone.Contains(r.LinkSent)),
                hidden = rows.Count(r => r.Visibility == "Oculto"),
                byStatus = rows.GroupBy(r => r.Status ?? "(sem status)").ToDictionary(g => g.Key, g => g.Count()),
            },
            phases = new[] { 1, 2 }.Select(p => new { phase = p, agg = Agg(rows.Where(r => r.Phase == p).Cast<dynamic>()) }),
            courses = courses.Select(c => new
            {
                c.Id, c.Code, c.Name, c.Area,
                p1 = Agg(rows.Where(r => r.CourseId == c.Id && r.Phase == 1).Cast<dynamic>()), p2 = Agg(rows.Where(r => r.CourseId == c.Id && r.Phase == 2).Cast<dynamic>()),
            }).Where(c => ((dynamic)c.p1).total + ((dynamic)c.p2).total > 0),
        });
    }

    // ---------- Relatórios ----------

    private async Task<(AvaTerm? term, Dictionary<string, HashSet<string>> done)> ReportBase(long? termId)
    {
        var term = termId is > 0 ? await db.AvaTerms.FindAsync(termId) : await db.AvaTerms.OrderByDescending(t => t.Name).FirstOrDefaultAsync();
        var opts = await AvaRules.Options(db);
        return (term, opts.ToDictionary(k => k.Key, k => k.Value.Where(o => o.IsDone).Select(o => o.Name).ToHashSet()));
    }

    /// <summary>Ofertas ainda não prontas (status fora dos "concluídos"), com o responsável do curso vindo do controle por curso.</summary>
    [HttpGet("reports/pending")]
    public async Task<IActionResult> PendingReport([FromQuery] long? termId)
    {
        var (term, done) = await ReportBase(termId);
        if (term is null) return Ok(new { term = (object?)null, rows = Array.Empty<object>() });
        var courses = await db.AvaCourses.AsNoTracking().ToDictionaryAsync(c => c.Id);
        var resp = (await db.AvaCourseControls.AsNoTracking().Where(c => c.TermId == term.Id).ToListAsync()).ToDictionary(c => (c.CourseId, c.Phase), c => c.Responsible);
        var list = await db.AvaOfferings.AsNoTracking().Where(o => o.TermId == term.Id).OrderBy(o => o.Phase).ThenBy(o => o.SortOrder).ToListAsync();
        var rows = list.Where(o => o.Status is null || !done["status"].Contains(o.Status)).Select(o => new
        {
            o.Id, o.Phase, o.CourseId, courseName = o.CourseId is { } c ? courses.GetValueOrDefault(c)?.Name : null, courseCode = o.CourseId is { } c2 ? courses.GetValueOrDefault(c2)?.Code : null,
            responsible = o.CourseId is { } c3 ? resp.GetValueOrDefault((c3, o.Phase)) : null,
            o.DisciplineName, o.MoodleId, o.Status, o.ContentStatus, o.Source, o.Notes,
        });
        return Ok(new { term = new { term.Id, term.Name }, rows });
    }

    /// <summary>Ofertas com link ainda por fazer: link não está no AVA ou não foi enviado.</summary>
    [HttpGet("reports/links")]
    public async Task<IActionResult> LinksReport([FromQuery] long? termId)
    {
        var (term, done) = await ReportBase(termId);
        if (term is null) return Ok(new { term = (object?)null, rows = Array.Empty<object>() });
        var courses = await db.AvaCourses.AsNoTracking().ToDictionaryAsync(c => c.Id);
        var list = await db.AvaOfferings.AsNoTracking().Where(o => o.TermId == term.Id).OrderBy(o => o.Phase).ThenBy(o => o.SortOrder).ToListAsync();
        // "Não se aplica"/"Removido"/"Prática" contam como resolvidos (IsDone); vazio conta como pendente
        bool Pend(string? v, string kind) => v is null || !done[kind].Contains(v);
        var rows = list.Select(o => new { o, noAva = Pend(o.LinkInAva, "check"), notSent = Pend(o.LinkSent, "linksent") })
            .Where(x => x.noAva || x.notSent)
            .Select(x => new
            {
                x.o.Id, x.o.Phase, courseName = x.o.CourseId is { } c ? courses.GetValueOrDefault(c)?.Name : null, courseCode = x.o.CourseId is { } c2 ? courses.GetValueOrDefault(c2)?.Code : null,
                x.o.DisciplineName, x.o.MoodleId, x.o.Status, x.o.LinkGenerated, x.o.LinkInAva, x.o.LinkSent, x.o.ZoomUrl, x.o.Visibility, pendingAva = x.noAva, pendingSend = x.notSent,
            });
        return Ok(new { term = new { term.Id, term.Name }, rows });
    }

    /// <summary>Aulas gravadas com status em aberto (não concluído); marca as que já passaram da data.</summary>
    [HttpGet("reports/recorded")]
    public async Task<IActionResult> RecordedReport([FromQuery] long? termId)
    {
        var (term, done) = await ReportBase(termId);
        if (term is null) return Ok(new { term = (object?)null, rows = Array.Empty<object>() });
        var recs = await db.AvaRecordeds.AsNoTracking().Where(r => r.TermId == term.Id).ToDictionaryAsync(r => r.Id);
        var ids = recs.Keys.ToList();
        var slots = await db.AvaRecordedSlots.AsNoTracking().Where(s => ids.Contains(s.RecordedId) && s.Status != null).ToListAsync();
        var today = DateTime.UtcNow.Date;
        var rows = slots.Where(s => !done["recorded"].Contains(s.Status!)).Select(s => new
        {
            s.RecordedId, recs[s.RecordedId].Phase, recs[s.RecordedId].DisciplineName, recs[s.RecordedId].CourseName, recs[s.RecordedId].MoodleId, s.Slot, s.WeekLabel, date = s.InteractionDate, s.Status,
            overdue = s.InteractionDate is { } d && d.Date < today, daysLate = s.InteractionDate is { } d2 && d2.Date < today ? (int)(today - d2.Date).TotalDays : 0,
        }).OrderByDescending(r => r.overdue).ThenBy(r => r.date ?? DateTime.MaxValue).ThenBy(r => r.DisciplineName).ToList();
        return Ok(new { term = new { term.Id, term.Name }, today, rows });
    }

    /// <summary>Funil de recebimento (conteúdos, ofertas, cronogramas) por curso e fase, cruzando com o que já foi ofertado.</summary>
    [HttpGet("reports/funnel")]
    public async Task<IActionResult> FunnelReport([FromQuery] long? termId)
    {
        var (term, done) = await ReportBase(termId);
        if (term is null) return Ok(new { term = (object?)null, rows = Array.Empty<object>() });
        var courses = await db.AvaCourses.AsNoTracking().Where(c => c.Active).OrderBy(c => c.Area).ThenBy(c => c.Name).ToListAsync();
        var controls = await db.AvaCourseControls.AsNoTracking().Where(c => c.TermId == term.Id).ToListAsync();
        var counts = (await db.AvaOfferings.AsNoTracking().Where(o => o.TermId == term.Id && o.CourseId != null).GroupBy(o => new { o.CourseId, o.Phase }).Select(g => new { g.Key.CourseId, g.Key.Phase, n = g.Count() }).ToListAsync())
            .ToDictionary(x => (x.CourseId!.Value, x.Phase), x => x.n);
        var rows = from c in courses from ph in new[] { 1, 2 }
                   let ctl = controls.FirstOrDefault(x => x.CourseId == c.Id && x.Phase == ph)
                   let n = counts.GetValueOrDefault((c.Id, ph))
                   where ctl is not null || n > 0
                   select new
                   {
                       c.Id, courseName = c.Name, c.Code, c.Area, phase = ph, offerings = n, responsible = ctl?.Responsible,
                       contentsStatus = ctl?.ContentsStatus, contentsAt = ctl?.ContentsReceivedAt, offersStatus = ctl?.OffersStatus, offersAt = ctl?.OffersReceivedAt,
                       schedulesStatus = ctl?.SchedulesStatus, schedulesAt = ctl?.SchedulesReceivedAt, hasControl = ctl is not null,
                       complete = ctl is not null && new[] { ctl.ContentsStatus, ctl.OffersStatus, ctl.SchedulesStatus }.All(v => v != null && done["delivery"].Contains(v)),
                   };
        return Ok(new { term = new { term.Id, term.Name }, rows = rows.ToList() });
    }

    /// <summary>Inconsistências de cadastro/andamento que merecem revisão.</summary>
    [HttpGet("reports/issues")]
    public async Task<IActionResult> IssuesReport([FromQuery] long? termId)
    {
        var (term, done) = await ReportBase(termId);
        if (term is null) return Ok(new { term = (object?)null, rows = Array.Empty<object>() });
        var courses = await db.AvaCourses.AsNoTracking().ToDictionaryAsync(c => c.Id, c => c.Name);
        var list = await db.AvaOfferings.AsNoTracking().Where(o => o.TermId == term.Id).OrderBy(o => o.Phase).ThenBy(o => o.SortOrder).ToListAsync();
        var rows = new List<object>();
        void Add(AvaOffering o, string code, string text) => rows.Add(new { o.Id, o.Phase, courseName = o.CourseId is { } c ? courses.GetValueOrDefault(c) : null, o.DisciplineName, o.MoodleId, o.Status, code, issue = text });
        foreach (var o in list)
        {
            var ready = o.Status != null && done["status"].Contains(o.Status);
            if (string.IsNullOrWhiteSpace(o.MoodleId)) Add(o, "sem-moodle", "Sem ID Moodle (shortname)");
            if (o.CourseId is null) Add(o, "sem-curso", "Sem curso vinculado");
            if (o.Status is null) Add(o, "sem-status", "Sem status");
            if (ready && (o.LinkSent is null || !done["linksent"].Contains(o.LinkSent)) && o.Source != "Não usa conteúdo") Add(o, "pronta-sem-link", "Marcada como pronta, mas o link não foi enviado");
            if (ready && o.ContentStatus is not null && !done["content"].Contains(o.ContentStatus)) Add(o, "pronta-sem-conteudo", $"Marcada como pronta, mas o conteúdo está \"{o.ContentStatus}\"");
            if (o.ClassType == "D/ Filha" && string.IsNullOrWhiteSpace(o.IntegratingCourse)) Add(o, "filha-sem-curso", "Turma filha sem curso integrante");
        }
        return Ok(new { term = new { term.Id, term.Name }, rows });
    }

    // ---------- Importação da planilha (admin) ----------

    public record ImpCourse(string? Code, string Name, string? Area);
    public record ImpOffering(int Phase, string? GroupLabel, string? CourseCode, string DisciplineName, string? MoodleId, string? ClassType, string? ClassLetter, string? IntegratingCourse, string? Source, string? Status, string? ContentStatus,
        string? ScheduleReceived, string? SchedulePdf, string? RestrictDate, string? FeedbackDate, string? Visibility, string? LinkGenerated, string? LinkInAva, string? LinkSent, string? ZoomUrl, string? BackupUrl, string? Notes);
    public record ImpSlot(int Slot, string? WeekLabel, DateTime? InteractionDate, string? Status);
    public record ImpRecorded(int Phase, string DisciplineName, string? CourseName, string? MoodleId, List<ImpSlot>? Slots);
    public record ImpControl(int Phase, string CourseName, string? Responsible, DateTime? ContentsReceivedAt, string? ContentsStatus, DateTime? OffersReceivedAt, string? OffersStatus, DateTime? SchedulesReceivedAt, string? SchedulesStatus, string? Notes);
    public record ImpTermDate(string Modality, string? Audience, DateTime? StartDate);
    public record ImpFormat(string CourseName, string? PresencialPremium, string? PresencialNoturno, string? Semipresencial, string? EadAoVivo, string? EadDigital);
    public record ImpPayload(string Term, List<ImpCourse>? Courses, List<ImpOffering>? Offerings, List<ImpRecorded>? Recorded, List<ImpControl>? Controls, List<ImpTermDate>? TermDates, List<ImpFormat>? Formats);

    [HttpPost("import"), Authorize(Roles = "admin")]
    public async Task<IActionResult> Import([FromBody] ImpPayload p, [FromQuery] bool replace = false)
    {
        if (string.IsNullOrWhiteSpace(p.Term)) return UnprocessableEntity(new { errors = new Dictionary<string, string> { ["term"] = "Informe o período." } });
        var term = await db.AvaTerms.FirstOrDefaultAsync(t => t.Name == p.Term.Trim());
        if (term is not null && !replace && await db.AvaOfferings.AnyAsync(o => o.TermId == term.Id))
            return Conflict(new { message = $"O período {term.Name} já tem dados. Use replace=true para substituir." });

        await using var tx = await db.Database.BeginTransactionAsync();
        if (term is null) { db.AvaTerms.Add(term = new AvaTerm { Name = p.Term.Trim(), CreatedAt = DateTime.UtcNow, UpdatedAt = DateTime.UtcNow }); await db.SaveChangesAsync(); }
        else
        {
            await db.AvaRecordedSlots.Where(s => db.AvaRecordeds.Any(r => r.Id == s.RecordedId && r.TermId == term.Id)).ExecuteDeleteAsync();
            await db.AvaRecordeds.Where(x => x.TermId == term.Id).ExecuteDeleteAsync();
            await db.AvaOfferings.Where(x => x.TermId == term.Id).ExecuteDeleteAsync();
            await db.AvaCourseControls.Where(x => x.TermId == term.Id).ExecuteDeleteAsync();
            await db.AvaTermDates.Where(x => x.TermId == term.Id).ExecuteDeleteAsync();
            await db.AvaOfferFormats.Where(x => x.TermId == term.Id).ExecuteDeleteAsync();
        }

        // cursos: upsert por nome
        var courses = await db.AvaCourses.ToListAsync();
        foreach (var c in p.Courses ?? [])
        {
            var row = courses.FirstOrDefault(x => string.Equals(x.Name, c.Name.Trim(), StringComparison.OrdinalIgnoreCase));
            if (row is null) { db.AvaCourses.Add(row = new AvaCourse { Name = c.Name.Trim(), CreatedAt = DateTime.UtcNow }); courses.Add(row); }
            row.Code = N(c.Code)?.ToUpperInvariant() ?? row.Code; row.Area = N(c.Area) ?? row.Area; row.UpdatedAt = DateTime.UtcNow;
        }
        await db.SaveChangesAsync();
        long? CourseByCode(string? code) => code is null ? null : courses.FirstOrDefault(c => string.Equals(c.Code, code.Trim(), StringComparison.OrdinalIgnoreCase))?.Id;
        long? CourseByName(string? name) => name is null ? null : courses.FirstOrDefault(c => string.Equals(c.Name, name.Trim(), StringComparison.OrdinalIgnoreCase))?.Id;

        // listas de opções: valores novos da planilha entram como opção nova (cinza), o resto é normalizado
        var opts = await db.AvaOptions.ToListAsync();
        var novas = 0;
        string? Opt(string kind, string? v)
        {
            v = N(v); if (v is null) return null;
            var o = opts.FirstOrDefault(x => x.Kind == kind && string.Equals(x.Name, v, StringComparison.OrdinalIgnoreCase));
            if (o is null) { db.AvaOptions.Add(o = new AvaOption { Kind = kind, Name = v, SortOrder = opts.Count }); opts.Add(o); novas++; }
            return o.Name;
        }

        var order = new Dictionary<int, int>();
        foreach (var o in p.Offerings ?? [])
        {
            order[o.Phase] = order.GetValueOrDefault(o.Phase) + 1;
            db.AvaOfferings.Add(new AvaOffering
            {
                TermId = term.Id, Phase = o.Phase, GroupLabel = N(o.GroupLabel), CourseId = CourseByCode(o.CourseCode), DisciplineName = o.DisciplineName.Trim(), MoodleId = N(o.MoodleId),
                ClassType = Opt("classtype", o.ClassType), ClassLetter = N(o.ClassLetter), IntegratingCourse = N(o.IntegratingCourse), Source = Opt("source", o.Source), Status = Opt("status", o.Status),
                ContentStatus = Opt("content", o.ContentStatus), ScheduleReceived = Opt("check", o.ScheduleReceived), SchedulePdf = Opt("check", o.SchedulePdf), RestrictDate = Opt("check", o.RestrictDate),
                FeedbackDate = Opt("check", o.FeedbackDate), Visibility = Opt("visibility", o.Visibility), LinkGenerated = Opt("check", o.LinkGenerated), LinkInAva = Opt("check", o.LinkInAva),
                LinkSent = Opt("linksent", o.LinkSent), ZoomUrl = N(o.ZoomUrl), BackupUrl = N(o.BackupUrl), Notes = N(o.Notes), SortOrder = order[o.Phase], CreatedAt = DateTime.UtcNow, UpdatedAt = DateTime.UtcNow,
            });
        }
        await db.SaveChangesAsync();

        order.Clear();
        foreach (var r in p.Recorded ?? [])
        {
            order[r.Phase] = order.GetValueOrDefault(r.Phase) + 1;
            var rec = new AvaRecorded { TermId = term.Id, Phase = r.Phase, DisciplineName = r.DisciplineName.Trim(), CourseName = N(r.CourseName), MoodleId = N(r.MoodleId), SortOrder = order[r.Phase], CreatedAt = DateTime.UtcNow, UpdatedAt = DateTime.UtcNow };
            db.AvaRecordeds.Add(rec);
            await db.SaveChangesAsync();
            foreach (var s in (r.Slots ?? []).Where(s => s.Slot is >= 1 and <= 6 && (N(s.WeekLabel) ?? N(s.Status)) is not null || s.InteractionDate is not null).GroupBy(s => s.Slot).Select(g => g.Last()))
                db.AvaRecordedSlots.Add(new AvaRecordedSlot { RecordedId = rec.Id, Slot = s.Slot, WeekLabel = N(s.WeekLabel), InteractionDate = s.InteractionDate, Status = Opt("recorded", s.Status) });
        }

        foreach (var c in p.Controls ?? [])
        {
            if (CourseByName(c.CourseName) is not { } cid) continue;
            db.AvaCourseControls.Add(new AvaCourseControl
            {
                TermId = term.Id, Phase = c.Phase, CourseId = cid, Responsible = N(c.Responsible), ContentsReceivedAt = c.ContentsReceivedAt, ContentsStatus = Opt("delivery", c.ContentsStatus), OffersReceivedAt = c.OffersReceivedAt,
                OffersStatus = Opt("delivery", c.OffersStatus), SchedulesReceivedAt = c.SchedulesReceivedAt, SchedulesStatus = Opt("delivery", c.SchedulesStatus), Notes = N(c.Notes),
            });
        }
        foreach (var d in p.TermDates ?? []) db.AvaTermDates.Add(new AvaTermDate { TermId = term.Id, Modality = d.Modality.Trim(), Audience = N(d.Audience), StartDate = d.StartDate });
        foreach (var f in p.Formats ?? [])
            db.AvaOfferFormats.Add(new AvaOfferFormat { TermId = term.Id, CourseName = f.CourseName.Trim(), PresencialPremium = N(f.PresencialPremium), PresencialNoturno = N(f.PresencialNoturno), Semipresencial = N(f.Semipresencial), EadAoVivo = N(f.EadAoVivo), EadDigital = N(f.EadDigital) });

        await db.SaveChangesAsync();
        await tx.CommitAsync();
        await audit.LogAsync("ava.import", $"Importação da planilha de Montagem AVA ({term.Name})");
        return Ok(new
        {
            term = term.Name, offerings = p.Offerings?.Count ?? 0, recorded = p.Recorded?.Count ?? 0, controls = await db.AvaCourseControls.CountAsync(c => c.TermId == term.Id),
            termDates = p.TermDates?.Count ?? 0, formats = p.Formats?.Count ?? 0, newOptions = novas,
        });
    }
}
