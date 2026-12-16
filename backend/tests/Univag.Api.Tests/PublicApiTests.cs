using System.Net;
using System.Net.Http.Json;
using System.Text.Json;
using Univag.Api.Data;

namespace Univag.Api.Tests;

public class PublicApiTests : IClassFixture<ApiFactory>
{
    private readonly ApiFactory _f;
    private readonly HttpClient _c;

    public PublicApiTests(ApiFactory f)
    {
        _f = f;
        f.Seed(db =>
        {
            if (db.Users.Any()) return;
            db.Users.Add(new User
            {
                Username = "admin", Name = "Admin", Role = "admin",
                // hash gerado pelo Laravel (prefixo $2y$) para a senha "secret123"
                Password = "$2y$10$" + BCrypt.Net.BCrypt.HashPassword("secret123", 10)[7..],
            });
            db.Users.Add(new User { Username = "off", Password = BCrypt.Net.BCrypt.HashPassword("x"), Active = false });
            db.Modalities.AddRange(
                new Modality { Title = "B", SortOrder = 2, ImagePath = "m/b.jpg" },
                new Modality { Title = "A", SortOrder = 1 },
                new Modality { Title = "Inativa", Active = false });
            db.News.AddRange(
                new News { Title = "Destaque", Featured = true, PublishedAt = new DateOnly(2026, 1, 1), ContentHtml = "<p>Texto</p>" },
                new News { Title = "Com link", PublishedAt = new DateOnly(2026, 2, 1), Url = "https://x.com" },
                new News { Title = "Sem nada", PublishedAt = new DateOnly(2026, 3, 1), ContentHtml = "<p> </p>" },
                new News { Title = "Oculta", PublishedAt = new DateOnly(2026, 3, 1), Active = false });
            db.CalendarCategories.Add(new CalendarCategory { Slug = "prova", Name = "Provas", ColorPrimary = "#ff0000" });
            db.CalendarEvents.AddRange(
                new CalendarEvent { Title = "P1", DateStart = new DateOnly(2026, 5, 10), Category = "prova" },
                new CalendarEvent { Title = "Férias", DateStart = new DateOnly(2026, 7, 1), DateEnd = new DateOnly(2026, 7, 15), Category = "inexistente" },
                new CalendarEvent { Title = "Off", DateStart = new DateOnly(2026, 1, 1), Active = false });
            db.FaqCategories.Add(new FaqCategory { Slug = "geral", Name = "Geral" });
            db.Faqs.AddRange(
                new Faq { Question = "Q1", Answer = "A1", Category = "geral" },
                new Faq { Question = "Órfã", Answer = "A2", Category = "removida" });
            db.ContactCards.Add(new ContactCard
            {
                Title = "Secretaria", Phones = "[\"(65) 1\",\" \"]", Emails = "a@b.com\nc@d.com",
                MapsEmbed = "https://evil.example/x", IconConfig = "{\"phone\":{\"icon\":\"bi-x\",\"color\":\"#123456\"}}",
            });
            db.SiteImages.Add(new SiteImage { ImageKey = "logo_nav", ImagePath = "site-images/l.png" });
            db.SiteSettings.Add(new SiteSetting
            {
                Key = "main_content",
                Value = JsonSerializer.Serialize(new
                {
                    site = new { site_name = "Meu Site", main_menu = new[] { new { label = "Só um", url = "/x" } } },
                    pages = new { teste = new { title = "Teste", bg_color = "zzz", content_html = "<p>oi</p>" } },
                }),
            });
        });
        _c = f.CreateClient();
    }

    private async Task<JsonElement> Get(string url)
    {
        var r = await _c.GetAsync(url);
        r.EnsureSuccessStatusCode();
        return await r.Content.ReadFromJsonAsync<JsonElement>();
    }

    [Fact]
    public async Task Site_merges_stored_content_over_defaults_and_replaces_lists()
    {
        var j = await Get("/api/site");
        var site = j.GetProperty("site");
        Assert.Equal("Meu Site", site.GetProperty("site_name").GetString());
        Assert.Equal("UNIVAG", site.GetProperty("logo_text").GetString());           // default preservado
        Assert.Equal(1, site.GetProperty("main_menu").GetArrayLength());              // lista substituída
        Assert.Equal("/storage/site-images/l.png", j.GetProperty("images").GetProperty("logo_nav").GetString());
    }

    [Fact]
    public async Task Home_returns_active_modalities_in_order_and_news_split()
    {
        var j = await Get("/api/home");
        var mods = j.GetProperty("modalities").EnumerateArray().Select(m => m.GetProperty("title").GetString()).ToList();
        Assert.Equal(["A", "B"], mods);
        Assert.Equal("Destaque", j.GetProperty("newsFeatured").GetProperty("title").GetString());
        var regular = j.GetProperty("newsRegular").EnumerateArray().ToList();
        Assert.Equal(2, regular.Count);
        Assert.Equal("https://x.com", regular.First(n => n.GetProperty("title").GetString() == "Com link").GetProperty("link").GetString());
        Assert.Equal(JsonValueKind.Null, regular.First(n => n.GetProperty("title").GetString() == "Sem nada").GetProperty("link").ValueKind);
        Assert.Equal(2, j.GetProperty("heroSlides").GetArrayLength());
    }

