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
