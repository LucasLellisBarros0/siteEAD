using System.Text.Json.Nodes;
using System.Text.RegularExpressions;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.RateLimiting;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers;

/// <summary>API pública consumida pelo site Vue. Substitui os componentes Livewire\Public do Laravel.</summary>
[ApiController]
[Route("api")]
public partial class PublicController(AppDbContext db, SiteContentService content, IContactMailer mailer) : ControllerBase
{
    private static string? U(string? p) => StorageUrls.Url(p);

    // ── Layout: dados globais (menus, rodapé, logos, código customizado) ─────────
    [HttpGet("site")]
    public async Task<IActionResult> Site()
    {
        var all = await content.AllAsync();
        async Task<string> Setting(string key) =>
            await db.SiteSettings.AsNoTracking().Where(s => s.Key == key).Select(s => s.Value).FirstOrDefaultAsync() ?? "";
        var scss = await Setting("custom_scss");
        return Ok(new
        {
            site = all["site"],
            images = await StorageUrls.NamedImagesAsync(db),
            customHeadHtml = await Setting("custom_head_html"),
            customBodyHtml = await Setting("custom_body_html"),
            hasCustomCss = !string.IsNullOrWhiteSpace(scss),
        });
    }

    // ── Home ─────────────────────────────────────────────────────────────────
    [HttpGet("home")]
    public async Task<IActionResult> Home()
    {
        var all = await content.AllAsync();
        var slides = (all["hero"]?["slides"] as JsonArray ?? [])
            .Where(s => s?["active"]?.GetValue<bool>() ?? true)
            .OrderBy(s => s?["order"] is JsonValue v && v.TryGetValue<int>(out var o) ? o : 0)
            .Select(s => s!.DeepClone()).ToList();

        var modalities = await db.Modalities.AsNoTracking().Where(m => m.Active).OrderBy(m => m.SortOrder).ThenBy(m => m.Id).ToListAsync();
        var news = await PublicNews().ToListAsync();

        return Ok(new
        {
            content = all,
            heroSlides = slides,
            images = await StorageUrls.NamedImagesAsync(db),
            modalities = modalities.Select(m => new
            {
                m.Id, m.Title, m.Content, ctaLabel = m.CtaLabel, ctaUrl = m.CtaUrl, image = U(m.ImagePath),
            }),
            newsFeatured = news.Where(n => n.Featured).Select(NewsCard).FirstOrDefault(),
            newsRegular = news.Where(n => !n.Featured).Select(NewsCard),
        });
    }

    private IQueryable<News> PublicNews() => db.News.AsNoTracking().Where(n => n.Active)
        .OrderBy(n => n.SortOrder).ThenByDescending(n => n.PublishedAt).ThenByDescending(n => n.Id);

    private static string? NewsLink(News n)
    {
        if (!string.IsNullOrWhiteSpace(n.Url) && n.Url != "#") return n.Url;
        var text = HtmlTag().Replace(n.ContentHtml ?? "", "").Trim();
        var hasMedia = Regex.IsMatch(n.ContentHtml ?? "", "<(img|iframe|video)", RegexOptions.IgnoreCase);
        return text.Length > 0 || hasMedia ? $"/noticias/{n.Id}" : null;
    }

    private static object NewsCard(News n) => new
    {
        n.Id, n.Title, n.Excerpt, publishedAt = n.PublishedAt.ToString("yyyy-MM-dd"), n.Featured, n.Author,
        image = U(n.ImagePath), link = NewsLink(n),
    };

    [HttpGet("news/{id:long}")]
    public async Task<IActionResult> NewsShow(long id)
    {
        var n = await db.News.AsNoTracking().FirstOrDefaultAsync(x => x.Id == id && x.Active);
        if (n is null) return NotFound();
        return Ok(new { n.Id, n.Title, n.Excerpt, n.Author, publishedAt = n.PublishedAt.ToString("yyyy-MM-dd"), image = U(n.ImagePath), contentHtml = n.ContentHtml });
    }

