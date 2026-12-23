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
    public DbSet<AvaTerm> AvaTerms => Set<AvaTerm>();
    public DbSet<AvaCourse> AvaCourses => Set<AvaCourse>();
    public DbSet<AvaOption> AvaOptions => Set<AvaOption>();
    public DbSet<AvaOffering> AvaOfferings => Set<AvaOffering>();
    public DbSet<AvaRecorded> AvaRecordeds => Set<AvaRecorded>();
    public DbSet<AvaRecordedSlot> AvaRecordedSlots => Set<AvaRecordedSlot>();
    public DbSet<AvaCourseControl> AvaCourseControls => Set<AvaCourseControl>();
    public DbSet<AvaTermDate> AvaTermDates => Set<AvaTermDate>();
    public DbSet<AvaOfferFormat> AvaOfferFormats => Set<AvaOfferFormat>();
    public DbSet<MatStatus> MatStatuses => Set<MatStatus>();
    public DbSet<MatCourse> MatCourses => Set<MatCourse>();
    public DbSet<MatPerson> MatPeople => Set<MatPerson>();
    public DbSet<MatDiscipline> MatDisciplines => Set<MatDiscipline>();
    public DbSet<MatContent> MatContents => Set<MatContent>();
    public DbSet<MatContentItem> MatContentItems => Set<MatContentItem>();
    public DbSet<MatAuthorContract> MatAuthorContracts => Set<MatAuthorContract>();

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

        // Sub-módulo Montagem AVA (tabelas ava_*).
        b.Entity<AvaTerm>(e => { e.ToTable("ava_terms"); e.Property(x => x.Name).HasMaxLength(20); e.HasIndex(x => x.Name).IsUnique(); });
        b.Entity<AvaCourse>(e => { e.ToTable("ava_courses"); e.Property(x => x.Code).HasMaxLength(20); e.Property(x => x.Name).HasMaxLength(150); e.Property(x => x.Area).HasMaxLength(80); e.HasIndex(x => x.Name).IsUnique(); });
        b.Entity<AvaOption>(e => { e.ToTable("ava_options"); e.Property(x => x.Kind).HasMaxLength(20); e.Property(x => x.Name).HasMaxLength(60); e.Property(x => x.Color).HasMaxLength(7); e.HasIndex(x => new { x.Kind, x.Name }).IsUnique(); });
        b.Entity<AvaOffering>(e =>
        {
            e.ToTable("ava_offerings");
            foreach (var n in new[] { "GroupLabel", "ClassType", "ClassLetter", "IntegratingCourse", "Source", "Status", "ContentStatus", "ScheduleReceived", "SchedulePdf", "RestrictDate", "FeedbackDate", "Visibility", "LinkGenerated", "LinkInAva", "LinkSent" })
                e.Property<string?>(n).HasMaxLength(60);
            e.Property(x => x.DisciplineName).HasMaxLength(250); e.Property(x => x.MoodleId).HasMaxLength(60);
            e.HasIndex(x => new { x.TermId, x.Phase });
            e.HasOne<AvaTerm>().WithMany().HasForeignKey(x => x.TermId).OnDelete(DeleteBehavior.Restrict);
            e.HasOne<AvaCourse>().WithMany().HasForeignKey(x => x.CourseId).OnDelete(DeleteBehavior.SetNull);
        });
        b.Entity<AvaRecorded>(e =>
        {
            e.ToTable("ava_recorded"); e.Property(x => x.DisciplineName).HasMaxLength(250); e.Property(x => x.CourseName).HasMaxLength(150); e.Property(x => x.MoodleId).HasMaxLength(60);
            e.HasIndex(x => new { x.TermId, x.Phase });
            e.HasOne<AvaTerm>().WithMany().HasForeignKey(x => x.TermId).OnDelete(DeleteBehavior.Restrict);
        });
        b.Entity<AvaRecordedSlot>(e =>
        {
            e.ToTable("ava_recorded_slots"); e.Property(x => x.WeekLabel).HasMaxLength(60); e.Property(x => x.Status).HasMaxLength(60);
            e.HasIndex(x => new { x.RecordedId, x.Slot }).IsUnique();
            e.HasOne<AvaRecorded>().WithMany().HasForeignKey(x => x.RecordedId).OnDelete(DeleteBehavior.Cascade);
        });
        b.Entity<AvaCourseControl>(e =>
        {
            e.ToTable("ava_course_controls");
            foreach (var n in new[] { "ContentsStatus", "OffersStatus", "SchedulesStatus", "Responsible" }) e.Property<string?>(n).HasMaxLength(80);
            e.HasIndex(x => new { x.TermId, x.Phase, x.CourseId }).IsUnique();
            e.HasOne<AvaTerm>().WithMany().HasForeignKey(x => x.TermId).OnDelete(DeleteBehavior.Restrict);
            e.HasOne<AvaCourse>().WithMany().HasForeignKey(x => x.CourseId).OnDelete(DeleteBehavior.Cascade);
        });
        b.Entity<AvaTermDate>(e => { e.ToTable("ava_term_dates"); e.Property(x => x.Modality).HasMaxLength(60); e.Property(x => x.Audience).HasMaxLength(60); e.HasOne<AvaTerm>().WithMany().HasForeignKey(x => x.TermId).OnDelete(DeleteBehavior.Cascade); });
        b.Entity<AvaOfferFormat>(e =>
        {
            e.ToTable("ava_offer_formats"); e.Property(x => x.CourseName).HasMaxLength(150);
            foreach (var n in new[] { "PresencialPremium", "PresencialNoturno", "Semipresencial", "EadAoVivo", "EadDigital" }) e.Property<string?>(n).HasMaxLength(60);
            e.HasOne<AvaTerm>().WithMany().HasForeignKey(x => x.TermId).OnDelete(DeleteBehavior.Cascade);
        });

        // Módulo Materiais (tabelas mat_*).
        b.Entity<MatStatus>(e => { e.ToTable("mat_statuses"); e.Property(x => x.Name).HasMaxLength(30); e.Property(x => x.Color).HasMaxLength(7); e.HasIndex(x => x.Name).IsUnique(); });
        b.Entity<MatCourse>(e => { e.ToTable("mat_courses"); e.Property(x => x.Name).HasMaxLength(150); e.HasIndex(x => x.Name).IsUnique(); });
        b.Entity<MatPerson>(e => { e.ToTable("mat_people"); e.Property(x => x.Name).HasMaxLength(190); e.Property(x => x.Role).HasMaxLength(20); e.Property(x => x.Cpf).HasMaxLength(20); e.Property(x => x.Email).HasMaxLength(190); e.HasIndex(x => x.Name); });
        b.Entity<MatDiscipline>(e =>
        {
            e.ToTable("mat_disciplines");
            e.Property(x => x.Name).HasMaxLength(200); e.Property(x => x.Phase).HasMaxLength(20); e.Property(x => x.Status).HasMaxLength(30); e.Property(x => x.DeadlineText).HasMaxLength(60);
            e.HasIndex(x => new { x.CourseId, x.Name }).IsUnique();
            e.HasOne<MatCourse>().WithMany().HasForeignKey(x => x.CourseId).OnDelete(DeleteBehavior.Restrict);
            e.HasOne<MatPerson>().WithMany().HasForeignKey(x => x.AuthorId).OnDelete(DeleteBehavior.SetNull);
            e.HasOne<MatPerson>().WithMany().HasForeignKey(x => x.DesignerId).OnDelete(DeleteBehavior.SetNull);
        });
        b.Entity<MatContent>(e =>
        {
            e.ToTable("mat_contents");
            e.Property(x => x.Title).HasMaxLength(300); e.Property(x => x.Phase).HasMaxLength(20); e.Property(x => x.Status).HasMaxLength(30); e.Property(x => x.DeadlineText).HasMaxLength(60);
            e.HasIndex(x => new { x.DisciplineId, x.Title }).IsUnique();
            e.HasOne<MatDiscipline>().WithMany().HasForeignKey(x => x.DisciplineId).OnDelete(DeleteBehavior.Cascade);
            e.HasOne<MatPerson>().WithMany().HasForeignKey(x => x.AuthorId).OnDelete(DeleteBehavior.SetNull);
        });
        b.Entity<MatContentItem>(e =>
        {
            e.ToTable("mat_content_items");
            e.Property(x => x.ItemType).HasMaxLength(40); e.Property(x => x.Status).HasMaxLength(30);
            e.HasIndex(x => new { x.ContentId, x.ItemType }).IsUnique();
            e.HasOne<MatContent>().WithMany().HasForeignKey(x => x.ContentId).OnDelete(DeleteBehavior.Cascade);
        });
        b.Entity<MatAuthorContract>(e =>
        {
            e.ToTable("mat_author_contracts");
            e.Property(x => x.DisciplineName).HasMaxLength(200); e.Property(x => x.CourseName).HasMaxLength(150);
            e.HasOne<MatPerson>().WithMany().HasForeignKey(x => x.PersonId).OnDelete(DeleteBehavior.Cascade);
        });

        b.Entity<ManualCategory>(e =>
        {
            e.ToTable("manual_categories");
            e.HasKey(x => x.CategoryKey);
            e.HasMany(x => x.Manuals).WithOne().HasForeignKey(m => m.Category).HasPrincipalKey(c => c.CategoryKey);
            e.HasMany(x => x.Videos).WithOne().HasForeignKey(v => v.Category).HasPrincipalKey(c => c.CategoryKey);
        });

        // Propriedades em PascalCase -> colunas snake_case (convenção do Laravel).
        foreach (var prop in b.Model.GetEntityTypes().SelectMany(t => t.GetProperties()))
            prop.SetColumnName(ToSnake(prop.Name));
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
