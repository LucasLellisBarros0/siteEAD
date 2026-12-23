using System.Text.Json;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

// ---------- Cadastros simples (CRUD genérico) ----------

[Route("api/admin/materials/statuses")]
public class MatStatusesController(AppDbContext db, AuditService a, FileStore f) : ResourceController<MatStatus>(db, a, f)
{
    protected override string Key => "mat-statuses";
    protected override string Title => "Materiais · Status";
    protected override IQueryable<MatStatus> Ordered(IQueryable<MatStatus> q) => q.OrderBy(s => s.SortOrder).ThenBy(s => s.Id);
    protected override IEnumerable<string?> FilePaths(MatStatus e) => [];
    private string? _oldName;

    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome", 30);
        var color = b.Str("color");
        if (string.IsNullOrWhiteSpace(color) || !System.Text.RegularExpressions.Regex.IsMatch(color, "^#[0-9a-fA-F]{6}$")) errors["color"] = "Informe uma cor no formato #RRGGBB.";
        var name = b.Str("name")?.Trim(); var selfId = (long)b.Int("id", 0);
        if (errors.Count == 0 && Db.MatStatuses.Any(s => s.Name == name && s.Id != selfId)) errors["name"] = "Já existe um status com esse nome.";
        return errors;
    }
    protected override void Apply(MatStatus e, Body b)
    {
        _oldName = e.Id == 0 ? null : e.Name;
        e.Name = b.Str("name")!.Trim(); e.Color = b.Str("color")!.ToLowerInvariant();
        e.IsDone = b.Bool("isDone"); e.SortOrder = b.Int("sortOrder"); e.Active = b.Bool("active", true);
    }
    protected override void Touch(MatStatus e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }

    // Os registros guardam o NOME do status: renomear atualiza todos os que usavam o nome antigo.
    protected override async Task AfterSave(MatStatus e)
    {
        if (_oldName is null || _oldName == e.Name) return;
        var old = _oldName; var now = e.Name;
        await Db.MatContents.Where(x => x.Status == old).ExecuteUpdateAsync(x => x.SetProperty(y => y.Status, now));
        await Db.MatContentItems.Where(x => x.Status == old).ExecuteUpdateAsync(x => x.SetProperty(y => y.Status, now));
        await Db.MatDisciplines.Where(x => x.Status == old).ExecuteUpdateAsync(x => x.SetProperty(y => y.Status, now));
    }

    [HttpGet("usage")]
    public async Task<IActionResult> Usage()
    {
        var a = await Db.MatContents.GroupBy(x => x.Status).Select(g => new { n = g.Key, c = g.Count() }).ToListAsync();
        var b = await Db.MatContentItems.GroupBy(x => x.Status).Select(g => new { n = g.Key, c = g.Count() }).ToListAsync();
        var c = await Db.MatDisciplines.GroupBy(x => x.Status).Select(g => new { n = g.Key, c = g.Count() }).ToListAsync();
        return Ok(a.Concat(b).Concat(c).GroupBy(x => x.n).ToDictionary(g => g.Key, g => g.Sum(x => x.c)));
    }

    // Status em uso não pode ser apagado (deixaria registros com um nome que não existe mais): desative-o.
    public override async Task<IActionResult> Delete(long id)
    {
        var s = await Db.MatStatuses.FindAsync(id);
        if (s is null) return NotFound();
        var used = await Db.MatContents.CountAsync(x => x.Status == s.Name) + await Db.MatContentItems.CountAsync(x => x.Status == s.Name) + await Db.MatDisciplines.CountAsync(x => x.Status == s.Name);
        if (used > 0) return UnprocessableEntity(new { errors = new Dictionary<string, string>(), message = $"O status \"{s.Name}\" está em uso em {used} registro(s). Desative-o em vez de excluir." });
        return await base.Delete(id);
    }
}

[Route("api/admin/materials/courses")]
public class MatCoursesController(AppDbContext db, AuditService a, FileStore f) : ResourceController<MatCourse>(db, a, f)
{
    protected override string Key => "mat-courses";
    protected override string Title => "Materiais · Cursos";
    protected override IQueryable<MatCourse> Ordered(IQueryable<MatCourse> q) => q.OrderBy(c => c.Name);
    protected override IEnumerable<string?> FilePaths(MatCourse e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome", 150);
        var name = b.Str("name")?.Trim();
        var selfId = (long)b.Int("id", 0);
        if (errors.Count == 0 && Db.MatCourses.Any(c => c.Name == name && c.Id != selfId)) errors["name"] = "Já existe um curso com esse nome.";
        return errors;
    }
    protected override void Apply(MatCourse e, Body b) { e.Name = b.Str("name")!.Trim(); e.Active = b.Bool("active", true); }
    protected override void Touch(MatCourse e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }
}