    // ── Calendário ───────────────────────────────────────────────────────────
    [HttpGet("calendar")]
    public async Task<IActionResult> Calendar()
    {
        var cats = await db.CalendarCategories.AsNoTracking().OrderBy(c => c.SortOrder).ThenBy(c => c.Id).ToListAsync();
        var events = await db.CalendarEvents.AsNoTracking().Where(e => e.Active).OrderBy(e => e.DateStart).ThenBy(e => e.Id).ToListAsync();
        var images = await StorageUrls.NamedImagesAsync(db);
        return Ok(new
        {
            categories = cats.Select(c => new { c.Slug, label = c.Name, color = c.ColorPrimary }),
            events = events.Select(e => new
            {
                e.Id, e.Title, description = e.Description ?? "", category = e.Category,
                start = e.DateStart.ToString("yyyy-MM-dd"),
                end = (e.DateEnd ?? e.DateStart).ToString("yyyy-MM-dd"),
            }),
            pdfUrl = images.GetValueOrDefault("calendar_pdf"),
            printLogo = images.GetValueOrDefault("logo_footer"),
        });
    }

    // ── FAQ ──────────────────────────────────────────────────────────────────
    [HttpGet("faq")]
    public async Task<IActionResult> Faq()
    {
        var cats = await db.FaqCategories.AsNoTracking().OrderBy(c => c.SortOrder).ThenBy(c => c.Id).ToListAsync();
        var faqs = await db.Faqs.AsNoTracking().Where(f => f.Active).OrderBy(f => f.SortOrder).ThenBy(f => f.Id).ToListAsync();
        var map = cats.ToDictionary(c => c.Slug, c => c.Name);
        map.TryAdd("other", "Outros");
        // Perguntas de categoria removida aparecem em "Outros" em vez de sumir.
        var grouped = faqs.GroupBy(f => map.ContainsKey(f.Category) ? f.Category : "other").ToDictionary(g => g.Key, g => g.ToList());
        return Ok(new
        {
            categories = map.Where(kv => grouped.ContainsKey(kv.Key)).Select(kv => new { slug = kv.Key, name = kv.Value }),
            faqs = grouped.SelectMany(g => g.Value.Select(f => new { f.Id, f.Question, f.Answer, category = g.Key })).OrderBy(f => faqs.FindIndex(x => x.Id == f.Id)),
        });
    }

    // ── Manuais ──────────────────────────────────────────────────────────────
    [HttpGet("manuals")]
    public async Task<IActionResult> Manuals()
    {
        var cfg = await db.ManualPageConfigs.AsNoTracking().ToDictionaryAsync(c => c.ConfigKey, c => c.ConfigValue);
        var cats = await db.ManualCategories.AsNoTracking().Include(c => c.Manuals).Include(c => c.Videos).OrderBy(c => c.SortOrder).ToListAsync();
        var images = await StorageUrls.NamedImagesAsync(db);
        return Ok(new
        {
            pageTitle = string.IsNullOrEmpty(cfg.GetValueOrDefault("title")) ? "Manuais e Tutoriais" : cfg["title"],
            pageIntro = cfg.GetValueOrDefault("intro") ?? "",
            banner = images.GetValueOrDefault("manuals_banner"),
            categories = cats.Select(c => new
            {
                key = c.CategoryKey, c.Title, manualsTitle = c.ManualsTitle, videosTitle = c.VideosTitle,
                manuals = c.Manuals.OrderBy(m => m.SortOrder).ThenBy(m => m.Id).Select(m => new
                {
                    m.Id, m.Title, m.Description, mediaType = m.MediaType, image = U(m.ImagePath),
                    pdf = !string.IsNullOrWhiteSpace(m.PdfPath) ? U(m.PdfPath) : m.PdfUrl, videoUrl = m.VideoUrl, embedUrl = VideoEmbed.Url(m.VideoUrl),
                }),
                videos = c.Videos.OrderBy(v => v.SortOrder).ThenBy(v => v.Id).Where(v => VideoEmbed.Url(v.VideoUrl) != null)
                    .Select(v => new { v.Id, v.Title, videoUrl = v.VideoUrl, embedUrl = VideoEmbed.Url(v.VideoUrl), thumbnail = VideoEmbed.Thumbnail(v.VideoUrl) }),
            }),
        });
    }

