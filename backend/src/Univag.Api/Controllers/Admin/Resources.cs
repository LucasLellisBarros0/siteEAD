using System.Text.Json;
using System.Text.RegularExpressions;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

[Route("api/admin/modalities")]
public class ModalitiesController(AppDbContext db, AuditService a, FileStore f) : ResourceController<Modality>(db, a, f)
{
    protected override string Key => "modalities";
    protected override string Title => "Modalidades";
    protected override IQueryable<Modality> Ordered(IQueryable<Modality> q) => q.OrderBy(m => m.SortOrder).ThenBy(m => m.Id);
    protected override IEnumerable<string?> FilePaths(Modality e) => [e.ImagePath];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "title", "título");
        Max(errors, b, "ctaLabel", "botão (texto)", 100);
        Max(errors, b, "ctaUrl", "botão (link)", 2000);
        return errors;
    }
    protected override void Apply(Modality e, Body b)
    {
        e.Title = b.Str("title")!.Trim();
        e.Content = b.Str("content");
        e.CtaLabel = b.Str("ctaLabel");
        e.CtaUrl = b.Str("ctaUrl");
        e.ImagePath = FilePath(b, "imagePath", "modalities", e.ImagePath);
        e.ImageFilename = e.ImagePath is null ? null : FileName(b, "imageFilename", e.ImageFilename);
        e.SortOrder = b.Int("sortOrder");
        e.Active = b.Bool("active", true);
    }
    protected override void Touch(Modality e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }
}

[Route("api/admin/news")]
public partial class NewsAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<News>(db, a, f)
{
    protected override string Key => "news";
    protected override string Title => "Notícias";
    // Mesma ordem da lista legada: destaque primeiro, depois "Ordem", depois a mais recente.
    protected override IQueryable<News> Ordered(IQueryable<News> q) =>
        q.OrderByDescending(n => n.Featured).ThenBy(n => n.SortOrder).ThenByDescending(n => n.PublishedAt);
    protected override IEnumerable<string?> FilePaths(News e) => [e.ImagePath];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "title", "título");
        Max(errors, b, "author", "autor", 255);
        if (b.Date("publishedAt") is null) errors["publishedAt"] = "O campo data de publicação é obrigatório.";
        var url = b.Str("url");
        if (!string.IsNullOrWhiteSpace(url) && (url.Length > 500 || !LinkRegex().IsMatch(url)))
            errors["url"] = "Informe https://… ou /caminho do site.";
        return errors;
    }
    protected override void Apply(News e, Body b)
    {
        e.Title = b.Str("title")!.Trim();
        e.PublishedAt = b.Date("publishedAt")!.Value;
        e.Author = b.Str("author") ?? "";
        e.Url = b.Str("url");
        e.Excerpt = b.Str("excerpt");
        e.ContentHtml = b.Str("contentHtml");
        e.ImagePath = FilePath(b, "imagePath", "news", e.ImagePath);
        e.ImageFilename = e.ImagePath is null ? null : FileName(b, "imageFilename", e.ImageFilename);
        e.Featured = b.Bool("featured");
        e.SortOrder = b.Int("sortOrder");
        e.Active = b.Bool("active", true);
    }
    protected override void Touch(News e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }

    // Só uma notícia pode ser destaque: marcar uma desmarca a atual.
    protected override async Task AfterSave(News e)
    {
        if (e.Featured) await ClearOtherFeatured(e.Id);
    }

    [HttpPost("{id:long}/featured")]
    public async Task<IActionResult> MarkFeatured(long id)
    {
        var n = await Db.News.FindAsync(id);
        if (n is null) return NotFound();
        n.Featured = true;
        await Db.SaveChangesAsync();
        await ClearOtherFeatured(id);
        return Ok(n);
    }

    private async Task ClearOtherFeatured(long keep) =>
        await Db.News.Where(x => x.Id != keep && x.Featured).ExecuteUpdateAsync(s => s.SetProperty(x => x.Featured, false));

    [GeneratedRegex(@"^(https?://|/(?!/)|#$)\S*$", RegexOptions.IgnoreCase)] private static partial Regex LinkRegex();
}