[Route("api/admin/materials/people")]
public class MatPeopleController(AppDbContext db, AuditService a, FileStore f) : ResourceController<MatPerson>(db, a, f)
{
    private static readonly string[] Roles = ["autor", "designer", "redator"];
    protected override string Key => "mat-people";
    protected override string Title => "Materiais · Autores e equipe";
    protected override IQueryable<MatPerson> Ordered(IQueryable<MatPerson> q) => q.OrderBy(p => p.Name);
    protected override IEnumerable<string?> FilePaths(MatPerson e) => [];
    // CPF é dado pessoal (LGPD): só administrador lê e grava.
    protected override object View(MatPerson e) => new
    {
        e.Id, e.Name, e.Role, e.Email, e.Active,
        cpf = User.IsInRole("admin") ? e.Cpf : null,
        hasCpf = !string.IsNullOrEmpty(e.Cpf),
    };
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome", 190);
        Email(errors, b, "email", "e-mail");
        if (!Roles.Contains(b.Str("role") ?? "autor")) errors["role"] = "Função inválida.";
        if (b.Str("cpf") is { Length: > 0 } cpf && !(User.IsInRole("admin") && cpf.Length <= 20)) errors["cpf"] = "Apenas administradores informam o CPF (até 20 caracteres).";
        return errors;
    }
    protected override void Apply(MatPerson e, Body b)
    {
        e.Name = b.Str("name")!.Trim();
        e.Role = b.Str("role") ?? "autor";
        e.Email = string.IsNullOrWhiteSpace(b.Str("email")) ? null : b.Str("email")!.Trim();
        if (User.IsInRole("admin") && b.Has("cpf")) e.Cpf = string.IsNullOrWhiteSpace(b.Str("cpf")) ? null : b.Str("cpf")!.Trim();
        e.Active = b.Bool("active", true);
    }
    protected override void Touch(MatPerson e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }
}

[Route("api/admin/materials/disciplines")]
public class MatDisciplinesController(AppDbContext db, AuditService a, FileStore f) : ResourceController<MatDiscipline>(db, a, f)
{
    protected override string Key => "mat-disciplines";
    protected override string Title => "Materiais · Disciplinas";
    protected override IQueryable<MatDiscipline> Ordered(IQueryable<MatDiscipline> q) => q.OrderBy(d => d.CourseId).ThenBy(d => d.Name);
    protected override IEnumerable<string?> FilePaths(MatDiscipline e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome", 200);
        var courseRef = (long)b.Int("courseId", 0);
        if (!Db.MatCourses.Any(c => c.Id == courseRef)) errors["courseId"] = "Selecione o curso.";
        var names = Db.MatStatuses.AsNoTracking().Select(x => x.Name).ToList();
        if (b.Str("status") is { Length: > 0 } st && MaterialsCatalog.NormalizeStatus(st, names) is null) errors["status"] = "Status inválido.";
        Max(errors, b, "deadlineText", "prazo", 60);
        if (errors.Count == 0)
        {
            var name = b.Str("name")!.Trim(); var course = courseRef; var id = (long)b.Int("id", 0);
            if (Db.MatDisciplines.Any(d => d.CourseId == course && d.Name == name && d.Id != id)) errors["name"] = "Esse curso já tem uma disciplina com esse nome.";
        }
        return errors;
    }
    protected override void Apply(MatDiscipline e, Body b)
    {
        e.CourseId = b.Int("courseId");
        e.Name = b.Str("name")!.Trim();
        e.WorkloadHours = b.Has("workloadHours") && b.Str("workloadHours") is { Length: > 0 } ? b.Int("workloadHours") : null;
        e.Phase = Blank(b.Str("phase"));
        e.DeadlineText = Blank(b.Str("deadlineText"));
        e.Status = MaterialsCatalog.NormalizeStatus(b.Str("status"), Db.MatStatuses.AsNoTracking().Select(x => x.Name).ToList()) ?? "Pendente";
        e.AuthorId = b.Int("authorId") is var au and > 0 ? au : null;
        e.DesignerId = b.Int("designerId") is var de and > 0 ? de : null;
        e.PlannedContents = b.Has("plannedContents") && b.Str("plannedContents") is { Length: > 0 } ? b.Int("plannedContents") : null;
        e.FolderPath = Blank(b.Str("folderPath"));
        e.Notes = Blank(b.Str("notes"));
    }
    protected override void Touch(MatDiscipline e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }
    internal static string? Blank(string? s) => string.IsNullOrWhiteSpace(s) ? null : s.Trim();

    // Disciplina com conteúdos não é apagada por engano: o cascade levaria as aulas junto.
    [HttpGet("summary")]
    public async Task<IActionResult> Summary()
    {
        var counts = await Db.MatContents.GroupBy(c => c.DisciplineId).Select(g => new { id = g.Key, n = g.Count() }).ToDictionaryAsync(x => x.id, x => x.n);
        var courses = await Db.MatCourses.AsNoTracking().ToDictionaryAsync(c => c.Id, c => c.Name);
        var people = await Db.MatPeople.AsNoTracking().ToDictionaryAsync(p => p.Id, p => p.Name);
        var rows = await Db.MatDisciplines.AsNoTracking().OrderBy(d => d.CourseId).ThenBy(d => d.Name).ToListAsync();
        return Ok(rows.Select(d => new
        {
            d.Id, d.CourseId, courseName = courses.GetValueOrDefault(d.CourseId), d.Name, d.WorkloadHours, d.Phase, d.DeadlineText, d.Status,
            d.AuthorId, authorName = d.AuthorId is { } a ? people.GetValueOrDefault(a) : null,
            d.DesignerId, designerName = d.DesignerId is { } g ? people.GetValueOrDefault(g) : null,
            d.PlannedContents, d.FolderPath, d.Notes, contents = counts.GetValueOrDefault(d.Id),
        }));
    }
}

