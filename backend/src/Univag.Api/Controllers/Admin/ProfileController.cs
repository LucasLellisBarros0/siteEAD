using System.Security.Claims;
using System.Text.Json;
using System.Text.RegularExpressions;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

/// <summary>"Meu perfil": qualquer usuário logado (inclusive editor) cuida do próprio avatar, tema e senha.</summary>
[ApiController, Authorize]
[Route("api/admin/profile")]
public partial class ProfileController(AppDbContext db, FileStore files, AuditService audit) : ControllerBase
{
    public static readonly string[] AllowedFonts = ["Poppins", "Montserrat", "Inter", "Roboto", "Lato", "Nunito", "Open Sans", "Raleway", "DM Sans", "Bebas Neue"];

    private async Task<User> Me() => await db.Users.FindAsync(long.Parse(User.FindFirstValue(ClaimTypes.NameIdentifier)!)) ?? throw new InvalidOperationException();

    private static object Dto(User u) => new
    {
        u.Id, u.Username, u.Name, u.Email, u.Role, avatar = StorageUrls.Url(u.AvatarPath),
        uiColor = u.UiColor, uiColor2 = u.UiColor2, uiGradDeg = u.UiGradDeg, uiFont = u.UiFont, fonts = AllowedFonts,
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

    [HttpPut("theme")]
    public async Task<IActionResult> SaveTheme([FromBody] JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        foreach (var f in new[] { "uiColor", "uiColor2" })
            if (b.Str(f) is { Length: > 0 } c && !Hex().IsMatch(c)) errors[f] = "Informe uma cor no formato #RRGGBB.";
        var deg = b.Has("uiGradDeg") ? b.Int("uiGradDeg", 135) : 135;
        if (deg is < 0 or > 360) errors["uiGradDeg"] = "O ângulo deve estar entre 0 e 360.";
        if (b.Str("uiFont") is { Length: > 0 } font && !AllowedFonts.Contains(font)) errors["uiFont"] = "Fonte inválida.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        var u = await Me();
        u.UiColor = NullIfEmpty(b.Str("uiColor")); u.UiColor2 = NullIfEmpty(b.Str("uiColor2"));
        u.UiGradDeg = (short)deg; u.UiFont = NullIfEmpty(b.Str("uiFont")); u.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
        return Ok(Dto(u));
    }

    [HttpDelete("theme")]
    public async Task<IActionResult> ResetTheme()
    {
        var u = await Me();
        u.UiColor = u.UiColor2 = u.UiFont = null; u.UiGradDeg = 135; u.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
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
        if (!BCrypt.Net.BCrypt.Verify(current, u.Password.Replace("$2y$", "$2a$"))) errors["currentPassword"] = "A senha atual está incorreta.";
        if (next.Length < 8) errors["password"] = "A nova senha deve ter ao menos 8 caracteres.";
        else if (next == current) errors["password"] = "A nova senha precisa ser diferente da atual.";
        else if (next != (b.Str("passwordConfirmation") ?? "")) errors["password"] = "A confirmação de senha não confere.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        u.Password = BCrypt.Net.BCrypt.HashPassword(next, 12); u.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
        await audit.LogAsync("password_changed", "Usuário trocou a própria senha", "warning");
        return NoContent();
    }

    private static string? NullIfEmpty(string? s) => string.IsNullOrWhiteSpace(s) ? null : s;
    [GeneratedRegex("^#[0-9a-fA-F]{6}$")] private static partial Regex Hex();
}