[Route("api/admin/contact-cards")]
public class ContactCardsAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<ContactCard>(db, a, f)
{
    private static readonly string[] Sections = ["hours", "phone", "whatsapp", "email", "address"];
    private static readonly Dictionary<string, (string icon, string color)> Defaults = new()
    {
        ["hours"] = ("bi-clock-fill", "#6366f1"), ["phone"] = ("bi-telephone-fill", "#1d23b8"), ["whatsapp"] = ("bi-whatsapp", "#25d366"),
        ["email"] = ("bi-envelope-fill", "#fd429f"), ["address"] = ("bi-geo-alt-fill", "#ef4444"),
    };

    protected override string Key => "contact-cards";
    protected override string Title => "Atendimento";
    protected override IQueryable<ContactCard> Ordered(IQueryable<ContactCard> q) => q.OrderBy(c => c.SortOrder).ThenBy(c => c.Id);
    protected override IEnumerable<string?> FilePaths(ContactCard e) => [e.ImagePath, e.LocalImagePath];

    protected override object View(ContactCard c) => new
    {
        c.Id, c.Title, c.Hours, c.Address, c.MapsEmbed, c.ShowTutors, c.Active, c.SortOrder,
        phones = StorageUrls.StringList(c.Phones), whatsapps = StorageUrls.StringList(c.Whatsapps), emails = StorageUrls.StringList(c.Emails),
        iconConfig = IconSet(c.IconConfig), c.ImagePath, c.ImageFilename, c.LocalImagePath, c.LocalImageFilename,
    };

    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "title", "título");
        var maps = b.Str("mapsEmbed");
        if (!string.IsNullOrWhiteSpace(maps) && NormalizeMaps(maps) is null)
            errors["mapsEmbed"] = "Informe um incorporar do Google Maps (https://www.google.com/maps/embed?…).";
        return errors;
    }

    protected override void Apply(ContactCard e, Body b)
    {
        e.Title = b.Str("title")!.Trim();
        e.ShowTutors = b.Bool("showTutors");
        e.Phones = ListJson(b.Lines("phones"));
        e.Whatsapps = ListJson(b.Lines("whatsapps"));
        e.Emails = ListJson(b.Lines("emails"));
        e.Hours = b.Str("hours");
        e.Address = b.Str("address");
        e.MapsEmbed = NormalizeMaps(b.Str("mapsEmbed"));
        e.ImagePath = FilePath(b, "imagePath", "contact-cards", e.ImagePath);
        e.ImageFilename = e.ImagePath is null ? null : FileName(b, "imageFilename", e.ImageFilename);
        e.LocalImagePath = FilePath(b, "localImagePath", "contact-cards", e.LocalImagePath);
        e.LocalImageFilename = e.LocalImagePath is null ? null : FileName(b, "localImageFilename", e.LocalImageFilename);
        e.SortOrder = b.Int("sortOrder");
        e.Active = b.Bool("active", true);
        if (b.Has("iconConfig")) e.IconConfig = IconConfigJson(b);
    }

    protected override void Touch(ContactCard e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }

    private static string? ListJson(List<string> items) => items.Count == 0 ? null : JsonSerializer.Serialize(items, new JsonSerializerOptions { Encoder = System.Text.Encodings.Web.JavaScriptEncoder.UnsafeRelaxedJsonEscaping });

    /// <summary>Admins costumam colar o &lt;iframe&gt; inteiro: guarda só o src, e só se for Google Maps.</summary>
    public static string? NormalizeMaps(string? value)
    {
        value = value?.Trim();
        if (string.IsNullOrEmpty(value)) return null;
        var m = Regex.Match(value, "<iframe[^>]+src\\s*=\\s*[\"']([^\"']+)[\"']", RegexOptions.IgnoreCase);
        if (m.Success) value = System.Net.WebUtility.HtmlDecode(m.Groups[1].Value);
        return Regex.IsMatch(value, @"^https://(www\.)?google\.[a-z.]+/maps/embed\?", RegexOptions.IgnoreCase)
            || Regex.IsMatch(value, @"^https://maps\.google\.[a-z.]+/maps\?.*output=embed", RegexOptions.IgnoreCase) ? value : null;
    }

    private static Dictionary<string, object> IconSet(string? raw)
    {
        JsonElement stored = default;
        try { if (!string.IsNullOrWhiteSpace(raw)) stored = JsonDocument.Parse(raw).RootElement; } catch (JsonException) { }
        var set = new Dictionary<string, object>();
        foreach (var s in Sections)
        {
            string icon = "", color = "";
            if (stored.ValueKind == JsonValueKind.Object && stored.TryGetProperty(s, out var o) && o.ValueKind == JsonValueKind.Object)
            {
                icon = o.TryGetProperty("icon", out var i) ? i.GetString() ?? "" : "";
                color = o.TryGetProperty("color", out var c) ? c.GetString() ?? "" : "";
            }
            set[s] = new { icon = icon.Length > 0 ? icon : Defaults[s].icon, color = color.Length > 0 ? color : Defaults[s].color };
        }
        return set;
    }

    private static string IconConfigJson(Body b)
    {
        var raw = b.Raw("iconConfig");
        var set = new Dictionary<string, object>();
        foreach (var s in Sections)
        {
            string icon = "", color = "";
            if (raw is { ValueKind: JsonValueKind.Object } r && r.TryGetProperty(s, out var o) && o.ValueKind == JsonValueKind.Object)
            {
                icon = o.TryGetProperty("icon", out var i) ? i.GetString() ?? "" : "";
                color = o.TryGetProperty("color", out var c) ? c.GetString() ?? "" : "";
            }
            set[s] = new { icon = Regex.IsMatch(icon, "^bi-[a-z0-9-]+$") ? icon : Defaults[s].icon, color = Regex.IsMatch(color, "^#[0-9a-fA-F]{6}$") ? color : Defaults[s].color };
        }
        return JsonSerializer.Serialize(set);
    }
}