// ---------- Conteúdos (aulas) com a matriz de peças ----------

[ApiController, Authorize]
[Route("api/admin/materials")]
public class MaterialsController(AppDbContext db, AuditService audit) : ControllerBase
{
    private object ContentView(MatContent c, IEnumerable<MatContentItem> items, MatDiscipline d, string course, string? author, string? designer) => new
    {
        c.Id, c.DisciplineId, disciplineName = d.Name, d.CourseId, courseName = course, authorName = author, designerName = designer,
        c.AuthorId, c.Title, c.Phase, c.DeadlineText, deadlineDate = c.DeadlineDate, c.Status, c.Notes, c.FolderPath, c.SortOrder,
        items = items.Select(i => new { type = i.ItemType, status = i.Status }),   // lista (o JSON camelCase mexeria nas chaves de um dicionário)
    };

    private async Task<List<string>> StatusNames() => await db.MatStatuses.AsNoTracking().Select(x => x.Name).ToListAsync();

    [HttpGet("meta")]
    public async Task<IActionResult> Meta() => Ok(new { statuses = await db.MatStatuses.AsNoTracking().Where(x => x.Active).OrderBy(x => x.SortOrder).ThenBy(x => x.Id).Select(x => new { x.Name, x.Color, x.IsDone }).ToListAsync(), itemTypes = MaterialsCatalog.ItemTypes, phases = MaterialsCatalog.Phases, roles = new[] { "autor", "designer", "redator" } });

    [HttpGet("contents")]
    public async Task<IActionResult> List([FromQuery] long? courseId, [FromQuery] long? disciplineId, [FromQuery] string? phase, [FromQuery] string? status, [FromQuery] string? q,
        [FromQuery] int page = 1, [FromQuery] int pageSize = 50)
    {
        pageSize = Math.Clamp(pageSize, 1, 200); page = Math.Max(page, 1);
        var query = from c in db.MatContents.AsNoTracking()
                    join d in db.MatDisciplines on c.DisciplineId equals d.Id
                    select new { c, d };
        if (courseId is > 0) query = query.Where(x => x.d.CourseId == courseId);
        if (disciplineId is > 0) query = query.Where(x => x.c.DisciplineId == disciplineId);
        if (!string.IsNullOrEmpty(phase)) query = query.Where(x => x.c.Phase == phase);
        if (!string.IsNullOrEmpty(status)) query = query.Where(x => x.c.Status == status);
        if (!string.IsNullOrWhiteSpace(q)) { var t = q.Trim(); query = query.Where(x => x.c.Title.Contains(t) || x.d.Name.Contains(t) || (x.c.Notes != null && x.c.Notes.Contains(t))); }

        var total = await query.CountAsync();
        var rows = await query.OrderBy(x => x.d.CourseId).ThenBy(x => x.d.Name).ThenBy(x => x.c.SortOrder).ThenBy(x => x.c.Id).Skip((page - 1) * pageSize).Take(pageSize).ToListAsync();
        var ids = rows.Select(r => r.c.Id).ToList();
        var items = (await db.MatContentItems.AsNoTracking().Where(i => ids.Contains(i.ContentId)).ToListAsync()).ToLookup(i => i.ContentId);
        var courses = await db.MatCourses.AsNoTracking().ToDictionaryAsync(c => c.Id, c => c.Name);
        var people = await db.MatPeople.AsNoTracking().ToDictionaryAsync(p => p.Id, p => p.Name);
        return Ok(new
        {
            total, page, pageSize,
            data = rows.Select(r => ContentView(r.c, items[r.c.Id], r.d, courses.GetValueOrDefault(r.d.CourseId) ?? "",
                (r.c.AuthorId ?? r.d.AuthorId) is { } a ? people.GetValueOrDefault(a) : null, r.d.DesignerId is { } g ? people.GetValueOrDefault(g) : null)),
        });
    }

    [HttpPost("contents")]
    public Task<IActionResult> Create([FromBody] JsonElement json) => Save(null, json);

    [HttpPut("contents/{id:long}")]
    public Task<IActionResult> Update(long id, [FromBody] JsonElement json) => Save(id, json);