    // ── Nivelamento ──────────────────────────────────────────────────────────
    [HttpGet("nivelamento")]
    public async Task<IActionResult> NivelamentoIndex()
    {
        var courses = await db.Nivelamentos.AsNoTracking().Where(c => c.Active).OrderBy(c => c.SortOrder).ThenBy(c => c.Id).ToListAsync();
        string D(DateOnly? d) => d?.ToString("yyyy-MM-dd") ?? "";
        return Ok(new
        {
            heroTitle = await content.GetStringAsync("nivelamento.hero_title") is { Length: > 0 } t ? t : "Cursos de Nivelamento",
            heroSubtitle = await content.GetStringAsync("nivelamento.hero_subtitle") is { Length: > 0 } s ? s
                : "Fortaleça sua base acadêmica com cursos preparatórios de qualidade, instrutores especializados e certificação incluída.",
            heroCover = courses.Where(c => !string.IsNullOrEmpty(c.CoverPath)).Select(c => U(c.CoverPath)).FirstOrDefault(),
            courses = courses.Select(c => new
            {
                c.Id, c.Title, cargaHoraria = c.CargaHoraria, ementaHtml = EmentaHtml(c.Ementa), hasEmenta = HtmlTag().Replace(c.Ementa, "").Trim().Length > 0,
                instructorName = c.InstructorName, instructorEmail = c.InstructorEmail,
                registrationStart = D(c.RegistrationStart), registrationEnd = D(c.RegistrationEnd), classesStart = D(c.ClassesStart),
                enrollmentUrl = c.EnrollmentUrl, cover = U(c.CoverPath), certificate = U(c.CertificatePath),
                instructorPhoto = U(c.InstructorPhotoPath), edital = U(c.EditalPath),
            }),
        });
    }

    /// <summary>Ementa vem do editor rico (HTML confiável); texto puro antigo mantém as quebras de linha.</summary>
    private static string EmentaHtml(string ementa) =>
        Regex.IsMatch(ementa, @"</?[a-z][a-z0-9]*(\s[^>]*)?/?>", RegexOptions.IgnoreCase)
            ? ementa
            : System.Net.WebUtility.HtmlEncode(ementa).Replace("\r\n", "\n").Replace("\n", "<br>");

    // ── Sobre / AVA / Páginas ────────────────────────────────────────────────
    [HttpGet("sobre")]
    public async Task<IActionResult> Sobre()
    {
        var images = await StorageUrls.NamedImagesAsync(db);
        var slides = images.Where(i => i.Key.StartsWith("sobre_slide_"))
            .OrderBy(i => int.TryParse(i.Key["sobre_slide_".Length..], out var n) ? n : 0).Select(i => i.Value);
        return Ok(new
        {
            sobre = await content.GetAsync("sobre"),
            siteName = await content.GetStringAsync("site.site_name", "UNIVAG EAD"),
            heroUrl = images.GetValueOrDefault("sobre_hero"),
            slideUrls = slides,
        });
    }

    [HttpGet("ava-guide")]
    public async Task<IActionResult> AvaGuide()
    {
        var guide = await content.GetAsync("ava_guide");
        return await content.GetBoolAsync("ava_guide.enabled", true) ? Ok(guide) : NotFound();
    }

