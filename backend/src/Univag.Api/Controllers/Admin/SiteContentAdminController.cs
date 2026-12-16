using System.Text.Json;
using System.Text.Json.Nodes;
using System.Text.RegularExpressions;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;
using Univag.Api.Services;

namespace Univag.Api.Controllers.Admin;

/// <summary>Editor da home (identidade, menus/rodapé, seções, cookies) e código personalizado (só admin).</summary>
[ApiController, Authorize]
[Route("api/admin")]
public partial class SiteContentAdminController(AppDbContext db, SiteContentService content, AuditService audit) : ControllerBase
{
    // Banners, páginas, sobre e guia do AVA têm telas próprias e nunca são gravados aqui.
    private static readonly string[] Editable = ["site", "why_univag", "courses", "scholarships", "structure"];
    private static readonly string[] Networks = ["bi-instagram", "bi-facebook", "bi-youtube", "bi-linkedin", "bi-twitter-x", "bi-tiktok", "bi-whatsapp"];

    [GeneratedRegex("^#[0-9a-fA-F]{6}$")] private static partial Regex Hex();
    [GeneratedRegex("^(#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?|rgba?\\(\\s*[\\d.\\s,%]+\\))$")] private static partial Regex FilterColor();
    [GeneratedRegex("^[a-z0-9-]*$")] private static partial Regex Slug();
    [GeneratedRegex("^\\d{10,15}$")] private static partial Regex Phone();

    [HttpGet("site-content")]
    public async Task<IActionResult> Get()
    {
        var all = await content.AllAsync();
        var o = new JsonObject();
        foreach (var k in Editable) if (all[k] is { } n) o[k] = n.DeepClone();
        return Ok(new { content = o, images = await StorageUrls.NamedImagesAsync(db) });
    }

    private static string S(JsonNode? n) => n is JsonValue v && v.TryGetValue<string>(out var s) ? s.Trim() : "";
    private static bool Blank(JsonNode? row, params string[] fields) => fields.All(f => S((row as JsonObject)?[f]).Length == 0);

    private static JsonArray Rows(JsonNode? list, Func<JsonObject, bool> keep) =>
        new((list as JsonArray ?? []).OfType<JsonObject>().Where(keep).Select(r => (JsonNode)r.DeepClone()).ToArray());

    private static bool SafeUrlOrEmpty(string v) => v.Length == 0 || v.StartsWith('/') && !v.StartsWith("//") || Uri.TryCreate(v, UriKind.Absolute, out var u) && u.Scheme is "http" or "https";