    private async Task<IActionResult> Save(long? id, JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        var names = await StatusNames();
        var title = b.Str("title")?.Trim();
        if (string.IsNullOrEmpty(title)) errors["title"] = "O campo título é obrigatório.";
        else if (title.Length > 300) errors["title"] = "O título deve ter no máximo 300 caracteres.";
        var disc = await db.MatDisciplines.FindAsync((long)b.Int("disciplineId"));
        if (disc is null) errors["disciplineId"] = "Selecione a disciplina.";
        if (b.Str("status") is { Length: > 0 } st && MaterialsCatalog.NormalizeStatus(st, names) is null) errors["status"] = "Status inválido.";
        if (b.Str("phase") is { Length: > 0 } ph && !MaterialsCatalog.Phases.Contains(ph)) errors["phase"] = "Fase inválida.";
        if (b.Str("deadlineText")?.Length > 60) errors["deadlineText"] = "O prazo deve ter no máximo 60 caracteres.";
        Dictionary<string, string> items = [];
        if (b.Raw("items") is { ValueKind: JsonValueKind.Object } obj)
            foreach (var p in obj.EnumerateObject())
            {
                var s = p.Value.ValueKind == JsonValueKind.String ? MaterialsCatalog.NormalizeStatus(p.Value.GetString(), names) : null;
                if (!MaterialsCatalog.ItemTypes.Contains(p.Name) || s is null) errors[$"items.{p.Name}"] = "Peça ou status inválido.";
                else items[p.Name] = s;
            }
        if (errors.Count == 0 && await db.MatContents.AnyAsync(c => c.DisciplineId == disc!.Id && c.Title == title && c.Id != (id ?? 0))) errors["title"] = "Essa disciplina já tem um conteúdo com esse título.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        MatContent? e = null;
        if (id is not null && (e = await db.MatContents.FindAsync(id.Value)) is null) return NotFound();
        var creating = e is null;
        e ??= new MatContent { CreatedAt = DateTime.UtcNow };
        e.DisciplineId = disc!.Id; e.Title = title!;
        e.Phase = MatDisciplinesController.Blank(b.Str("phase"));
        e.DeadlineText = MatDisciplinesController.Blank(b.Str("deadlineText"));
        e.DeadlineDate = b.Date("deadlineDate") is { } dd ? dd.ToDateTime(TimeOnly.MinValue) : null;
        e.Status = MaterialsCatalog.NormalizeStatus(b.Str("status"), names) ?? "Pendente";
        e.AuthorId = b.Int("authorId") is var cau and > 0 ? cau : null;
        e.Notes = MatDisciplinesController.Blank(b.Str("notes"));
        e.FolderPath = MatDisciplinesController.Blank(b.Str("folderPath"));
        e.SortOrder = b.Int("sortOrder");
        e.UpdatedAt = DateTime.UtcNow;
        if (creating) db.MatContents.Add(e);
        await db.SaveChangesAsync();

        if (b.Has("items"))
        {
            var existing = await db.MatContentItems.Where(i => i.ContentId == e.Id).ToListAsync();
            foreach (var (type, status) in items)
            {
                if (existing.FirstOrDefault(i => i.ItemType == type) is { } row) row.Status = status;
                else db.MatContentItems.Add(new MatContentItem { ContentId = e.Id, ItemType = type, Status = status });
            }
            db.MatContentItems.RemoveRange(existing.Where(i => !items.ContainsKey(i.ItemType)));
            await db.SaveChangesAsync();
        }
        await audit.LogAsync($"mat-contents.{(creating ? "created" : "updated")}", $"Conteúdo #{e.Id} salvo em Materiais");
        return await One(e.Id, creating);
    }

    private async Task<IActionResult> One(long id, bool created = false)
    {
        var c = await db.MatContents.AsNoTracking().FirstAsync(x => x.Id == id);
        var d = await db.MatDisciplines.AsNoTracking().FirstAsync(x => x.Id == c.DisciplineId);
        var items = await db.MatContentItems.AsNoTracking().Where(i => i.ContentId == id).ToListAsync();
        var course = (await db.MatCourses.FindAsync(d.CourseId))?.Name ?? "";
        var author = (c.AuthorId ?? d.AuthorId) is { } a ? (await db.MatPeople.FindAsync(a))?.Name : null;
        var designer = d.DesignerId is { } g ? (await db.MatPeople.FindAsync(g))?.Name : null;
        var view = ContentView(c, items, d, course, author, designer);
        return created ? Created($"/api/admin/materials/contents/{id}", view) : Ok(view);
    }

    [HttpGet("contents/{id:long}")]
    public async Task<IActionResult> Get(long id) => await db.MatContents.AnyAsync(c => c.Id == id) ? await One(id) : NotFound();

    /// <summary>Troca rápida da situação de uma peça (ou do status geral, com type = "_status") direto na matriz.</summary>
    [HttpPatch("contents/{id:long}/item")]
    public async Task<IActionResult> SetItem(long id, [FromBody] JsonElement json)
    {
        var b = new Body(json);
        var type = b.Str("type"); var status = MaterialsCatalog.NormalizeStatus(b.Str("status"), await StatusNames());
        var c = await db.MatContents.FindAsync(id);
        if (c is null) return NotFound();
        if (status is null || (type != "_status" && !MaterialsCatalog.ItemTypes.Contains(type ?? "")))
            return UnprocessableEntity(new { errors = new Dictionary<string, string> { ["status"] = "Peça ou status inválido." } });
        if (type == "_status") c.Status = status;
        else
        {
            var row = await db.MatContentItems.FirstOrDefaultAsync(i => i.ContentId == id && i.ItemType == type);
            if (row is null) db.MatContentItems.Add(new MatContentItem { ContentId = id, ItemType = type!, Status = status }); else row.Status = status;
        }
        c.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
        await audit.LogAsync("mat-contents.item", $"Conteúdo #{id}: {type} → {status}");
        return await One(id);
    }