[Route("api/admin/tutors")]
public class TutorsAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<Tutor>(db, a, f)
{
    private static readonly JsonSerializerOptions Json = new() { Encoder = System.Text.Encodings.Web.JavaScriptEncoder.UnsafeRelaxedJsonEscaping };
    protected override string Key => "tutors";
    protected override string Title => "Tutores";
    protected override IQueryable<Tutor> Ordered(IQueryable<Tutor> q) => q.OrderBy(t => t.SortOrder).ThenBy(t => t.Name);
    protected override IEnumerable<string?> FilePaths(Tutor e) => [e.PhotoPath];
    protected override object View(Tutor t) => new
    {
        t.Id, t.Name, t.Email, t.AvaChatUrl, t.Schedule, t.Active, t.SortOrder, t.PhotoPath,
        courses = StorageUrls.StringList(t.Courses), modalities = StorageUrls.StringList(t.Modalities),
    };
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "name", "nome", 200);
        Email(errors, b, "email", "e-mail");
        Url(errors, b, "avaChatUrl", "link do chat no AVA");
        return errors;
    }
    protected override void Apply(Tutor e, Body b)
    {
        e.Name = b.Str("name")!.Trim();
        e.Email = b.Str("email");
        e.AvaChatUrl = b.Str("avaChatUrl");
        e.Schedule = b.Str("schedule");
        e.Courses = JsonSerializer.Serialize(b.Lines("courses"), Json);
        e.Modalities = JsonSerializer.Serialize(b.Lines("modalities"), Json);
        e.PhotoPath = FilePath(b, "photoPath", "tutors", e.PhotoPath);
        e.SortOrder = b.Int("sortOrder");
        e.Active = b.Bool("active", true);
    }
    protected override void Touch(Tutor e, bool creating) { e.UpdatedAt = DateTime.UtcNow; if (creating) e.CreatedAt = DateTime.UtcNow; }
}

