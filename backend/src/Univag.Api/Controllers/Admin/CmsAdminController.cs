using System.Globalization;
using System.Text;
using System.Text.Json;
using System.Text.Json.Nodes;
using System.Text.RegularExpressions;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

/// <summary>Páginas internas, banners do hero, "Sobre", guia do AVA e imagens nomeadas (tudo gravado no JSON de conteúdo / site_images).</summary>
[ApiController, Authorize]
[Route("api/admin")]
public partial class CmsAdminController(AppDbContext db, SiteContentService content, AuditService audit, FileStore files) : ControllerBase
{
    private static IActionResult Invalid(ControllerBase c, string field, string msg) => c.UnprocessableEntity(new { errors = new Dictionary<string, string> { [field] = msg } });

    // ── Imagens nomeadas ────────────────────────────────────────────────

    // Somente chaves conhecidas; o cliente nunca escolhe um nome arbitrário.
    [GeneratedRegex(@"^(calendar_pdf|manuals_banner|logo_nav|logo_footer|favicon|emec_qr|scholarships_cover|cookie_policy_pdf|sobre_hero|sobre_slide_\d{1,3}|ava_step_img_[a-z0-9]{1,20})$")]
    private static partial Regex ImageKey();

    private const int MaxSlides = 10;

    [HttpGet("images")]
    public async Task<IActionResult> Images([FromQuery] string? prefix)
    {
        var q = db.SiteImages.AsNoTracking().AsQueryable();
        if (!string.IsNullOrEmpty(prefix)) q = q.Where(i => i.ImageKey.StartsWith(prefix));
        var rows = await q.ToListAsync();
        return Ok(rows.Select(i => new { key = i.ImageKey, url = StorageUrls.Url(i.ImagePath), filename = i.ImageFilename, size = i.ImageSize })
            .OrderBy(i => i.key.Length).ThenBy(i => i.key));
    }

    [HttpPut("images/{key}")]
    [RequestSizeLimit(12 * 1024 * 1024)]
    public async Task<IActionResult> PutImage(string key, [FromForm] IFormFile file)
    {
        if (!ImageKey().IsMatch(key)) return BadRequest(new { error = "Chave inválida." });
        var pdf = key is "calendar_pdf" or "cookie_policy_pdf";
        var maxKb = key switch { "calendar_pdf" => 20480, "cookie_policy_pdf" => 10240, "favicon" => 512, "logo_nav" or "logo_footer" or "emec_qr" => 2048, "scholarships_cover" => 4096, _ => 8192 };
        var (stored, error) = await files.SaveAsync(file, "site-images", pdfOnly: pdf, maxKb: maxKb);
        if (stored is null) return Invalid(this, "file", error!);
        var row = await db.SiteImages.FindAsync(key);
        var previous = row?.ImagePath;
        if (row is null) db.SiteImages.Add(row = new SiteImage { ImageKey = key, CreatedAt = DateTime.UtcNow });
        row.ImagePath = stored.Path; row.ImageFilename = stored.Filename; row.ImageSize = (int)file.Length; row.UpdatedAt = DateTime.UtcNow;
        await db.SaveChangesAsync();
        if (previous is not null && previous != stored.Path) files.Delete(previous);
        await audit.LogAsync("image.updated", $"Imagem '{key}' atualizada");
        return Ok(new { key, url = stored.Url, filename = stored.Filename });
    }

    [HttpDelete("images/{key}")]
    public async Task<IActionResult> DeleteImage(string key)
    {
        if (!ImageKey().IsMatch(key)) return BadRequest(new { error = "Chave inválida." });
        var row = await db.SiteImages.FindAsync(key);
        if (row is null) return NoContent();
        db.SiteImages.Remove(row);
        await db.SaveChangesAsync();
        files.Delete(row.ImagePath);
        await audit.LogAsync("image.removed", $"Imagem '{key}' removida", "warning");
        return NoContent();
    }

