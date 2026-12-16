using System.Text.Json.Nodes;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

[ApiController, Authorize]
[Route("api/admin/dashboard")]
public class DashboardController(AppDbContext db, SiteContentService content) : ControllerBase
{
    [HttpGet]
    public async Task<IActionResult> Get()
    {
        var slides = (await content.GetAsync("hero.slides") as JsonArray ?? []).OfType<JsonObject>().ToList();
        var pages = (await content.GetAsync("pages") as JsonObject)?.Count ?? 0;
        var cards = new List<object>
        {
            new { key = "banners", label = "Total de banners", value = slides.Count, route = "/admin/banners" },
            new { key = "banners-active", label = "Banners ativos", value = slides.Count(s => s["active"] is not JsonValue v || !v.TryGetValue<bool>(out var a) || a), route = "/admin/banners" },
            new { key = "news", label = "Notícias", value = await db.News.CountAsync(), route = "/admin/news" },
            new { key = "pages", label = "Páginas internas", value = pages, route = "/admin/pages" },
            new { key = "manuals", label = "Manuais", value = await db.Manuals.CountAsync(), route = "/admin/manuals" },
            new { key = "modalities", label = "Modalidades", value = await db.Modalities.CountAsync(), route = "/admin/modalities" },
            new { key = "faqs", label = "FAQs", value = await db.Faqs.CountAsync(), route = "/admin/faqs" },
        };
        if (User.IsInRole("admin")) cards.Add(new { key = "users", label = "Usuários", value = await db.Users.CountAsync(), route = "/admin/users" });
        return Ok(new { cards });
    }
}