    [HttpDelete("contents/{id:long}")]
    public async Task<IActionResult> Delete(long id)
    {
        var c = await db.MatContents.FindAsync(id);
        if (c is null) return NotFound();
        db.MatContents.Remove(c);
        await db.SaveChangesAsync();
        await audit.LogAsync("mat-contents.deleted", $"Conteúdo #{id} removido de Materiais", "warning");
        return NoContent();
    }

    // ---------- Painel de produção ----------

    [HttpGet("dashboard")]
    public async Task<IActionResult> Dashboard()
    {
        var courses = await db.MatCourses.AsNoTracking().OrderBy(c => c.Name).ToListAsync();
        var rows = await (from c in db.MatContents.AsNoTracking() join d in db.MatDisciplines on c.DisciplineId equals d.Id select new { d.CourseId, c.Status, c.Phase }).ToListAsync();
        var discs = await db.MatDisciplines.AsNoTracking().GroupBy(d => d.CourseId).Select(g => new { g.Key, n = g.Count() }).ToDictionaryAsync(x => x.Key, x => x.n);
        var doneNames = (await db.MatStatuses.AsNoTracking().Where(x => x.IsDone).Select(x => x.Name).ToListAsync()).ToHashSet();
        var byStatus = rows.GroupBy(r => r.Status).ToDictionary(g => g.Key, g => g.Count());
        return Ok(new
        {
            totals = new { courses = courses.Count, disciplines = discs.Values.Sum(), contents = rows.Count, done = rows.Count(r => doneNames.Contains(r.Status)), byStatus },
            courses = courses.Select(c =>
            {
                var r = rows.Where(x => x.CourseId == c.Id).ToList();
                return new
                {
                    c.Id, c.Name, disciplines = discs.GetValueOrDefault(c.Id), contents = r.Count, done = r.Count(x => doneNames.Contains(x.Status)),
                    byStatus = r.GroupBy(x => x.Status).ToDictionary(g => g.Key, g => g.Count()),
                };
            }),
        });
    }

    // ---------- Relatório de carga horária e produção por pessoa ----------

    [HttpGet("reports/workload")]
    public async Task<IActionResult> WorkloadReport()
    {
        var courses = await db.MatCourses.AsNoTracking().ToDictionaryAsync(c => c.Id, c => c.Name);
        var people = await db.MatPeople.AsNoTracking().ToDictionaryAsync(p => p.Id, p => p.Name);
        var discs = await db.MatDisciplines.AsNoTracking().ToListAsync();
        var done = (await db.MatStatuses.AsNoTracking().Where(x => x.IsDone).Select(x => x.Name).ToListAsync()).ToHashSet();
        var contents = await db.MatContents.AsNoTracking().Select(c => new { c.DisciplineId, c.Status, c.AuthorId }).ToListAsync();
        var byDisc = contents.ToLookup(c => c.DisciplineId);

        var rows = discs.Select(d =>
        {
            var cs = byDisc[d.Id].ToList();
            var n = cs.Count; var k = cs.Count(c => done.Contains(c.Status));
            var hours = d.WorkloadHours ?? 0;
            var state = n == 0 ? "sem-conteudos" : k == n ? "entregue" : k == 0 ? "nao-iniciada" : "em-producao";
            return new
            {
                d.Id, d.CourseId, courseName = courses.GetValueOrDefault(d.CourseId), d.Name, d.Phase, d.WorkloadHours, d.AuthorId, authorName = d.AuthorId is { } a ? people.GetValueOrDefault(a) : null,
                d.DesignerId, designerName = d.DesignerId is { } g ? people.GetValueOrDefault(g) : null, contents = n, done = k, pct = n == 0 ? 0 : (int)Math.Round(k * 100.0 / n),
                delivered = state == "entregue" ? hours : 0, proportional = n == 0 ? 0 : Math.Round(hours * (double)k / n, 1), state,
            };
        }).OrderBy(r => r.courseName).ThenBy(r => r.Name).ToList();

        // produção por pessoa: horas pela disciplina (autor/designer), conteúdos pelo autor efetivo (o da aula, senão o da disciplina)
        var peopleRows = new Dictionary<long, (int discs, int contents, int done, int hours, int delivered, double prop)>();
        void Add(long? id, int dN, int cN, int cK, int h, int del, double pr)
        {
            if (id is not { } i) return;
            var c = peopleRows.GetValueOrDefault(i);
            peopleRows[i] = (c.discs + dN, c.contents + cN, c.done + cK, c.hours + h, c.delivered + del, c.prop + pr);
        }
        foreach (var d in discs)
        {
            var r = rows.First(x => x.Id == d.Id);
            Add(d.AuthorId, 1, 0, 0, d.WorkloadHours ?? 0, r.delivered, r.proportional);
            Add(d.DesignerId, 1, 0, 0, d.WorkloadHours ?? 0, r.delivered, r.proportional);
            foreach (var c in byDisc[d.Id]) Add(c.AuthorId ?? d.AuthorId, 0, 1, done.Contains(c.Status) ? 1 : 0, 0, 0, 0);
        }
        var roles = await db.MatPeople.AsNoTracking().ToDictionaryAsync(p => p.Id, p => p.Role);
        var peopleOut = peopleRows.Select(kv => new
        {
            id = kv.Key, name = people.GetValueOrDefault(kv.Key), role = roles.GetValueOrDefault(kv.Key), disciplines = kv.Value.discs, contents = kv.Value.contents, done = kv.Value.done,
            hours = kv.Value.hours, delivered = kv.Value.delivered, proportional = Math.Round(kv.Value.prop, 1),
        }).OrderBy(p => p.name).ToList();

        return Ok(new
        {
            totals = new
            {
                hours = rows.Sum(r => r.WorkloadHours ?? 0), delivered = rows.Sum(r => r.delivered), proportional = Math.Round(rows.Sum(r => r.proportional), 1),
                disciplines = rows.Count, withoutWorkload = rows.Count(r => r.WorkloadHours is null or 0), withoutContents = rows.Count(r => r.state == "sem-conteudos"),
            },
            disciplines = rows,
            people = peopleOut,
        });
    }

