using System.Text.Json;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

/// <summary>
/// CRUD genérico das tabelas "planas" do CMS (equivalente ao Livewire ResourceManager + config/admin_resources.php).
/// Cada recurso define validação, mapeamento e quais colunas guardam arquivos; a base cuida de
/// listar, salvar, apagar, ativar/desativar, auditar e limpar arquivos substituídos/removidos.
/// </summary>
[ApiController]
[Authorize]
public abstract class ResourceController<T>(AppDbContext db, AuditService audit, FileStore files) : ControllerBase where T : class, new()
{
    protected AppDbContext Db => db;
    protected abstract string Key { get; }
    protected abstract string Title { get; }
    protected abstract IQueryable<T> Ordered(IQueryable<T> q);
    protected abstract Dictionary<string, string> Validate(Body b);
    protected abstract void Apply(T e, Body b);
    protected abstract IEnumerable<string?> FilePaths(T e);
    protected virtual object View(T e) => e;
    protected virtual void Touch(T e, bool creating) { }
    protected virtual Task AfterSave(T e) => Task.CompletedTask;

    private static long IdOf(DbContext c, T e) => Convert.ToInt64(c.Entry(e).Property("Id").CurrentValue);

    /// <summary>Caminho de arquivo vindo do cliente: só vale se estiver na pasta do recurso; senão mantém o atual.</summary>
    protected static string? FilePath(Body b, string name, string folder, string? current)
    {
        if (!b.Has(name)) return current;
        var v = b.Str(name);
        if (string.IsNullOrWhiteSpace(v)) return null;
        return FileStore.IsSafe(v) && v.StartsWith(folder + "/") ? v : current;
    }

    protected static string? FileName(Body b, string name, string? current) => b.Has(name) ? b.Str(name) : current;

    [HttpGet]
    public async Task<IActionResult> List() => Ok((await Ordered(db.Set<T>().AsNoTracking()).ToListAsync()).Select(View));

    [HttpGet("{id:long}")]
    public async Task<IActionResult> Get(long id) =>
        await db.Set<T>().FindAsync(id) is { } e ? Ok(View(e)) : NotFound();

    [HttpPost]
    public async Task<IActionResult> Create([FromBody] JsonElement json) => await Save(null, json);

    [HttpPut("{id:long}")]
    public async Task<IActionResult> Update(long id, [FromBody] JsonElement json) => await Save(id, json);

    private async Task<IActionResult> Save(long? id, JsonElement json)
    {
        var b = new Body(json);
        var errors = Validate(b);
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        T? e = null;
        if (id is not null)
        {
            e = await db.Set<T>().FindAsync(id.Value);
            if (e is null) return NotFound();
        }
        var creating = e is null;
        e ??= new T();
        var before = creating ? [] : FilePaths(e).Where(p => p is not null).ToList();

        Apply(e, b);
        Touch(e, creating);
        if (creating) db.Set<T>().Add(e);
        await db.SaveChangesAsync();

        // Arquivo substituído ou removido libera o anterior.
        var after = FilePaths(e).ToHashSet();
        files.Delete(before.Where(p => !after.Contains(p)).ToArray());

        await AfterSave(e);
        await audit.LogAsync($"{Key}.{(creating ? "created" : "updated")}", $"Registro #{IdOf(db, e)} salvo em {Title}");
        return creating ? Created($"{Request.Path}/{IdOf(db, e)}", View(e)) : Ok(View(e));
    }

    [HttpPost("{id:long}/toggle")]
    public async Task<IActionResult> Toggle(long id)
    {
        var e = await db.Set<T>().FindAsync(id);
        if (e is null) return NotFound();
        var prop = db.Entry(e).Metadata.FindProperty("Active");
        if (prop is null) return BadRequest();
        var entry = db.Entry(e).Property("Active");
        entry.CurrentValue = !(bool)entry.CurrentValue!;
        await db.SaveChangesAsync();
        await audit.LogAsync($"{Key}.toggled", $"Registro #{id} {((bool)entry.CurrentValue ? "ativado" : "desativado")} em {Title}");
        return Ok(View(e));
    }

    [HttpDelete("{id:long}")]
    public virtual async Task<IActionResult> Delete(long id)
    {
        var e = await db.Set<T>().FindAsync(id);
        if (e is null) return NotFound();
        var paths = FilePaths(e).ToArray();
        db.Set<T>().Remove(e);
        await db.SaveChangesAsync();
        files.Delete(paths);
        await audit.LogAsync($"{Key}.deleted", $"Registro #{id} removido de {Title}", "warning");
        return NoContent();
    }

    protected static void Required(Dictionary<string, string> errors, Body b, string field, string label, int max = 255)
    {
        var v = b.Str(field);
        if (string.IsNullOrWhiteSpace(v)) errors[field] = $"O campo {label} é obrigatório.";
        else if (v.Length > max) errors[field] = $"O campo {label} deve ter no máximo {max} caracteres.";
    }

    protected static void Max(Dictionary<string, string> errors, Body b, string field, string label, int max)
    {
        if ((b.Str(field)?.Length ?? 0) > max) errors[field] = $"O campo {label} deve ter no máximo {max} caracteres.";
    }

    protected static void Email(Dictionary<string, string> errors, Body b, string field, string label)
    {
        var v = b.Str(field);
        if (!string.IsNullOrWhiteSpace(v) && (v.Length > 255 || !System.Net.Mail.MailAddress.TryCreate(v, out _) || v.Contains(' ')))
            errors[field] = $"O campo {label} deve ser um e-mail válido.";
    }

    protected static void Url(Dictionary<string, string> errors, Body b, string field, string label, int max = 500, bool httpOnly = true)
    {
        var v = b.Str(field);
        if (string.IsNullOrWhiteSpace(v)) return;
        var ok = Uri.TryCreate(v, UriKind.Absolute, out var u) && (u.Scheme is "http" or "https") && v.Length <= max;
        if (!ok) errors[field] = $"O campo {label} deve ser uma URL http(s) válida.";
    }

    protected static string Now() => DateTime.UtcNow.ToString("O");
}
