using System.Text;
using System.Threading.RateLimiting;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.FileProviders;
using Microsoft.IdentityModel.Tokens;
using Univag.Api.Data;
using Univag.Api.Services;

var builder = WebApplication.CreateBuilder(args);

builder.Services.AddControllers().AddJsonOptions(o =>
    o.JsonSerializerOptions.PropertyNamingPolicy = System.Text.Json.JsonNamingPolicy.CamelCase);
builder.Services.AddMemoryCache();

builder.Services.AddDbContext<AppDbContext>(o =>
{
    var cs = builder.Configuration.GetConnectionString("Default")!;
    if (cs.StartsWith("Data Source=", StringComparison.OrdinalIgnoreCase)) o.UseSqlite(cs);
    else o.UseMySql(cs, new MySqlServerVersion(new Version(8, 0, 0)));
});
builder.Services.AddScoped<SiteContentService>();
builder.Services.AddHttpContextAccessor();
builder.Services.AddScoped<AuditService>();
builder.Services.AddHttpClient<ZoomClient>();
builder.Services.AddSingleton<BulkMeetingService>();
builder.Services.AddSingleton<BackfillService>();
builder.Services.AddSingleton<FileStore>();
builder.Services.AddSingleton<IContactMailer, SmtpContactMailer>();

var jwtKey = builder.Configuration["Jwt:Key"];
if (string.IsNullOrEmpty(jwtKey) || jwtKey.Length < 32)
    throw new InvalidOperationException("Configure Jwt:Key com ao menos 32 caracteres (variável Jwt__Key).");
builder.Services.AddAuthentication(JwtBearerDefaults.AuthenticationScheme).AddJwtBearer(o =>
{
    o.TokenValidationParameters = new TokenValidationParameters
    {
        ValidateIssuer = true, ValidIssuer = builder.Configuration["Jwt:Issuer"],
        ValidateAudience = true, ValidAudience = builder.Configuration["Jwt:Audience"],
        ValidateIssuerSigningKey = true, IssuerSigningKey = new SymmetricSecurityKey(Encoding.UTF8.GetBytes(jwtKey)),
        ClockSkew = TimeSpan.FromMinutes(1),
    };
    // Token de usuário desativado, removido ou com papel alterado deixa de valer na hora (não espera as 8 h).
    o.Events = new JwtBearerEvents
    {
        OnTokenValidated = async ctx =>
        {
            var idText = ctx.Principal?.FindFirst(System.Security.Claims.ClaimTypes.NameIdentifier)?.Value;
            var role = ctx.Principal?.FindFirst(System.Security.Claims.ClaimTypes.Role)?.Value;
            var db = ctx.HttpContext.RequestServices.GetRequiredService<AppDbContext>();
            var ok = long.TryParse(idText, out var id)
                && await db.Users.AsNoTracking().AnyAsync(u => u.Id == id && u.Active && u.Role == role);
            if (!ok) ctx.Fail("Sessão inválida.");
        },
    };
});
builder.Services.AddAuthorization();

// Formulário público que envia e-mail e login: limite por IP (o contato tinha 5 / 10 min no Laravel).
builder.Services.AddRateLimiter(o =>
{
    o.RejectionStatusCode = StatusCodes.Status429TooManyRequests;
    o.AddPolicy("contact", ctx => RateLimitPartition.GetFixedWindowLimiter(
        ctx.Connection.RemoteIpAddress?.ToString() ?? "?", _ => new FixedWindowRateLimiterOptions { PermitLimit = 5, Window = TimeSpan.FromMinutes(10) }));
    o.AddPolicy("login", ctx => RateLimitPartition.GetFixedWindowLimiter(
        ctx.Connection.RemoteIpAddress?.ToString() ?? "?", _ => new FixedWindowRateLimiterOptions { PermitLimit = builder.Configuration.GetValue("RateLimit:Login", 10), Window = TimeSpan.FromMinutes(5) }));
});

builder.Services.AddCors(o => o.AddDefaultPolicy(p => p
    .WithOrigins(builder.Configuration.GetSection("Cors:Origins").Get<string[]>() ?? [])
    .AllowAnyHeader().AllowAnyMethod()));

var app = builder.Build();

// Só em desenvolvimento com SQLite: cria o schema sozinho (em produção o schema é o do MySQL já existente).
if (app.Environment.IsDevelopment() && app.Configuration.GetConnectionString("Default")!.StartsWith("Data Source=", StringComparison.OrdinalIgnoreCase))
{
    using var scope = app.Services.CreateScope();
    var devDb = scope.ServiceProvider.GetRequiredService<AppDbContext>();
    devDb.Database.EnsureCreated();
    // Só em desenvolvimento com SQLite: cria um admin inicial a partir de DevSeed:* (appsettings.Development.json).
    if (app.Configuration["DevSeed:AdminUser"] is { Length: > 0 } seedUser && app.Configuration["DevSeed:AdminPassword"] is { Length: > 0 } seedPass && !devDb.Users.Any())
    {
        devDb.Users.Add(new User { Username = seedUser, Name = seedUser, Email = $"{seedUser}@localhost", Role = "admin", Password = BCrypt.Net.BCrypt.HashPassword(seedPass, 11), CreatedAt = DateTime.UtcNow });
        devDb.SaveChanges();
    }
}

app.UseCors();
app.UseRateLimiter();

// Uploads: mesma URL do Laravel (/storage/...). Aponte Storage:Root para storage/app/public existente.
var storageRoot = app.Configuration["Storage:Root"] is { Length: > 0 } root ? root : Path.Combine(app.Environment.ContentRootPath, "storage");
Directory.CreateDirectory(storageRoot);
app.UseStaticFiles(new StaticFileOptions { FileProvider = new PhysicalFileProvider(Path.GetFullPath(storageRoot)), RequestPath = "/storage" });

app.UseAuthentication();
app.UseAuthorization();
app.MapControllers();
app.MapGet("/health", () => Results.Ok(new { status = "ok" }));

app.Run();

public partial class Program;