    // ---------- Relatório de gargalo por peça ----------

    [HttpGet("reports/items")]
    public async Task<IActionResult> ItemsReport()
    {
        var statuses = await db.MatStatuses.AsNoTracking().ToListAsync();
        var done = statuses.Where(x => x.IsDone).Select(x => x.Name).ToHashSet();
        var rows = await db.MatContentItems.AsNoTracking().Select(i => new { i.ItemType, i.Status }).ToListAsync();
        var types = rows.GroupBy(r => r.ItemType).Select(g => new
        {
            type = g.Key, total = g.Count(), done = g.Count(r => done.Contains(r.Status)), pending = g.Count(r => !done.Contains(r.Status)),
            pct = (int)Math.Round(g.Count(r => done.Contains(r.Status)) * 100.0 / g.Count()),
            byStatus = g.GroupBy(r => r.Status).ToDictionary(x => x.Key, x => x.Count()),
        }).OrderByDescending(t => t.pending).ThenBy(t => t.type).ToList();
        return Ok(new { totals = new { items = rows.Count, done = rows.Count(r => done.Contains(r.Status)) }, types, statuses = statuses.OrderBy(x => x.SortOrder).Select(x => new { x.Name, x.Color, x.IsDone }) });
    }

    // ---------- Relatório de prazos (o prazo é texto livre: lê ano e semestre, ex. "2025/1", "2024/2-1 (Agosto)", "2027") ----------

    private static readonly System.Text.RegularExpressions.Regex PeriodRx = new(@"(?<y>20\d{2})\s*(?:/\s*0?(?<s>[12]))?", System.Text.RegularExpressions.RegexOptions.Compiled);

    internal static (string Key, DateTime End)? ParsePeriod(string? text)
    {
        if (string.IsNullOrWhiteSpace(text) || PeriodRx.Match(text) is not { Success: true } m) return null;
        var y = int.Parse(m.Groups["y"].Value);
        if (!m.Groups["s"].Success) return ($"{y}", new DateTime(y, 12, 31));
        var sem = int.Parse(m.Groups["s"].Value);
        return ($"{y}/{sem}", sem == 1 ? new DateTime(y, 6, 30) : new DateTime(y, 12, 31));
    }

    [HttpGet("reports/deadlines")]
    public async Task<IActionResult> DeadlinesReport()
    {
        var done = (await db.MatStatuses.AsNoTracking().Where(x => x.IsDone).Select(x => x.Name).ToListAsync()).ToHashSet();
        var courses = await db.MatCourses.AsNoTracking().ToDictionaryAsync(c => c.Id, c => c.Name);
        var rows = await (from c in db.MatContents.AsNoTracking() join d in db.MatDisciplines on c.DisciplineId equals d.Id
                          select new { c.Id, d.CourseId, discipline = d.Name, c.Title, c.DeadlineText, c.Status, c.Phase }).ToListAsync();
        var today = DateTime.UtcNow.Date;
        var open = rows.Where(r => !done.Contains(r.Status)).Select(r => new { r, p = ParsePeriod(r.DeadlineText) }).Select(x => new
        {
            x.r.Id, courseName = courses.GetValueOrDefault(x.r.CourseId), x.r.discipline, x.r.Title, x.r.Phase, x.r.DeadlineText, x.r.Status,
            period = x.p?.Key, periodEnd = x.p?.End, overdue = x.p is { } pp && pp.End < today, daysLate = x.p is { } p2 && p2.End < today ? (int)(today - p2.End).TotalDays : 0,
        }).OrderBy(x => x.periodEnd ?? DateTime.MaxValue).ThenBy(x => x.courseName).ThenBy(x => x.discipline).ToList();
        return Ok(new
        {
            today,
            totals = new { open = open.Count, overdue = open.Count(x => x.overdue), noDeadline = open.Count(x => x.period is null), total = rows.Count },
            byPeriod = open.GroupBy(x => x.period ?? "(sem prazo)").Select(g => new { period = g.Key, count = g.Count(), overdue = g.Any(x => x.overdue) }).OrderBy(g => g.period),
            rows = open,
        });
    }