[Route("api/admin/manual-videos")]
public class ManualVideosAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<ManualVideo>(db, a, f)
{
    protected override string Key => "manual-videos";
    protected override string Title => "Vídeos dos Manuais";
    protected override IQueryable<ManualVideo> Ordered(IQueryable<ManualVideo> q) => q.OrderBy(v => v.SortOrder).ThenBy(v => v.Id);
    protected override IEnumerable<string?> FilePaths(ManualVideo e) => [];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "title", "título");
        Max(errors, b, "videoUrl", "URL do vídeo", 2000);
        // A categoria precisa existir (FK para manual_categories).
        var cat = b.Str("category");
        if (string.IsNullOrWhiteSpace(cat) || !Db.ManualCategories.Any(c => c.CategoryKey == cat)) errors["category"] = "Escolha uma categoria válida.";
        return errors;
    }
    protected override void Apply(ManualVideo e, Body b)
    {
        e.Category = b.Str("category")!;
        e.Title = b.Str("title")!.Trim();
        e.VideoUrl = b.Str("videoUrl");
        e.SortOrder = b.Int("sortOrder");
    }
}

[Route("api/admin/nivelamento")]
public class NivelamentoAdminController(AppDbContext db, AuditService a, FileStore f) : ResourceController<Nivelamento>(db, a, f)
{
    protected override string Key => "nivelamento";
    protected override string Title => "Cursos de Nivelamento";
    protected override IQueryable<Nivelamento> Ordered(IQueryable<Nivelamento> q) => q.OrderBy(n => n.SortOrder).ThenBy(n => n.Id);
    protected override IEnumerable<string?> FilePaths(Nivelamento e) => [e.CoverPath, e.CertificatePath, e.InstructorPhotoPath, e.EditalPath];
    protected override Dictionary<string, string> Validate(Body b)
    {
        var errors = new Dictionary<string, string>();
        Required(errors, b, "title", "título");
        if (string.IsNullOrWhiteSpace(b.Str("ementa"))) errors["ementa"] = "O campo ementa é obrigatório.";
        Email(errors, b, "instructorEmail", "e-mail do instrutor");
        Url(errors, b, "enrollmentUrl", "link de inscrição");
        return errors;
    }
    protected override void Apply(Nivelamento e, Body b)
    {
        e.Title = b.Str("title")!.Trim();
        e.CargaHoraria = b.Str("cargaHoraria") ?? "";
        e.Ementa = b.Str("ementa")!;
        e.InstructorName = b.Str("instructorName") ?? "";
        e.InstructorEmail = b.Str("instructorEmail") ?? "";
        e.RegistrationStart = b.Date("registrationStart");
        e.RegistrationEnd = b.Date("registrationEnd");
        e.ClassesStart = b.Date("classesStart");
        e.EnrollmentUrl = b.Str("enrollmentUrl");
        e.CoverPath = FilePath(b, "coverPath", "nivelamento", e.CoverPath);
        e.CoverFilename = e.CoverPath is null ? null : FileName(b, "coverFilename", e.CoverFilename);
        e.CertificatePath = FilePath(b, "certificatePath", "nivelamento", e.CertificatePath);
        e.CertificateFilename = e.CertificatePath is null ? null : FileName(b, "certificateFilename", e.CertificateFilename);
        e.InstructorPhotoPath = FilePath(b, "instructorPhotoPath", "nivelamento", e.InstructorPhotoPath);
        e.InstructorPhotoFilename = e.InstructorPhotoPath is null ? null : FileName(b, "instructorPhotoFilename", e.InstructorPhotoFilename);
        e.EditalPath = FilePath(b, "editalPath", "nivelamento", e.EditalPath);
        e.EditalFilename = e.EditalPath is null ? null : FileName(b, "editalFilename", e.EditalFilename);
        e.SortOrder = b.Int("sortOrder");
        e.Active = b.Bool("active", true);
    }
    protected override void Touch(Nivelamento e, bool creating) { if (creating) e.CreatedAt = DateTime.UtcNow; }
}
