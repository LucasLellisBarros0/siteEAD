using System.IdentityModel.Tokens.Jwt;
using System.Security.Claims;
using System.Text;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.RateLimiting;
using Microsoft.EntityFrameworkCore;
using Microsoft.IdentityModel.Tokens;
using Univag.Api.Data;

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

        var user = await db.Users.AsNoTracking().FirstOrDefaultAsync(u => u.Username == r.Username && u.Active);
        // Hashes do Laravel usam o prefixo $2y$, que o BCrypt.Net lê normalmente como $2a$/$2b$.
        var ok = user is not null && BCrypt.Net.BCrypt.Verify(r.Password, user.Password.Replace("$2y$", "$2a$"));
        if (!ok) return Unauthorized(new { error = "Usuário ou senha inválidos." });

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