    // ---------- Relatório de contratos de autores: contém CPF (LGPD), só admin e com registro de acesso ----------

    [HttpGet("reports/contracts"), Authorize(Roles = "admin")]
    public async Task<IActionResult> ContractsReport()
    {
        var authors = await db.MatPeople.AsNoTracking().Where(p => p.Role == "autor").OrderBy(p => p.Name).ToListAsync();
        var contracts = (await db.MatAuthorContracts.AsNoTracking().ToListAsync()).ToLookup(c => c.PersonId);
        var discs = (await db.MatDisciplines.AsNoTracking().Where(d => d.AuthorId != null).ToListAsync()).ToLookup(d => d.AuthorId!.Value);
        var rows = authors.Select(a => new
        {
            a.Id, a.Name, a.Email, a.Cpf, a.Active,
            disciplines = discs[a.Id].Count(),
            contracts = contracts[a.Id].OrderBy(c => c.Year).ThenBy(c => c.DisciplineName).Select(c => new { c.Id, c.CourseName, c.DisciplineName, c.Year }).ToList(),
            withoutContract = discs[a.Id].Any() && !contracts[a.Id].Any(),
        }).ToList();
        await audit.LogAsync("materials.contracts-report", $"Relatório de contratos de autores consultado ({rows.Count} autores, com CPF)", "warning");
        return Ok(new
        {
            totals = new { authors = rows.Count, withContract = rows.Count(r => r.contracts.Count > 0), withoutContract = rows.Count(r => r.withoutContract), withoutCpf = rows.Count(r => string.IsNullOrWhiteSpace(r.Cpf)), contracts = rows.Sum(r => r.contracts.Count) },
            rows,
        });
    }

    // ---------- Contratos de autoria (aba "Autores"): contém CPF indireto, só admin ----------

    [HttpGet("author-contracts"), Authorize(Roles = "admin")]
    public async Task<IActionResult> Contracts()
    {
        var people = await db.MatPeople.AsNoTracking().ToDictionaryAsync(p => p.Id);
        var rows = await db.MatAuthorContracts.AsNoTracking().OrderBy(c => c.Year).ThenBy(c => c.DisciplineName).ToListAsync();
        return Ok(rows.Select(c => new { c.Id, c.PersonId, authorName = people.GetValueOrDefault(c.PersonId)?.Name, cpf = people.GetValueOrDefault(c.PersonId)?.Cpf, c.CourseName, c.DisciplineName, c.Year }));
    }

    // ---------- Importação (carga inicial vinda da planilha; repetível: atualiza pelo nome) ----------

