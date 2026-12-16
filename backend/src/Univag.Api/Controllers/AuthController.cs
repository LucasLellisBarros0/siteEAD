using System.IdentityModel.Tokens.Jwt;
using System.Security.Claims;
using System.Text;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.RateLimiting;
using Microsoft.EntityFrameworkCore;
using Microsoft.IdentityModel.Tokens;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers;

[ApiController]
[Route("api/auth")]
public class AuthController(AppDbContext db, IConfiguration config) : ControllerBase
{
    public record LoginRequest(string? Username, string? Password);

    [HttpPost("login")]
    [EnableRateLimiting("login")]
    public async Task<IActionResult> Login([FromBody] LoginRequest r)
    {
        if (string.IsNullOrWhiteSpace(r.Username) || string.IsNullOrEmpty(r.Password)) return Unauthorized(new { error = "Usuário ou senha inválidos." });

        var user = await db.Users.FirstOrDefaultAsync(u => u.Username == r.Username && u.Active);
        // Aceita os hashes do Laravel (Argon2id e bcrypt $2y$).
        var ok = user is not null && Passwords.Verify(r.Password, user.Password);
        if (!ok) return Unauthorized(new { error = "Usuário ou senha inválidos." });
        // Como o rehash_on_login do Laravel: hash fora do padrão atual é regravado.
        if (Passwords.NeedsRehash(user!.Password)) { user.Password = Passwords.Hash(r.Password); await db.SaveChangesAsync(); }

        return Ok(new { token = IssueToken(user!), user = Dto(user!) });
    }

    public record ForgotRequest(string? Email);
    public record ResetRequest(string? Email, string? Token, string? Password, string? PasswordConfirmation);

    private const int ResetMinutes = 60;      // auth.passwords.users.expire
    private const int ResetThrottleSeconds = 60; // auth.passwords.users.throttle

    private static string HashToken(string token) => Convert.ToHexString(System.Security.Cryptography.SHA256.HashData(Encoding.UTF8.GetBytes(token))).ToLowerInvariant();

    /// <summary>
    /// Pede o link de redefinição. A resposta é sempre a mesma, exista ou não o e-mail (e o envio vai para segundo plano),
    /// para o formulário não revelar quais e-mails estão cadastrados.
    /// </summary>
    [HttpPost("forgot")]
    [EnableRateLimiting("forgot")]
    public async Task<IActionResult> Forgot([FromBody] ForgotRequest r, IContactMailer mailer, AuditService audit, ILogger<AuthController> log)
    {
        var email = r.Email?.Trim() ?? "";
        if (email.Length == 0 || email.Length > 255 || !System.Net.Mail.MailAddress.TryCreate(email, out _))
            return UnprocessableEntity(new { error = "Informe um e-mail válido." });

        var lower = email.ToLowerInvariant();
        var user = await db.Users.FirstOrDefaultAsync(u => u.Email == email && u.Active);
        var existing = await db.PasswordResetTokens.FindAsync(lower);
        var throttled = existing?.CreatedAt is { } at && (DateTime.UtcNow - at).TotalSeconds < ResetThrottleSeconds;

        if (user is not null && !throttled)
        {
            var token = Convert.ToHexString(System.Security.Cryptography.RandomNumberGenerator.GetBytes(32)).ToLowerInvariant();
            if (existing is null) db.PasswordResetTokens.Add(new PasswordResetToken { Email = lower, Token = HashToken(token), CreatedAt = DateTime.UtcNow });
            else { existing.Token = HashToken(token); existing.CreatedAt = DateTime.UtcNow; }
            await db.SaveChangesAsync();

            var baseUrl = (config["App:PublicUrl"] ?? "").TrimEnd('/');
            var url = $"{baseUrl}/admin/redefinir-senha/{token}?email={Uri.EscapeDataString(email)}";
            var to = user.Email!; var who = user.Name ?? user.Username;
            _ = Task.Run(async () =>
            {
                try { await mailer.SendPasswordResetAsync(to, who, url, ResetMinutes, CancellationToken.None); }
                catch (Exception e) { log.LogWarning(e, "Falha ao enviar e-mail de redefinição"); }
            });
        }
        await audit.LogAsync("password_reset_requested", user is not null && !throttled ? "Link de redefinição enviado" : "Pedido ignorado", user: email);
        return Ok(new { sent = true });
    }

    [HttpPost("reset")]
    [EnableRateLimiting("reset")]
    public async Task<IActionResult> Reset([FromBody] ResetRequest r, AuditService audit)
    {
        var email = r.Email?.Trim() ?? "";
        if (email.Length == 0 || string.IsNullOrEmpty(r.Token)) return UnprocessableEntity(new { error = "Link inválido ou expirado. Peça uma nova redefinição." });
        if (string.IsNullOrEmpty(r.Password) || r.Password.Length < 8) return UnprocessableEntity(new { error = "A nova senha precisa ter ao menos 8 caracteres." });
        if (r.Password != r.PasswordConfirmation) return UnprocessableEntity(new { error = "A confirmação de senha não confere." });

        var rec = await db.PasswordResetTokens.FindAsync(email.ToLowerInvariant());
        var valid = rec?.CreatedAt is { } at && (DateTime.UtcNow - at).TotalMinutes <= ResetMinutes
            && System.Security.Cryptography.CryptographicOperations.FixedTimeEquals(
                Encoding.UTF8.GetBytes(rec.Token), Encoding.UTF8.GetBytes(HashToken(r.Token)));
        var user = valid ? await db.Users.FirstOrDefaultAsync(u => u.Email == email && u.Active) : null;
        if (user is null)
        {
            await audit.LogAsync("password_reset_failure", "Link inválido ou expirado", "warning", user: email);
            return UnprocessableEntity(new { error = "Link inválido ou expirado. Peça uma nova redefinição." });
        }

        user.Password = Passwords.Hash(r.Password);
        db.PasswordResetTokens.Remove(rec!); // uso único
        await db.SaveChangesAsync();
        await audit.LogAsync("password_reset_success", "Senha redefinida por e-mail", "warning", user: email);
        return Ok(new { reset = true });
    }

    [Authorize]
    [HttpGet("me")]
    public async Task<IActionResult> Me()
    {
        var id = long.Parse(User.FindFirstValue(ClaimTypes.NameIdentifier)!);
        var user = await db.Users.AsNoTracking().FirstOrDefaultAsync(u => u.Id == id && u.Active);
        return user is null ? Unauthorized() : Ok(Dto(user));
    }

    private static object Dto(User u) => new
    {
        u.Id, u.Username, u.Name, u.Email, u.Role, avatar = Services.StorageUrls.Url(u.AvatarPath),
        uiColor = u.UiColor, uiColor2 = u.UiColor2, uiGradDeg = u.UiGradDeg, uiFont = u.UiFont,
    };

    private string IssueToken(User u)
    {
        var key = new SymmetricSecurityKey(Encoding.UTF8.GetBytes(config["Jwt:Key"]!));
        var token = new JwtSecurityToken(
            issuer: config["Jwt:Issuer"], audience: config["Jwt:Audience"],
            claims: [new(ClaimTypes.NameIdentifier, u.Id.ToString()), new(ClaimTypes.Name, u.Username), new(ClaimTypes.Role, u.Role)],
            expires: DateTime.UtcNow.AddHours(8),
            signingCredentials: new SigningCredentials(key, SecurityAlgorithms.HmacSha256));
        return new JwtSecurityTokenHandler().WriteToken(token);
    }
}