    [HttpPut("site-content")]
    public async Task<IActionResult> Save([FromBody] JsonObject body)
    {
        var errors = new Dictionary<string, string>();
        var edited = new JsonObject();
        foreach (var k in Editable) if (body[k] is JsonObject sec) edited[k] = sec.DeepClone();
        if (edited["site"] is not JsonObject site) return UnprocessableEntity(new { errors = new { site = "Dados do site ausentes." } });

        // Linhas totalmente em branco são descartadas (como no legado), em vez de impedir o salvamento.
        site["footer_columns"] = new JsonArray((site["footer_columns"] as JsonArray ?? []).OfType<JsonObject>().Select(c =>
        {
            var links = Rows(c["links"], l => !Blank(l, "label"));
            var col = (JsonObject)c.DeepClone(); col["links"] = links; return col;
        }).Where(c => !Blank(c, "title")).Select(c => (JsonNode)c).ToArray());
        site["top_links"] = Rows(site["top_links"], r => !Blank(r, "label", "url"));
        site["main_menu"] = Rows(site["main_menu"], r => !Blank(r, "label", "url"));
        site["footer_ctas"] = Rows(site["footer_ctas"], r => !Blank(r, "label", "url"));
        site["addresses"] = Rows(site["addresses"], r => !Blank(r, "title", "description"));
        site["social_links"] = Rows(site["social_links"], r => !Blank(r, "url", "label"));

        if (S(site["site_name"]).Length is 0 or > 255) errors["site.site_name"] = "O campo nome do site é obrigatório (até 255 caracteres).";
        if (S(site["logo_text"]).Length is 0 or > 255) errors["site.logo_text"] = "O campo texto do logo é obrigatório (até 255 caracteres).";
        if (S(site["copyright"]).Length > 255) errors["site.copyright"] = "O copyright deve ter no máximo 255 caracteres.";
        var color = (string key, string v) => { if (v.Length > 0 && !Hex().IsMatch(v)) errors[key] = "Use uma cor no formato #RRGGBB."; };
        color("site.campus_cta_color", S(site["campus_cta_color"]));
        if (S(site["emec_qr_url"]) is { Length: > 0 } emec && (!SafeUrlOrEmpty(emec) || emec.StartsWith('/'))) errors["site.emec_qr_url"] = "Informe uma URL http(s) válida.";

        var wa = site["whatsapp_button"] as JsonObject ?? [];
        if (S(wa["phone"]) is { Length: > 0 } ph && !Phone().IsMatch(ph)) errors["site.whatsapp_button.phone"] = "Use só dígitos com DDI e DDD, ex.: 5565999998888.";
        wa["enabled"] = wa["enabled"] is JsonValue ev && ev.TryGetValue<bool>(out var en) && en;
        if (!Hex().IsMatch(S(wa["color"]))) wa["color"] = "#25D366";
        if (!Regex.IsMatch(S(wa["icon"]), "^[a-z0-9-]+$")) wa["icon"] = "whatsapp";
        site["whatsapp_button"] = wa;

        var cb = site["cookie_banner"] as JsonObject ?? [];
        cb["enabled"] = cb["enabled"] is JsonValue cv && cv.TryGetValue<bool>(out var ce) && ce;
        if (S(cb["text"]).Length > 2000) errors["site.cookie_banner.text"] = "O texto deve ter no máximo 2000 caracteres.";
        if (!SafeUrlOrEmpty(S(cb["policy_url"]))) errors["site.cookie_banner.policy_url"] = "Informe uma URL http(s) ou /caminho.";
        site["cookie_banner"] = cb;

        var i = 0;
        foreach (var c in site["footer_columns"]!.AsArray().OfType<JsonObject>()) { color($"site.footer_columns.{i}.title_color", S(c["title_color"])); i++; }
        i = 0;
        foreach (var r in site["social_links"]!.AsArray().OfType<JsonObject>())
        {
            if (!Networks.Contains(S(r["icon"]))) errors[$"site.social_links.{i}.icon"] = "Rede social inválida.";
            color($"site.social_links.{i}.color", S(r["color"]));
            if (S(r["url"]) is { Length: > 0 } u && (!SafeUrlOrEmpty(u) || u.StartsWith('/'))) errors[$"site.social_links.{i}.url"] = "Informe uma URL http(s) válida.";
            i++;
        }
        i = 0;
        foreach (var r in site["main_menu"]!.AsArray().OfType<JsonObject>()) { if (S(r["label"]).Length == 0) errors[$"site.main_menu.{i}.label"] = "O texto do menu é obrigatório."; i++; }

        foreach (var (section, listKey, titleKey, label) in new[] { ("why_univag", "cards", "title", "título do card"), ("courses", "items", "title", "título do curso"), ("scholarships", "items", "label", "nome da bolsa") })
        {
            if (edited[section] is not JsonObject sec) continue;
            i = 0;
            foreach (var row in (sec[listKey] as JsonArray ?? []).OfType<JsonObject>())
            {
                var path = $"{section}.{listKey}.{i}";
                if (S(row[titleKey]).Length is 0 or > 255) errors[$"{path}.{titleKey}"] = $"O campo {label} é obrigatório (até 255 caracteres).";
                if (S(row["image"]) is { Length: > 0 } im && !SafeUrlOrEmpty(im)) errors[$"{path}.image"] = "Imagem inválida.";
                if (section == "why_univag")
                {
                    if (!Slug().IsMatch(S(row["slug"]))) errors[$"{path}.slug"] = "Use só letras minúsculas, números e hífen.";
                    if (S(row["filter_color"]) is { Length: > 0 } fc && !FilterColor().IsMatch(fc)) errors[$"{path}.filter_color"] = "Use uma cor como #0d1266, #0d126680 ou rgba(13,18,102,.6).";
                }
                if (section == "courses")
                {
                    // Tags chegam como texto (uma por linha) ou lista.
                    var tags = row["tags"] is JsonArray ta ? ta.Select(S) : S(row["tags"]).Split(["\r\n", "\n", "\r"], StringSplitOptions.None).Select(t => t.Trim());
                    row["tags"] = new JsonArray(tags.Where(t => t.Length > 0).Select(t => (JsonNode)JsonValue.Create(t)!).ToArray());
                }
                i++;
            }
        }
        if (edited["scholarships"] is JsonObject sch) sch["enabled"] = sch["enabled"] is JsonValue sv && sv.TryGetValue<bool>(out var se) && se;
        if (errors.Count > 0) return UnprocessableEntity(new { errors });

        // Funde no documento completo: o que não é editável aqui continua intocado.
        var all = await content.AllAsync();
        foreach (var (k, v) in edited) all[k] = v!.DeepClone();
        await content.SaveAsync(all);
        await audit.LogAsync("content_updated", "Conteúdo da home atualizado");
        return await Get();
    }

    // ── Código personalizado (só admin: roda em todas as páginas do site) ─

    [Authorize(Roles = "admin")]
    [HttpGet("custom-code")]
    public async Task<IActionResult> GetCode()
    {
        async Task<string> V(string k) => await db.SiteSettings.AsNoTracking().Where(s => s.Key == k).Select(s => s.Value).FirstOrDefaultAsync() ?? "";
        return Ok(new { head = await V("custom_head_html"), body = await V("custom_body_html"), scss = await V("custom_scss") });
    }

    [Authorize(Roles = "admin")]
    [HttpPut("custom-code")]
    public async Task<IActionResult> SaveCode([FromBody] JsonElement json)
    {
        var b = new Body(json);
        var scss = b.Str("scss") ?? "";
        if (scss.Trim().Length > 0)
        {
            try { SharpScss.Scss.ConvertToCss(scss); }
            catch (SharpScss.ScssException e) { return UnprocessableEntity(new { errors = new { scss = "Erro de sintaxe no SCSS: " + e.Message } }); }
        }
        foreach (var (key, value) in new[] { ("custom_head_html", b.Str("head") ?? ""), ("custom_body_html", b.Str("body") ?? ""), ("custom_scss", scss) })
        {
            var row = await db.SiteSettings.FirstOrDefaultAsync(s => s.Key == key);
            if (row is null) db.SiteSettings.Add(new SiteSetting { Key = key, Value = value, CreatedAt = DateTime.UtcNow, UpdatedAt = DateTime.UtcNow });
            else { row.Value = value; row.UpdatedAt = DateTime.UtcNow; }
        }
        await db.SaveChangesAsync();
        await audit.LogAsync("custom_code_updated", "Código personalizado (head/body/SCSS) alterado", "warning");
        return NoContent();
    }
}