    /// <summary>Adiciona um slide à página Sobre no primeiro número livre (máx. 10).</summary>
    [HttpPost("sobre/slides")]
    [RequestSizeLimit(12 * 1024 * 1024)]
    public async Task<IActionResult> AddSlide([FromForm] IFormFile file)
    {
        var existing = await db.SiteImages.Where(i => i.ImageKey.StartsWith("sobre_slide_")).Select(i => i.ImageKey).ToListAsync();
        var n = 1;
        while (existing.Contains($"sobre_slide_{n}")) n++;
        if (n > MaxSlides) return Invalid(this, "file", $"Máximo de {MaxSlides} slides atingido.");
        return await PutImage($"sobre_slide_{n}", file);
    }

    // ── Páginas ─────────────────────────────────────────────────────────

    public static string Slugify(string value)
    {
        var d = (value ?? "").Normalize(NormalizationForm.FormD);
        var sb = new StringBuilder();
        foreach (var ch in d) if (CharUnicodeInfo.GetUnicodeCategory(ch) != UnicodeCategory.NonSpacingMark) sb.Append(ch);
        var s = NonSlug().Replace(sb.ToString().ToLowerInvariant(), "-");
        return s.Trim('-');
    }
    [GeneratedRegex("[^a-z0-9]+")] private static partial Regex NonSlug();
    [GeneratedRegex("^#[0-9a-fA-F]{6}$")] private static partial Regex Hex();

    private async Task<JsonObject> Pages() => await content.GetAsync("pages") as JsonObject ?? [];

    private static JsonObject NormalizePage(JsonNode? p)
    {
        var o = p as JsonObject ?? [];
        string S(string k) => o[k] is JsonValue v && v.TryGetValue<string>(out var s) ? s : "";
        bool B(string k, bool d) => o[k] is JsonValue v && v.TryGetValue<bool>(out var b) ? b : d;
        var bg = S("bg_color"); if (!Hex().IsMatch(bg)) bg = "#ffffff";
        return new JsonObject
        {
            ["title"] = S("title").Trim(), ["show_nav"] = B("show_nav", true), ["show_footer"] = B("show_footer", true),
            ["bg_color"] = bg, ["content_html"] = S("content_html"), ["intro"] = S("intro"),
            ["blocks"] = o["blocks"] is JsonArray a ? a.DeepClone() : new JsonArray(),
        };
    }

    [HttpGet("pages")]
    public async Task<IActionResult> ListPages() =>
        Ok((await Pages()).Select(kv => { var n = NormalizePage(kv.Value); return new { slug = kv.Key, title = (string)n["title"]!, showNav = (bool)n["show_nav"]!, showFooter = (bool)n["show_footer"]!, hasContent = ((string)n["content_html"]!).Length > 0 || ((string)n["intro"]!).Length > 0 }; }));

    [HttpGet("pages/{slug}")]
    public async Task<IActionResult> GetPage(string slug)
    {
        var pages = await Pages();
        return pages[slug] is null ? NotFound() : Ok(new { slug, page = NormalizePage(pages[slug]) });
    }

    /// <summary>Cria (slug novo) ou salva/renomeia (oldSlug) uma página. Body: { slug, title, showNav, showFooter, bgColor, contentHtml }.</summary>
    [HttpPut("pages")]
    public async Task<IActionResult> SavePage([FromBody] JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        var title = (b.Str("title") ?? "").Trim();
        if (title.Length == 0) errors["title"] = "O campo título é obrigatório.";
        else if (title.Length > 255) errors["title"] = "O título deve ter no máximo 255 caracteres.";
        var slug = Slugify(b.Str("slug") ?? "");
        if (slug.Length == 0) errors["slug"] = "Slug inválido.";
        else if (slug.Length > 120) errors["slug"] = "O slug deve ter no máximo 120 caracteres.";
        var bg = b.Str("bgColor");
        if (!string.IsNullOrEmpty(bg) && !Hex().IsMatch(bg)) errors["bgColor"] = "Informe uma cor no formato #RRGGBB.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        var old = b.Str("oldSlug");
        var pages = await Pages();
        if (slug != old && pages.ContainsKey(slug)) return Invalid(this, "slug", $"Já existe uma página com o slug \"{slug}\".");
        if (old is not null && old != slug) pages.Remove(old);

        pages[slug] = NormalizePage(new JsonObject
        {
            ["title"] = title, ["show_nav"] = b.Bool("showNav", true), ["show_footer"] = b.Bool("showFooter", true),
            ["bg_color"] = bg ?? "#ffffff", ["content_html"] = b.Str("contentHtml") ?? "",
        });
        await content.SetAsync("pages", pages);
        await audit.LogAsync("page.saved", $"Página '{slug}' salva");
        return Ok(new { slug, page = pages[slug] });
    }