    [HttpGet("pages/{slug}")]
    public async Task<IActionResult> Page(string slug)
    {
        if (!SlugRegex().IsMatch(slug)) return NotFound();
        if (await content.GetAsync($"pages.{slug}") is not JsonObject p) return NotFound();
        var bg = p["bg_color"]?.GetValue<string>() ?? "#ffffff";
        return Ok(new
        {
            slug,
            title = (p["title"]?.GetValue<string>() ?? "").Trim(),
            showNav = p["show_nav"]?.GetValue<bool>() ?? true,
            showFooter = p["show_footer"]?.GetValue<bool>() ?? true,
            bgColor = HexColor().IsMatch(bg) ? bg : "#ffffff",
            contentHtml = p["content_html"]?.GetValue<string>() ?? "",
            intro = p["intro"]?.GetValue<string>() ?? "",
            blocks = p["blocks"] ?? new JsonArray(),
        });
    }

    // ── Atendimento ──────────────────────────────────────────────────────────
    private static readonly Dictionary<string, (string label, string icon, string color)> IconDefaults = new()
    {
        ["hours"] = ("Horário de atendimento", "bi-clock-fill", "#6366f1"),
        ["phone"] = ("Telefones", "bi-telephone-fill", "#1d23b8"),
        ["whatsapp"] = ("WhatsApp", "bi-whatsapp", "#25d366"),
        ["email"] = ("E-mails", "bi-envelope-fill", "#fd429f"),
        ["address"] = ("Localização", "bi-geo-alt-fill", "#ef4444"),
    };

    [HttpGet("contact")]
    public async Task<IActionResult> Contact()
    {
        var tutoria = await content.GetBoolAsync("site.tutoria_enabled", false);
        var tutors = tutoria
            ? await db.Tutors.AsNoTracking().Where(t => t.Active).OrderBy(t => t.SortOrder).ThenBy(t => t.Name).ToListAsync()
            : [];
        var cards = await db.ContactCards.AsNoTracking().Where(c => c.Active).OrderBy(c => c.SortOrder).ThenBy(c => c.Id).ToListAsync();
        var label = await content.GetStringAsync("site.tutoria_button_label");

        return Ok(new
        {
            form = await content.GetAsync("site.contact_form"),
            tutoriaLabel = label.Length > 0 ? label : "Tutoria",
            cards = cards.Select(c => new
            {
                c.Id, c.Title, c.Hours, c.Address, showTutors = c.ShowTutors,
                phones = StorageUrls.StringList(c.Phones), whatsapps = StorageUrls.StringList(c.Whatsapps), emails = StorageUrls.StringList(c.Emails),
                mapsEmbed = IsGoogleMapsUrl(c.MapsEmbed) ? c.MapsEmbed : null,
                image = U(c.ImagePath), localImage = U(c.LocalImagePath),
                sections = IconDefaults.ToDictionary(kv => kv.Key, kv => SectionStyle(c.IconConfig, kv.Key)),
            }),
            tutors = tutors.Select(t => new
            {
                t.Id, t.Name, t.Email, avaChatUrl = t.AvaChatUrl, t.Schedule, photo = U(t.PhotoPath),
                courses = StorageUrls.StringList(t.Courses), modalities = StorageUrls.StringList(t.Modalities),
            }),
            tutorTags = tutors.SelectMany(t => StorageUrls.StringList(t.Courses).Concat(StorageUrls.StringList(t.Modalities))).Distinct(),
        });
    }

    private static object SectionStyle(string? iconConfig, string section)
    {
        var d = IconDefaults[section];
        string icon = d.icon, color = d.color;
        try
        {
            if (!string.IsNullOrWhiteSpace(iconConfig) && JsonNode.Parse(iconConfig)?[section] is JsonObject o)
            {
                var i = o["icon"]?.GetValue<string>() ?? "";
                var c = o["color"]?.GetValue<string>() ?? "";
                if (Regex.IsMatch(i, "^bi-[a-z0-9-]+$")) icon = i;
                if (HexColor().IsMatch(c)) color = c;
            }
        }
        catch (System.Text.Json.JsonException) { /* usa os padrões */ }
        return new { d.label, icon, color };
    }

