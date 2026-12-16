using System.Security.Claims;
using System.Text.Json;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

[ApiController]
[Authorize(Roles = "admin")]
[Route("api/admin/users")]
public class UsersAdminController(AppDbContext db, AuditService audit) : ControllerBase
{
    private long Me => long.Parse(User.FindFirstValue(ClaimTypes.NameIdentifier)!);
    private static object View(User u) => new { u.Id, u.Username, u.Name, u.Email, u.Role, u.Active, avatar = StorageUrls.Url(u.AvatarPath) };

    [HttpGet]
    public async Task<IActionResult> List() => Ok((await db.Users.AsNoTracking().OrderBy(u => u.Username).ToListAsync()).Select(View));

    [HttpPost]
    public Task<IActionResult> Create([FromBody] JsonElement json) => Save(null, json);

    [HttpPut("{id:long}")]
    public Task<IActionResult> Update(long id, [FromBody] JsonElement json) => Save(id, json);

    private async Task<IActionResult> Save(long? id, JsonElement json)
    {
        var b = new Body(json);
        var username = b.Str("username")?.Trim() ?? "";
        var email = b.Str("email")?.Trim();
        var password = b.Str("password") ?? "";
        var role = b.Str("role") ?? "editor";
        var active = b.Bool("active", true);
        var errors = new Dictionary<string, string>();

        if (username.Length is 0 or > 100) errors["username"] = "Informe o usuário (até 100 caracteres).";
        else if (await db.Users.AnyAsync(u => u.Username == username && u.Id != id)) errors["username"] = "Este usuário já está em uso.";
        if (id is null && string.IsNullOrWhiteSpace(email)) errors["email"] = "O e-mail é obrigatório.";
        if (!string.IsNullOrWhiteSpace(email))
        {
            if (!System.Net.Mail.MailAddress.TryCreate(email, out _) || email.Length > 255) errors["email"] = "Informe um e-mail válido.";
            else if (await db.Users.AnyAsync(u => u.Email == email && u.Id != id)) errors["email"] = "Este e-mail já está em uso por outro usuário.";
        }
        if ((id is null || password.Length > 0) && password.Length < 8) errors["password"] = "A senha deve ter ao menos 8 caracteres.";
        else if (password.Length > 0 && password != b.Str("passwordConfirmation")) errors["password"] = "A confirmação de senha não confere.";
        if (role is not ("admin" or "editor")) errors["role"] = "Perfil inválido.";

        if (errors.Count == 0 && id is not null && (role != "admin" || !active))
        {
            if (id == Me) errors["role"] = "Você não pode rebaixar nem desativar o seu próprio usuário.";
            else if (await IsLastActiveAdmin(id.Value)) errors["role"] = "Este é o único administrador ativo — crie ou ative outro admin antes.";
        }
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        User? user = null;
        if (id is not null && (user = await db.Users.FindAsync(id.Value)) is null) return NotFound();
        var creating = user is null;
        user ??= new User { CreatedAt = DateTime.UtcNow };
        user.Username = username;
        user.Name = string.IsNullOrWhiteSpace(b.Str("name")) ? username : b.Str("name")!.Trim();
        user.Email = string.IsNullOrWhiteSpace(email) ? null : email;
        user.Role = role;
        user.Active = active;
        user.UpdatedAt = DateTime.UtcNow;
        if (password.Length > 0) user.Password = BCrypt.Net.BCrypt.HashPassword(password, 12);
        if (creating) db.Users.Add(user);
        await db.SaveChangesAsync();

        await audit.LogAsync("users_updated", $"Usuário '{username}' salvo");
        if (!creating && password.Length > 0) await audit.LogAsync("password_reset", $"Senha do usuário '{username}' redefinida", "warning");
        return creating ? Created($"/api/admin/users/{user.Id}", View(user)) : Ok(View(user));
    }

    [HttpDelete("{id:long}")]
    public async Task<IActionResult> Delete(long id)
    {
        if (id == Me) return UnprocessableEntity(new { errors = new { id = "Você não pode remover seu próprio usuário." } });
        if (await IsLastActiveAdmin(id)) return UnprocessableEntity(new { errors = new { id = "Não é possível excluir o único administrador ativo." } });
        var user = await db.Users.FindAsync(id);
        if (user is null) return NotFound();
        db.Users.Remove(user);
        await db.SaveChangesAsync();
        await audit.LogAsync("users_updated", $"Usuário #{id} removido", "warning");
        return NoContent();
    }

    private async Task<bool> IsLastActiveAdmin(long id)
    {
        var u = await db.Users.AsNoTracking().FirstOrDefaultAsync(x => x.Id == id);
        return u is { Role: "admin", Active: true } && await db.Users.CountAsync(x => x.Role == "admin" && x.Active) == 1;
    }
}