    [HttpDelete("pages/{slug}")]
    public async Task<IActionResult> DeletePage(string slug)
    {
        var pages = await Pages();
        if (!pages.Remove(slug)) return NotFound();
        await content.SetAsync("pages", pages);
        await audit.LogAsync("page.deleted", $"Página '{slug}' excluída", "warning");
        return NoContent();
    }

    // ── Banners do hero ─────────────────────────────────────────────────

    private async Task<List<JsonObject>> Slides() =>
        (await content.GetAsync("hero.slides") as JsonArray ?? []).OfType<JsonObject>().Select(NormalizeSlide).ToList();

    private static JsonObject NormalizeSlide(JsonObject s)
    {
        string S(string k) => s[k] is JsonValue v && v.TryGetValue<string>(out var x) ? x.Trim() : "";
        return new JsonObject
        {
            ["id"] = S("id") is { Length: > 0 } id ? id : Guid.NewGuid().ToString("N")[..12],
            ["image"] = S("image"), ["image_mobile"] = S("image_mobile"),
            ["cta_label"] = S("cta_label"), ["cta_url"] = S("cta_url"),
            ["secondary_cta_label"] = S("secondary_cta_label"), ["secondary_cta_url"] = S("secondary_cta_url"),
            ["active"] = s["active"] is JsonValue a && a.TryGetValue<bool>(out var act) ? act : true,
            ["order"] = s["order"] is JsonValue o && o.TryGetValue<int>(out var n) ? n : 0,
        };
    }

    private static string? SlidePath(string url) => url.StartsWith("/storage/slides/") ? url["/storage/".Length..] : null;

    private async Task SaveSlides(IEnumerable<JsonObject> slides) =>
        await content.SetAsync("hero.slides", new JsonArray(slides.Select(s => (JsonNode)s.DeepClone()).ToArray()));

    [HttpGet("banners")]
    public async Task<IActionResult> ListBanners() => Ok((await Slides()).OrderBy(s => (int)s["order"]!));