    private static bool IsGoogleMapsUrl(string? url) => !string.IsNullOrWhiteSpace(url) &&
        (Regex.IsMatch(url, @"^https://(www\.)?google\.[a-z.]+/maps/embed\?", RegexOptions.IgnoreCase) ||
         Regex.IsMatch(url, @"^https://maps\.google\.[a-z.]+/maps\?.*output=embed", RegexOptions.IgnoreCase));

    public record ContactRequest(string? Name, string? LastName, string? Email, string? Registration, string? Topic, string? Message);

    [HttpPost("contact")]
    [EnableRateLimiting("contact")]
    public async Task<IActionResult> SendContact([FromBody] ContactRequest r, CancellationToken ct)
    {
        if (!await content.GetBoolAsync("site.contact_form.enabled", true)) return Forbid();

        var errors = new Dictionary<string, string>();
        if (string.IsNullOrWhiteSpace(r.Name) || r.Name.Length > 120) errors["name"] = "Informe o nome (até 120 caracteres).";
        if ((r.LastName?.Length ?? 0) > 120) errors["lastName"] = "Sobrenome muito longo.";
        if (string.IsNullOrWhiteSpace(r.Email) || r.Email.Length > 255 || !System.Net.Mail.MailAddress.TryCreate(r.Email, out _))
            errors["email"] = "Informe um endereço de e-mail válido.";
        if ((r.Registration?.Length ?? 0) > 50) errors["registration"] = "Matrícula muito longa.";
        if (string.IsNullOrWhiteSpace(r.Topic) || r.Topic.Length > 200) errors["topic"] = "Informe o assunto (até 200 caracteres).";
        if (string.IsNullOrWhiteSpace(r.Message) || r.Message.Length > 5000) errors["message"] = "Informe a mensagem (até 5000 caracteres).";
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        // Destinatários configurados em Admin → Atendimento; e-mail padrão como fallback.
        var configured = (await content.GetAsync("site.contact_emails") as JsonArray ?? [])
            .Select(n => n?.GetValue<string>() ?? "").Where(s => s.Length > 0).ToList();
        if (configured.Count == 0) configured.Add(HttpContext.RequestServices.GetRequiredService<IConfiguration>()["Mail:ContactTo"]
            ?? HttpContext.RequestServices.GetRequiredService<IConfiguration>()["Mail:FromAddress"] ?? "ead@univag.edu.br");

        await mailer.SendAsync(configured, new ContactMessage(r.Name!.Trim(), r.LastName?.Trim(), r.Email!.Trim(), r.Registration?.Trim(), r.Topic!.Trim(), r.Message!.Trim()), ct);
        return Ok(new { sent = true });
    }

    // ── CSS customizado (SCSS compilado) ─────────────────────────────────────
    [HttpGet("/custom-style")]
    public async Task<IActionResult> CustomStyle()
    {
        var scss = await db.SiteSettings.AsNoTracking().Where(s => s.Key == "custom_scss").Select(s => s.Value).FirstOrDefaultAsync() ?? "";
        string css;
        if (string.IsNullOrWhiteSpace(scss)) css = "";
        else
        {
            try
            {
                css = SharpScss.Scss.ConvertToCss(scss, new SharpScss.ScssOptions { OutputStyle = SharpScss.ScssOutputStyle.Compressed }).Css;
            }
            catch (SharpScss.ScssException e)
            {
                css = "/* SCSS compile error: " + e.Message.Replace("*/", "") + " */";
            }
        }
        Response.Headers.CacheControl = "public, max-age=3600";
        return Content(css, "text/css; charset=UTF-8");
    }

    [GeneratedRegex("<[^>]*>")] private static partial Regex HtmlTag();
    [GeneratedRegex("^[a-z0-9-]+$")] private static partial Regex SlugRegex();
    [GeneratedRegex("^#[0-9a-fA-F]{6}$")] private static partial Regex HexColor();
}
