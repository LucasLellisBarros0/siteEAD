using System.Text.Json;
using System.Text.Json.Nodes;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.Caching.Memory;
using Univag.Api.Data;

namespace Univag.Api.Services;

/// <summary>
/// Conteúdo do site (JSON "main_content" em site_settings) mesclado sobre os defaults.
/// Port de EloquentSiteContentRepository: listas são substituídas por inteiro,
/// objetos são mesclados recursivamente, e o mapa raiz "pages" também é substituído.
/// </summary>
public class SiteContentService(AppDbContext db, IMemoryCache cache)
{
    public const string CacheKey = "site-content:main";
    private const string StoreKey = "main_content";
    private static readonly string[] ReplacedMaps = ["pages"];
    private static readonly Lazy<JsonObject> Defaults = new(() =>
        JsonNode.Parse(File.ReadAllText(Path.Combine(AppContext.BaseDirectory, "Content", "site-defaults.json")))!.AsObject());

    public async Task<JsonObject> AllAsync()
    {
        if (cache.TryGetValue(CacheKey, out JsonObject? hit) && hit is not null) return hit;

        var row = await db.SiteSettings.AsNoTracking().FirstOrDefaultAsync(s => s.Key == StoreKey);
        JsonObject? stored = null;
        if (row is not null)
        {
            try { stored = JsonNode.Parse(row.Value) as JsonObject; } catch (JsonException) { /* JSON inválido: usa defaults */ }
        }
        var merged = (JsonObject)Defaults.Value.DeepClone();
        if (stored is { Count: > 0 }) Merge(merged, stored, root: true);
        cache.Set(CacheKey, merged);
        return merged;
    }

    public async Task<JsonNode?> GetAsync(string path)
    {
        JsonNode? node = await AllAsync();
        foreach (var part in path.Split('.'))
        {
            node = node is JsonObject o && o.TryGetPropertyValue(part, out var next) ? next : null;
            if (node is null) return null;
        }
        return node;
    }

    public async Task<string> GetStringAsync(string path, string fallback = "")
    {
        var n = await GetAsync(path);
        return n is JsonValue v && v.TryGetValue<string>(out var s) ? s : fallback;
    }

    public async Task<bool> GetBoolAsync(string path, bool fallback)
    {
        var n = await GetAsync(path);
        if (n is JsonValue v)
        {
            if (v.TryGetValue<bool>(out var b)) return b;
            if (v.TryGetValue<string>(out var s) && bool.TryParse(s, out var p)) return p;
            if (v.TryGetValue<int>(out var i)) return i != 0;
        }
        return fallback;
    }

    public void Invalidate() => cache.Remove(CacheKey);

    /// <summary>Grava um valor por caminho pontuado (ex.: "site.contact_form.title") e persiste o conteúdo mesclado, como o Laravel.</summary>
    public async Task SetAsync(string path, JsonNode? value)
    {
        var all = (JsonObject)(await AllAsync()).DeepClone();
        var parts = path.Split('.');
        var node = all;
        foreach (var p in parts[..^1])
        {
            if (node[p] is not JsonObject child) { child = new JsonObject(); node[p] = child; }
            node = child;
        }
        node[parts[^1]] = value?.DeepClone();
        await SaveAsync(all);
    }

    public async Task SaveAsync(JsonObject all)
    {
        var json = all.ToJsonString(new JsonSerializerOptions { Encoder = System.Text.Encodings.Web.JavaScriptEncoder.UnsafeRelaxedJsonEscaping });
        var row = await db.SiteSettings.FirstOrDefaultAsync(s => s.Key == StoreKey);
        if (row is null) db.SiteSettings.Add(new SiteSetting { Key = StoreKey, Value = json, CreatedAt = DateTime.UtcNow, UpdatedAt = DateTime.UtcNow });
        else { row.Value = json; row.UpdatedAt = DateTime.UtcNow; }
        await db.SaveChangesAsync();
        Invalidate();
    }

    private static void Merge(JsonObject target, JsonObject stored, bool root)
    {
        foreach (var (key, value) in stored.ToList())
        {
            var replace = root && ReplacedMaps.Contains(key);
            if (!replace && value is JsonObject so && target[key] is JsonObject to)
            {
                Merge(to, so, false);
            }
            else
            {
                target[key] = value?.DeepClone();
            }
        }
    }
}