    [HttpPost("import"), Authorize(Roles = "admin")]
    public async Task<IActionResult> Import([FromBody] JsonElement json)
    {
        var now = DateTime.UtcNow;
        var names = await StatusNames();
        var stat = new Dictionary<string, int> { ["courses"] = 0, ["people"] = 0, ["disciplines"] = 0, ["contents"] = 0, ["items"] = 0, ["contracts"] = 0, ["updated"] = 0 };
        var people = await db.MatPeople.ToListAsync();
        MatPerson? Person(string? name, string role, string? cpf = null)
        {
            name = name?.Trim();
            if (string.IsNullOrEmpty(name)) return null;
            var p = people.FirstOrDefault(x => string.Equals(x.Name, name, StringComparison.OrdinalIgnoreCase));
            if (p is null) { p = new MatPerson { Name = name, Role = role, Cpf = cpf, CreatedAt = now, UpdatedAt = now }; people.Add(p); db.MatPeople.Add(p); stat["people"]++; }
            else if (cpf is not null && p.Cpf is null) p.Cpf = cpf;
            return p;
        }
        static string? S(JsonElement e, string n) => e.TryGetProperty(n, out var v) && v.ValueKind == JsonValueKind.String && !string.IsNullOrWhiteSpace(v.GetString()) ? v.GetString()!.Trim() : null;
        static int? I(JsonElement e, string n) => e.TryGetProperty(n, out var v) && v.ValueKind == JsonValueKind.Number && v.TryGetInt32(out var i) ? i : null;
        static DateTime? D(JsonElement e, string n) => S(e, n) is { Length: >= 10 } t && DateTime.TryParse(t[..10], out var d) ? d : null;

        await using var tx = await db.Database.BeginTransactionAsync();
        foreach (var cj in json.GetProperty("courses").EnumerateArray())
        {
            var cname = S(cj, "name")!;
            var course = await db.MatCourses.FirstOrDefaultAsync(c => c.Name == cname);
            if (course is null) { course = new MatCourse { Name = cname, CreatedAt = now, UpdatedAt = now }; db.MatCourses.Add(course); await db.SaveChangesAsync(); stat["courses"]++; }
            foreach (var dj in cj.GetProperty("disciplines").EnumerateArray())
            {
                var dname = S(dj, "name")!;
                var d = await db.MatDisciplines.FirstOrDefaultAsync(x => x.CourseId == course.Id && x.Name == dname);
                if (d is null) { d = new MatDiscipline { CourseId = course.Id, Name = dname, CreatedAt = now }; db.MatDisciplines.Add(d); stat["disciplines"]++; } else stat["updated"]++;
                d.WorkloadHours = I(dj, "workloadHours") ?? d.WorkloadHours;
                d.Phase = S(dj, "phase") ?? d.Phase;
                d.DeadlineText = S(dj, "deadlineText") ?? d.DeadlineText;
                d.DeadlineDate = D(dj, "deadlineDate") ?? d.DeadlineDate;
                d.Status = MaterialsCatalog.NormalizeStatus(S(dj, "status"), names) ?? d.Status;
                d.PlannedContents = I(dj, "plannedContents") ?? d.PlannedContents;
                d.FolderPath = S(dj, "folderPath") ?? d.FolderPath;
                d.Notes = S(dj, "notes") ?? d.Notes;
                d.UpdatedAt = now;
                var author = Person(S(dj, "author"), "autor"); var designer = Person(S(dj, "designer"), "designer");
                await db.SaveChangesAsync();   // gera Id das pessoas novas
                if (author is not null) d.AuthorId = author.Id;
                if (designer is not null) d.DesignerId = designer.Id;
                await db.SaveChangesAsync();

                var existing = await db.MatContents.Where(c => c.DisciplineId == d.Id).ToListAsync();
                var order = existing.Count == 0 ? 0 : existing.Max(c => c.SortOrder) + 1;
                foreach (var kj in dj.GetProperty("contents").EnumerateArray())
                {
                    var title = S(kj, "title")!;
                    var c = existing.FirstOrDefault(x => x.Title == title);
                    if (c is null) { c = new MatContent { DisciplineId = d.Id, Title = title, CreatedAt = now, SortOrder = I(kj, "sortOrder") ?? order++ }; db.MatContents.Add(c); existing.Add(c); stat["contents"]++; } else stat["updated"]++;
                    c.Phase = S(kj, "phase") ?? c.Phase;
                    c.DeadlineText = S(kj, "deadlineText") ?? c.DeadlineText;
                    c.DeadlineDate = D(kj, "deadlineDate") ?? c.DeadlineDate;
                    c.Status = MaterialsCatalog.NormalizeStatus(S(kj, "status"), names) ?? c.Status;
                    if (Person(S(kj, "author"), "autor") is { } cp) { await db.SaveChangesAsync(); c.AuthorId = cp.Id; }
                    c.Notes = S(kj, "notes") ?? c.Notes;
                    c.FolderPath = S(kj, "folderPath") ?? c.FolderPath;
                    c.UpdatedAt = now;
                    await db.SaveChangesAsync();
                    if (kj.TryGetProperty("items", out var ij) && ij.ValueKind == JsonValueKind.Object)
                    {
                        var rows = await db.MatContentItems.Where(i => i.ContentId == c.Id).ToListAsync();
                        foreach (var p in ij.EnumerateObject())
                        {
                            var st = MaterialsCatalog.NormalizeStatus(p.Value.GetString(), names);
                            if (st is null || !MaterialsCatalog.ItemTypes.Contains(p.Name)) continue;
                            if (rows.FirstOrDefault(r => r.ItemType == p.Name) is { } r) r.Status = st;
                            else { db.MatContentItems.Add(new MatContentItem { ContentId = c.Id, ItemType = p.Name, Status = st }); stat["items"]++; }
                        }
                    }
                }
                await db.SaveChangesAsync();
            }
        }
        if (json.TryGetProperty("contracts", out var contracts))
            foreach (var kj in contracts.EnumerateArray())
            {
                var p = Person(S(kj, "author"), "autor", S(kj, "cpf"));
                if (p is null) continue;
                await db.SaveChangesAsync();
                var disc = S(kj, "discipline")!; var year = I(kj, "year");
                if (await db.MatAuthorContracts.AnyAsync(x => x.PersonId == p.Id && x.DisciplineName == disc && x.Year == year)) continue;
                db.MatAuthorContracts.Add(new MatAuthorContract { PersonId = p.Id, CourseName = S(kj, "course"), DisciplineName = disc, Year = year });
                stat["contracts"]++;
            }
        await db.SaveChangesAsync();
        await tx.CommitAsync();
        await audit.LogAsync("materials.imported", $"Importação de Materiais: {string.Join(", ", stat.Select(k => $"{k.Key}={k.Value}"))}");
        return Ok(stat);
    }
}