    [Fact]
    public async Task News_detail_hides_inactive()
    {
        var home = await Get("/api/home");
        var id = home.GetProperty("newsFeatured").GetProperty("id").GetInt64();
        Assert.Equal("Destaque", (await Get($"/api/news/{id}")).GetProperty("title").GetString());
        Assert.Equal(HttpStatusCode.NotFound, (await _c.GetAsync("/api/news/9999")).StatusCode);
    }

    [Fact]
    public async Task Calendar_lists_only_active_events_with_exclusive_range_data()
    {
        var j = await Get("/api/calendar");
        var ev = j.GetProperty("events").EnumerateArray().ToList();
        Assert.Equal(2, ev.Count);
        var ferias = ev.First(e => e.GetProperty("title").GetString() == "Férias");
        Assert.Equal("2026-07-15", ferias.GetProperty("end").GetString());
        Assert.Equal("2026-05-10", ev[0].GetProperty("end").GetString()); // sem fim → mesmo dia
    }

    [Fact]
    public async Task Faq_moves_orphan_questions_to_other()
    {
        var j = await Get("/api/faq");
        var slugs = j.GetProperty("categories").EnumerateArray().Select(c => c.GetProperty("slug").GetString()).ToList();
        Assert.Contains("geral", slugs);
        Assert.Contains("other", slugs);
        Assert.Equal("other", j.GetProperty("faqs").EnumerateArray().First(f => f.GetProperty("question").GetString() == "Órfã").GetProperty("category").GetString());
    }

    [Fact]
    public async Task Contact_cards_sanitize_lists_maps_and_icon_config()
    {
        var card = (await Get("/api/contact")).GetProperty("cards")[0];
        Assert.Equal(["(65) 1"], card.GetProperty("phones").EnumerateArray().Select(x => x.GetString()).ToList());
        Assert.Equal(2, card.GetProperty("emails").GetArrayLength());
        Assert.Equal(JsonValueKind.Null, card.GetProperty("mapsEmbed").ValueKind);   // só Google Maps
        var phone = card.GetProperty("sections").GetProperty("phone");
        Assert.Equal("bi-x", phone.GetProperty("icon").GetString());
        Assert.Equal("bi-clock-fill", card.GetProperty("sections").GetProperty("hours").GetProperty("icon").GetString());
    }

    [Fact]
    public async Task Contact_form_validates_and_sends()
    {
        var bad = await _c.PostAsJsonAsync("/api/contact", new { name = "", email = "nope", topic = "", message = "" });
        Assert.Equal(HttpStatusCode.UnprocessableEntity, bad.StatusCode);
        var errors = (await bad.Content.ReadFromJsonAsync<JsonElement>()).GetProperty("errors");
        Assert.True(errors.TryGetProperty("email", out _) && errors.TryGetProperty("name", out _));

        var ok = await _c.PostAsJsonAsync("/api/contact", new { name = "Ana", email = "ana@x.com", topic = "Dúvida", message = "Olá" });
        Assert.Equal(HttpStatusCode.OK, ok.StatusCode);
        Assert.Contains(_f.Mailer.Sent, s => s.Msg.Email == "ana@x.com");
    }

    [Fact]
    public async Task Page_serves_stored_pages_validates_color_and_404s()
    {
        var p = await Get("/api/pages/teste");
        Assert.Equal("#ffffff", p.GetProperty("bgColor").GetString());
        Assert.Equal("<p>oi</p>", p.GetProperty("contentHtml").GetString());
        Assert.Equal(HttpStatusCode.NotFound, (await _c.GetAsync("/api/pages/campus")).StatusCode); // mapa 'pages' substituído
        Assert.Equal(HttpStatusCode.NotFound, (await _c.GetAsync("/api/pages/Bad_Slug")).StatusCode);
    }

    [Fact]
    public async Task Login_accepts_laravel_bcrypt_hash_and_me_requires_token()
    {
        Assert.Equal(HttpStatusCode.Unauthorized, (await _c.GetAsync("/api/auth/me")).StatusCode);
        Assert.Equal(HttpStatusCode.Unauthorized, (await _c.PostAsJsonAsync("/api/auth/login", new { username = "admin", password = "errada" })).StatusCode);
        Assert.Equal(HttpStatusCode.Unauthorized, (await _c.PostAsJsonAsync("/api/auth/login", new { username = "off", password = "x" })).StatusCode);

        var r = await _c.PostAsJsonAsync("/api/auth/login", new { username = "admin", password = "secret123" });
        Assert.Equal(HttpStatusCode.OK, r.StatusCode);
        var token = (await r.Content.ReadFromJsonAsync<JsonElement>()).GetProperty("token").GetString()!;

        var req = new HttpRequestMessage(HttpMethod.Get, "/api/auth/me");
        req.Headers.Authorization = new("Bearer", token);
        var me = await _c.SendAsync(req);
        Assert.Equal(HttpStatusCode.OK, me.StatusCode);
        Assert.Equal("admin", (await me.Content.ReadFromJsonAsync<JsonElement>()).GetProperty("username").GetString());
    }

    [Fact]
    public async Task Custom_style_is_empty_css_without_scss()
    {
        var r = await _c.GetAsync("/custom-style");
        Assert.Equal("text/css", r.Content.Headers.ContentType!.MediaType);
        Assert.Equal("", await r.Content.ReadAsStringAsync());
    }
}
