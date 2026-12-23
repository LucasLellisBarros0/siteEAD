using System.Security.Claims;
using System.Text.Json;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

/// <summary>"Meu perfil": qualquer usuário logado (inclusive editor) cuida do próprio avatar e senha.</summary>
[ApiController, Authorize]
[Route("api/admin/profile")]
public class ProfileController(AppDbContext db, FileStore files, AuditService audit) : ControllerBase
{
    private async Task<User> Me() => await db.Users.FindAsync(long.Parse(User.FindFirstValue(ClaimTypes.NameIdentifier)!)) ?? throw new InvalidOperationException();

    private static object Dto(User u) => new
    {
        u.Id, u.Username, u.Name, u.Email, u.Role, avatar = StorageUrls.Url(u.AvatarPath),
    };

    [HttpGet]
    public async Task<IActionResult> Get() => Ok(Dto(await Me()));

    [HttpPut("avatar")]
    [RequestSizeLimit(4 * 1024 * 1024)]
    public async Task<IActionResult> SetAvatar([FromForm] IFormFile file)
    {
        var (stored, error) = await files.SaveAsync(file, "avatars", maxKb: 2048);
        if (stored is null) return UnprocessableEntity(new { errors = new { file = error } });
        var u = await Me();
        var old = u.AvatarPath;
        u.AvatarPath = stored.Path; u.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
        files.Delete(old);
        await audit.LogAsync("profile_updated", "Foto de perfil alterada");
        return Ok(Dto(u));
    }

    [HttpDelete("avatar")]
    public async Task<IActionResult> RemoveAvatar()
    {
        var u = await Me();
        var old = u.AvatarPath;
        u.AvatarPath = null; u.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
        files.Delete(old);
        return Ok(Dto(u));
    }

    [HttpPut("password")]
    public async Task<IActionResult> ChangePassword([FromBody] JsonElement json)
    {
        var b = new Body(json);
        var u = await Me();
        var errors = new Dictionary<string, string>();
        var current = b.Str("currentPassword") ?? "";
        var next = b.Str("password") ?? "";
        if (!Passwords.Verify(current, u.Password)) errors["currentPassword"] = "A senha atual está incorreta.";
        if (next.Length < 8) errors["password"] = "A nova senha deve ter ao menos 8 caracteres.";
        else if (next == current) errors["password"] = "A nova senha precisa ser diferente da atual.";
        else if (next != (b.Str("passwordConfirmation") ?? "")) errors["password"] = "A confirmação de senha não confere.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        u.Password = Passwords.Hash(next); u.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
        await audit.LogAsync("password_changed", "Usuário trocou a própria senha", "warning");
        return NoContent();
    }

}
