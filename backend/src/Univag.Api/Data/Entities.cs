namespace Univag.Api.Data;

// Entidades mapeadas sobre o MESMO schema MySQL do Laravel (tabelas/colunas em snake_case),
// para que a API .NET possa rodar sobre o banco existente sem migração de dados.

public class User
{
    public long Id { get; set; }
    public string Username { get; set; } = "";
    public string? Name { get; set; }
    public string? Email { get; set; }
    public string Password { get; set; } = "";
    public string Role { get; set; } = "admin";
    public bool Active { get; set; } = true;
    public string? AvatarPath { get; set; }
    public string? UiColor { get; set; }
    public string? UiColor2 { get; set; }
    public short UiGradDeg { get; set; } = 135;
    public string? UiFont { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

/// <summary>Tabela password_reset_tokens do Laravel. Aqui o token guardado é o SHA-256 do token enviado por e-mail.</summary>
public class PasswordResetToken
{
    public string Email { get; set; } = "";
    public string Token { get; set; } = "";
    public DateTime? CreatedAt { get; set; }
}

public class SiteSetting
{
    public string Key { get; set; } = "";
    public string Value { get; set; } = "";
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class SiteImage
{
    public string ImageKey { get; set; } = "";
    public string ImagePath { get; set; } = "";
    public string? ImageFilename { get; set; }
    public int? ImageSize { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class ManualCategory
{
    public string CategoryKey { get; set; } = "";
    public string Title { get; set; } = "";
    public string? ManualsTitle { get; set; }
    public string? VideosTitle { get; set; }
    public int SortOrder { get; set; }
    public List<Manual> Manuals { get; set; } = new();
    public List<ManualVideo> Videos { get; set; } = new();
}

public class ManualPageConfig
{
    public string ConfigKey { get; set; } = "";
    public string? ConfigValue { get; set; }
}

public class Manual
{
    public long Id { get; set; }
    public string Category { get; set; } = "";
    public string Title { get; set; } = "";
    public string? Description { get; set; }
    public string? ImagePath { get; set; }
    public string? ImageFilename { get; set; }
    public string MediaType { get; set; } = "pdf";
    public string? PdfUrl { get; set; }
    public string? PdfPath { get; set; }
    public string? PdfFilename { get; set; }
    public string? VideoUrl { get; set; }
    public int SortOrder { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class ManualVideo
{
    public long Id { get; set; }
    public string Category { get; set; } = "";
    public string Title { get; set; } = "";
    public string? VideoUrl { get; set; }
    public int SortOrder { get; set; }
}

public class Modality
{
    public long Id { get; set; }
    public string Title { get; set; } = "";
    public string? Content { get; set; }
    public string? CtaLabel { get; set; }
    public string? CtaUrl { get; set; }
    public string? ImagePath { get; set; }
    public string? ImageFilename { get; set; }
    public int SortOrder { get; set; }
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class News
{
    public long Id { get; set; }
    public string Title { get; set; } = "";
    public string? Excerpt { get; set; }
    public string? Url { get; set; }
    public string? ImagePath { get; set; }
    public string? ImageFilename { get; set; }
    public DateOnly PublishedAt { get; set; }
    public bool Featured { get; set; }
    public int SortOrder { get; set; }
    public bool Active { get; set; } = true;
    public string? ContentHtml { get; set; }
    public string Author { get; set; } = "";
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class CalendarCategory
{
    public long Id { get; set; }
    public string Slug { get; set; } = "";
    public string Name { get; set; } = "";
    public string ColorPrimary { get; set; } = "#6b7280";
    public string ColorSecondary { get; set; } = "#6b7280";
    public int SortOrder { get; set; }
}

public class CalendarEvent
{
    public long Id { get; set; }
    public string Title { get; set; } = "";
    public string? Description { get; set; }
    public DateOnly DateStart { get; set; }
    public DateOnly? DateEnd { get; set; }
    public string Category { get; set; } = "other";
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
}

public class ContactCard
{
    public long Id { get; set; }
    public string Title { get; set; } = "";
    public string? Phones { get; set; }      // JSON array (ou texto, uma linha por item)
    public string? Whatsapps { get; set; }
    public string? Emails { get; set; }
    public int SortOrder { get; set; }
    public bool Active { get; set; } = true;
    public string? Hours { get; set; }
    public string? Address { get; set; }
    public string? MapsEmbed { get; set; }
    public string? IconConfig { get; set; }  // JSON
    public bool ShowTutors { get; set; }
    public string? ImagePath { get; set; }
    public string? ImageFilename { get; set; }
    public string? LocalImagePath { get; set; }
    public string? LocalImageFilename { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class FaqCategory
{
    public long Id { get; set; }
    public string Slug { get; set; } = "";
    public string Name { get; set; } = "";
    public int SortOrder { get; set; }
}

public class Faq
{
    public long Id { get; set; }
    public string Question { get; set; } = "";
    public string Answer { get; set; } = "";
    public string Category { get; set; } = "other";
    public int SortOrder { get; set; }
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
}

public class Nivelamento
{
    public long Id { get; set; }
    public string Title { get; set; } = "";
    public string CargaHoraria { get; set; } = "";
    public string Ementa { get; set; } = "";
    public string InstructorName { get; set; } = "";
    public string InstructorEmail { get; set; } = "";
    public DateOnly? RegistrationStart { get; set; }
    public DateOnly? RegistrationEnd { get; set; }
    public DateOnly? ClassesStart { get; set; }
    public string? EnrollmentUrl { get; set; }
    public string? CoverPath { get; set; }
    public string? CoverFilename { get; set; }
    public string? CertificatePath { get; set; }
    public string? CertificateFilename { get; set; }
    public string? InstructorPhotoPath { get; set; }
    public string? InstructorPhotoFilename { get; set; }
    public string? EditalPath { get; set; }
    public string? EditalFilename { get; set; }
    public int SortOrder { get; set; }
    public bool Active { get; set; } = true;
    public DateTime? CreatedAt { get; set; }
}

public class Tutor
{
    public long Id { get; set; }
    public string Name { get; set; } = "";
    public string? Email { get; set; }
    public string? AvaChatUrl { get; set; }
    public string? Schedule { get; set; }
    public string? Courses { get; set; }     // JSON array
    public string? Modalities { get; set; }  // JSON array
    public bool Active { get; set; } = true;
    public int SortOrder { get; set; }
    public string? PhotoPath { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
}

public class AuditLog
{
    public long Id { get; set; }
    public string EventType { get; set; } = "";
    public string Severity { get; set; } = "info";
    public string? User { get; set; }
    public string? Ip { get; set; }
    public string? UserAgent { get; set; }
    public string? Description { get; set; }
    public string? Context { get; set; }   // JSON
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

public class Meeting
{
    public long Id { get; set; }
    public string ZoomMeetingId { get; set; } = "";
    public string HostEmail { get; set; } = "";
    public string Topic { get; set; } = "";
    public string? Curso { get; set; }
    public string? Professor { get; set; }
    public bool Recurring { get; set; }
    public string? JoinUrl { get; set; }
    public string? StartUrl { get; set; }
    public DateTime ScheduledAt { get; set; }
    public DateTime? CreatedAt { get; set; }
    public DateTime? UpdatedAt { get; set; }
    public List<AlternativeHost> AlternativeHosts { get; set; } = new();
}

public class AlternativeHost
{
    public long Id { get; set; }
    public long MeetingId { get; set; }
    public string Email { get; set; } = "";
    public DateTime? CreatedAt { get; set; }
}