    /// <summary>Cria/atualiza banner. Imagens vêm como caminho (pasta "slides") de um upload prévio; desktop é obrigatório.</summary>
    [HttpPut("banners")]
    public async Task<IActionResult> SaveBanner([FromBody] JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        foreach (var (f, label, max) in new[] { ("ctaLabel", "texto do botão", 120), ("secondaryCtaLabel", "texto do botão secundário", 120), ("ctaUrl", "link do botão", 2000), ("secondaryCtaUrl", "link do botão secundário", 2000) })
            if ((b.Str(f)?.Length ?? 0) > max) errors[f] = $"O campo {label} deve ter no máximo {max} caracteres.";

        var slides = await Slides();
        var id = b.Str("id");
        var existing = id is null ? null : slides.FirstOrDefault(s => (string)s["id"]! == id);
        if (id is not null && existing is null) return NotFound();

        string Img(string field, string current)
        {
            if (!b.Has(field)) return current;
            var p = b.Str(field);
            if (string.IsNullOrWhiteSpace(p)) return "";
            return FileStore.IsSafe(p) && p.StartsWith("slides/") ? "/storage/" + p : current;
        }
        var image = Img("imagePath", (string?)existing?["image"] ?? "");
        var mobile = Img("imageMobilePath", (string?)existing?["image_mobile"] ?? "");
        if (image == "") errors["imagePath"] = "A imagem desktop é obrigatória.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        var slide = NormalizeSlide(new JsonObject
        {
            ["id"] = existing?["id"]?.DeepClone() ?? Guid.NewGuid().ToString("N")[..12],
            ["image"] = image, ["image_mobile"] = mobile,
            ["cta_label"] = b.Str("ctaLabel") ?? "", ["cta_url"] = b.Str("ctaUrl") ?? "",
            ["secondary_cta_label"] = b.Str("secondaryCtaLabel") ?? "", ["secondary_cta_url"] = b.Str("secondaryCtaUrl") ?? "",
            ["active"] = b.Bool("active", true), ["order"] = b.Has("order") ? b.Int("order") : (int?)existing?["order"] ?? slides.Count,
        });
        if (existing is not null)
        {
            files.Delete(new[] { ("image", image), ("image_mobile", mobile) }
                .Where(x => (string)existing[x.Item1]! != x.Item2).Select(x => SlidePath((string)existing[x.Item1]!)).ToArray());
            slides = slides.Select(s => (string)s["id"]! == (string)slide["id"]! ? slide : s).ToList();
        }
        else slides.Add(slide);
        await SaveSlides(slides);
        await audit.LogAsync(existing is null ? "banner.created" : "banner.updated", $"Banner {slide["id"]} salvo");
        return Ok(slide);
    }

    [HttpPost("banners/{id}/toggle")]
    public async Task<IActionResult> ToggleBanner(string id)
    {
        var slides = await Slides();
        var s = slides.FirstOrDefault(x => (string)x["id"]! == id);
        if (s is null) return NotFound();
        s["active"] = !(bool)s["active"]!;
        await SaveSlides(slides);
        await audit.LogAsync("banner.toggled", $"Banner {id} ativado/desativado");
        return Ok(s);
    }

    [HttpPost("banners/{id}/order")]
    public async Task<IActionResult> OrderBanner(string id, [FromBody] JsonElement json)
    {
        var slides = await Slides();
        var s = slides.FirstOrDefault(x => (string)x["id"]! == id);
        if (s is null) return NotFound();
        s["order"] = new Body(json).Int("order");
        await SaveSlides(slides);
        return Ok(s);
    }

    [HttpDelete("banners/{id}")]
    public async Task<IActionResult> DeleteBanner(string id)
    {
        var slides = await Slides();
        var s = slides.FirstOrDefault(x => (string)x["id"]! == id);
        if (s is null) return NotFound();
        slides.Remove(s);
        await SaveSlides(slides);
        files.Delete(SlidePath((string)s["image"]!), SlidePath((string)s["image_mobile"]!));
        await audit.LogAsync("banner.deleted", $"Banner {id} excluído", "warning");
        return NoContent();
    }

    // ── Sobre ───────────────────────────────────────────────────────────

    [HttpGet("sobre")]
    public async Task<IActionResult> GetSobre()
    {
        var o = await content.GetAsync("sobre") as JsonObject ?? [];
        string S(string k) => o[k] is JsonValue v && v.TryGetValue<string>(out var s) ? s : "";
        return Ok(new { title = S("title"), subtitle = S("subtitle"), contentHtml = S("content_html") });
    }

    [HttpPut("sobre")]
    public async Task<IActionResult> SaveSobre([FromBody] JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        var title = (b.Str("title") ?? "").Trim();
        if (title.Length == 0) errors["title"] = "O campo título é obrigatório.";
        else if (title.Length > 255) errors["title"] = "O título deve ter no máximo 255 caracteres.";
        if ((b.Str("subtitle")?.Length ?? 0) > 500) errors["subtitle"] = "O subtítulo deve ter no máximo 500 caracteres.";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });
        var o = await content.GetAsync("sobre") as JsonObject ?? [];
        o["title"] = title; o["subtitle"] = (b.Str("subtitle") ?? "").Trim(); o["content_html"] = b.Str("contentHtml") ?? "";
        await content.SetAsync("sobre", o);
        await audit.LogAsync("sobre.updated", "Conteúdo da página Sobre salvo");
        return await GetSobre();
    }

    // ── Guia do AVA ─────────────────────────────────────────────────────

    [HttpGet("ava-guide")]
    public async Task<IActionResult> GetAva()
    {
        var g = await content.GetAsync("ava_guide") as JsonObject ?? [];
        string S(JsonObject o, string k) => o[k] is JsonValue v && v.TryGetValue<string>(out var s) ? s : "";
        var steps = (g["steps"] as JsonArray ?? []).OfType<JsonObject>().Select((s, i) => new
        {
            imgKey = S(s, "img_key") is { Length: > 0 } k ? k : i.ToString(),
            title = S(s, "title"), description = S(s, "description"), ctaLabel = S(s, "cta_label"), ctaUrl = S(s, "cta_url"), icon = S(s, "icon"),
        }).ToList();
        return Ok(new
        {
            enabled = g["enabled"] is JsonValue e && e.TryGetValue<bool>(out var en) ? en : true,
            title = S(g, "title") is { Length: > 0 } t ? t : "Como Acessar o AVA",
            subtitle = S(g, "subtitle"), steps,
        });
    }

    /// <summary>Salva o guia; imagens de passos removidos (chave que sumiu da lista) são apagadas.</summary>
    [HttpPut("ava-guide")]
    public async Task<IActionResult> SaveAva([FromBody] JsonElement json)
    {
        var b = new Body(json);
        var errors = new Dictionary<string, string>();
        var title = (b.Str("title") ?? "").Trim();
        if (title.Length == 0) errors["title"] = "O campo título é obrigatório.";
        else if (title.Length > 255) errors["title"] = "O título deve ter no máximo 255 caracteres.";
        if ((b.Str("subtitle")?.Length ?? 0) > 500) errors["subtitle"] = "O subtítulo deve ter no máximo 500 caracteres.";

        var steps = new JsonArray();
        var i = 0;
        if (b.Raw("steps") is { ValueKind: JsonValueKind.Array } arr)
            foreach (var el in arr.EnumerateArray())
            {
                var s = new Body(el);
                var key = AlnumOnly().Replace((s.Str("imgKey") ?? i.ToString()).ToLowerInvariant(), "");
                if (key.Length == 0 || key.Length > 20) key = i.ToString();
                var st = (s.Str("title") ?? "").Trim();
                if (st.Length == 0) errors[$"steps.{i}.title"] = "O campo título do passo é obrigatório.";
                else if (st.Length > 255) errors[$"steps.{i}.title"] = "Máximo de 255 caracteres.";
                if ((s.Str("description")?.Length ?? 0) > 2000) errors[$"steps.{i}.description"] = "Máximo de 2000 caracteres.";
                if ((s.Str("ctaUrl")?.Length ?? 0) > 2000) errors[$"steps.{i}.ctaUrl"] = "Máximo de 2000 caracteres.";
                steps.Add(new JsonObject
                {
                    ["img_key"] = key, ["title"] = st, ["description"] = (s.Str("description") ?? "").Trim(),
                    ["cta_label"] = (s.Str("ctaLabel") ?? "").Trim(), ["cta_url"] = (s.Str("ctaUrl") ?? "").Trim(), ["icon"] = (s.Str("icon") ?? "").Trim(),
                });
                i++;
            }
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        var before = ((await content.GetAsync("ava_guide") as JsonObject)?["steps"] as JsonArray ?? []).OfType<JsonObject>()
            .Select(s => s["img_key"]?.ToString() ?? "").ToHashSet();
        var kept = steps.OfType<JsonObject>().Select(s => (string)s["img_key"]!).ToHashSet();
        await content.SetAsync("ava_guide", new JsonObject
        {
            ["enabled"] = b.Bool("enabled", true), ["title"] = title, ["subtitle"] = (b.Str("subtitle") ?? "").Trim(), ["steps"] = steps,
        });
        foreach (var gone in before.Where(k => k.Length > 0 && !kept.Contains(k)))
            await DeleteImage($"ava_step_img_{AlnumOnly().Replace(gone.ToLowerInvariant(), "")}");
        await audit.LogAsync("ava_guide.updated", "Guia \"Como acessar o AVA\" salvo");
        return await GetAva();
    }

    [GeneratedRegex("[^a-z0-9]")] private static partial Regex AlnumOnly();
}
