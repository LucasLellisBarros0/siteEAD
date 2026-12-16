namespace Univag.Api.Services;

public record StoredFile(string Path, string Filename, string Url);

/// <summary>
/// Uploads do admin. Só tipos conhecidos (conferidos pelos bytes iniciais, não só pela extensão) —
/// SVG/HTML no domínio do site seriam XSS armazenado.
/// </summary>
public class FileStore(IConfiguration config, IWebHostEnvironment env)
{
    public static readonly string[] Folders =
        ["modalities", "news", "contact-cards", "tutors", "nivelamento", "manuals", "site-content", "site-images", "slides", "avatars", "media/pages/images", "media/pages/docs"];

    private string Root => config["Storage:Root"] is { Length: > 0 } r ? r : Path.Combine(env.ContentRootPath, "storage");

    public async Task<(StoredFile? File, string? Error)> SaveAsync(IFormFile file, string folder, bool pdfOnly = false, bool allowPdf = false, int maxKb = 5120)
    {
        if (!Folders.Contains(folder)) return (null, "Pasta inválida.");
        if (file.Length == 0) return (null, "Nenhum arquivo enviado ou erro no upload.");
        if (file.Length > maxKb * 1024L) return (null, $"Arquivo muito grande. Máximo {maxKb / 1024} MB.");

        var head = new byte[12];
        await using (var s = file.OpenReadStream()) { _ = await s.ReadAsync(head); }
        var ext = Detect(head);
        if (ext is null || (ext == "pdf" && !(pdfOnly || allowPdf)) || (pdfOnly && ext != "pdf"))
            return (null, pdfOnly ? "Envie um arquivo PDF." : allowPdf ? "Formato não permitido. Use JPG, PNG, GIF, WEBP ou PDF." : "Envie uma imagem JPG, PNG, GIF ou WEBP.");

        var rel = $"{folder}/{Guid.NewGuid():N}.{ext}";
        var full = Path.Combine(Root, rel.Replace('/', Path.DirectorySeparatorChar));
        Directory.CreateDirectory(Path.GetDirectoryName(full)!);
        await using (var o = File.Create(full)) { await file.CopyToAsync(o); }
        return (new StoredFile(rel, Path.GetFileName(file.FileName), "/storage/" + rel), null);
    }

    public void Delete(params string?[] paths)
    {
        foreach (var p in paths.Where(p => !string.IsNullOrWhiteSpace(p)))
        {
            if (!IsSafe(p!)) continue;
            try { File.Delete(Path.Combine(Root, p!.Replace('/', Path.DirectorySeparatorChar))); } catch (IOException) { }
        }
    }

    /// <summary>Um caminho vindo do cliente só vale se for relativo, sem "..", e dentro de uma pasta de upload conhecida.</summary>
    public static bool IsSafe(string path) =>
        !path.Contains("..") && !path.StartsWith('/') && !path.Contains('\\') && Folders.Any(f => path.StartsWith(f + "/"));

    private static string? Detect(byte[] h) =>
        h[0] == 0xFF && h[1] == 0xD8 && h[2] == 0xFF ? "jpg" :
        h[0] == 0x89 && h[1] == 0x50 && h[2] == 0x4E && h[3] == 0x47 ? "png" :
        h[0] == 0x47 && h[1] == 0x49 && h[2] == 0x46 && h[3] == 0x38 ? "gif" :
        h[0] == 0x52 && h[1] == 0x49 && h[2] == 0x46 && h[3] == 0x46 && h[8] == 0x57 && h[9] == 0x45 && h[10] == 0x42 && h[11] == 0x50 ? "webp" :
        h[0] == 0x25 && h[1] == 0x50 && h[2] == 0x44 && h[3] == 0x46 ? "pdf" : null;
}
