using Microsoft.EntityFrameworkCore;
using Univag.Api.Data;

namespace Univag.Api.Services;

/// <summary>URLs públicas de arquivos enviados (equivalente a Storage::url do Laravel: /storage/{path}).</summary>
public static class StorageUrls
{
    public static string? Url(string? path) => string.IsNullOrWhiteSpace(path) ? null : "/storage/" + path.TrimStart('/');

    /// <summary>Mapa chave→URL de todas as imagens nomeadas (favicon, logo_nav, logo_footer, sobre_hero…).</summary>
    public static async Task<Dictionary<string, string>> NamedImagesAsync(AppDbContext db) =>
        (await db.SiteImages.AsNoTracking().Select(i => new { i.ImageKey, i.ImagePath }).ToListAsync())
        .ToDictionary(i => i.ImageKey, i => Url(i.ImagePath)!);

    /// <summary>Lista de strings salva como JSON array ou texto com um item por linha (cast StringList do Laravel).</summary>
    public static List<string> StringList(string? raw)
    {
        if (string.IsNullOrWhiteSpace(raw)) return [];
        IEnumerable<string> items;
        try
        {
            items = System.Text.Json.JsonSerializer.Deserialize<List<string>>(raw) ?? [];
        }
        catch (System.Text.Json.JsonException)
        {
            items = raw.Split(["\r\n", "\n", "\r"], StringSplitOptions.None);
        }
        return items.Select(s => (s ?? "").Trim()).Where(s => s.Length > 0).ToList();
    }
}
