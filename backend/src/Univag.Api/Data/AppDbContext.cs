using System.Text;
using Microsoft.EntityFrameworkCore;

namespace Univag.Api.Data;

public class AppDbContext(DbContextOptions<AppDbContext> options) : DbContext(options)
{
    public DbSet<User> Users => Set<User>();
    public DbSet<PasswordResetToken> PasswordResetTokens => Set<PasswordResetToken>();
    public DbSet<SiteSetting> SiteSettings => Set<SiteSetting>();
    public DbSet<SiteImage> SiteImages => Set<SiteImage>();
    public DbSet<ManualCategory> ManualCategories => Set<ManualCategory>();
    public DbSet<ManualPageConfig> ManualPageConfigs => Set<ManualPageConfig>();
    public DbSet<Manual> Manuals => Set<Manual>();
    public DbSet<ManualVideo> ManualVideos => Set<ManualVideo>();
    public DbSet<Modality> Modalities => Set<Modality>();
    public DbSet<News> News => Set<News>();
    public DbSet<CalendarCategory> CalendarCategories => Set<CalendarCategory>();
    public DbSet<CalendarEvent> CalendarEvents => Set<CalendarEvent>();
    public DbSet<ContactCard> ContactCards => Set<ContactCard>();
    public DbSet<FaqCategory> FaqCategories => Set<FaqCategory>();
    public DbSet<Faq> Faqs => Set<Faq>();
    public DbSet<Nivelamento> Nivelamentos => Set<Nivelamento>();
    public DbSet<Tutor> Tutors => Set<Tutor>();
    public DbSet<Meeting> Meetings => Set<Meeting>();
    public DbSet<AlternativeHost> AlternativeHosts => Set<AlternativeHost>();
    public DbSet<AuditLog> AuditLogs => Set<AuditLog>();

    protected override void OnModelCreating(ModelBuilder b)
    {
        b.Entity<User>().ToTable("users");
        b.Entity<PasswordResetToken>().ToTable("password_reset_tokens").HasKey(e => e.Email);
        b.Entity<SiteSetting>().ToTable("site_settings").HasKey(e => e.Key);
        b.Entity<SiteImage>().ToTable("site_images").HasKey(e => e.ImageKey);
        b.Entity<ManualPageConfig>().ToTable("manual_page_configs").HasKey(e => e.ConfigKey);
        b.Entity<Manual>().ToTable("manuals");
        b.Entity<ManualVideo>().ToTable("manual_videos");
        b.Entity<Modality>().ToTable("modalities");
        b.Entity<News>().ToTable("news");
        b.Entity<CalendarCategory>().ToTable("calendar_categories");
        b.Entity<CalendarEvent>().ToTable("calendar_events");
        b.Entity<ContactCard>().ToTable("contact_cards");
        b.Entity<FaqCategory>().ToTable("faq_categories");
        b.Entity<Faq>().ToTable("faqs");
        b.Entity<Nivelamento>().ToTable("nivelamento");
        b.Entity<Tutor>().ToTable("tutors");
        b.Entity<Meeting>(e =>
        {
            e.ToTable("meetings");
            e.HasIndex(m => m.ZoomMeetingId).IsUnique();
            e.HasMany(m => m.AlternativeHosts).WithOne().HasForeignKey(a => a.MeetingId).OnDelete(DeleteBehavior.Cascade);
        });
        b.Entity<AlternativeHost>().ToTable("alternative_hosts");
        b.Entity<AuditLog>().ToTable("audit_log");

        b.Entity<ManualCategory>(e =>
        {
            e.ToTable("manual_categories");
            e.HasKey(x => x.CategoryKey);
            e.HasMany(x => x.Manuals).WithOne().HasForeignKey(m => m.Category).HasPrincipalKey(c => c.CategoryKey);
            e.HasMany(x => x.Videos).WithOne().HasForeignKey(v => v.Category).HasPrincipalKey(c => c.CategoryKey);
        });

        // Propriedades em PascalCase -> colunas snake_case (convenção do Laravel).
        foreach (var prop in b.Model.GetEntityTypes().SelectMany(t => t.GetProperties()))
            prop.SetColumnName(ToSnake(prop.Name).Replace("ui_color2", "ui_color_2"));
    }

    public static string ToSnake(string name)
    {
        var sb = new StringBuilder();
        for (var i = 0; i < name.Length; i++)
        {
            if (char.IsUpper(name[i]) && i > 0) sb.Append('_');
            sb.Append(char.ToLowerInvariant(name[i]));
        }
        return sb.ToString();
    }
}
