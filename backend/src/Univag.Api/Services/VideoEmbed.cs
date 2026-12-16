using System.Text.RegularExpressions;

namespace Univag.Api.Services;

/// <summary>Port de VideoEmbed (PHP): URL de incorporação do YouTube/Vimeo e miniatura. Só esses hosts são aceitos.</summary>
public static partial class VideoEmbed
{
    public static string? Url(string? url)
    {
        var t = (url ?? "").Trim();
        if (t.Length == 0) return null;
        if (YouTubeWatch().Match(t) is { Success: true } m1) return "https://www.youtube.com/embed/" + m1.Groups[1].Value;
        if (YouTubeEmbed().Match(t) is { Success: true } m2) return "https://www.youtube.com/embed/" + m2.Groups[1].Value;
        if (Vimeo().Match(t) is { Success: true } m3) return "https://player.vimeo.com/video/" + m3.Groups[1].Value;
        return null;
    }

    /// <summary>YouTube serve a miniatura em URL previsível; Vimeo exigiria oEmbed (sem miniatura).</summary>
    public static string? Thumbnail(string? url)
    {
        var t = (url ?? "").Trim();
        return YouTubeAny().Match(t) is { Success: true } m ? $"https://img.youtube.com/vi/{m.Groups[1].Value}/hqdefault.jpg" : null;
    }

    [GeneratedRegex(@"(?:youtube\.com/watch\?(?:.*&)?v=|youtu\.be/)([A-Za-z0-9_-]{5,20})")] private static partial Regex YouTubeWatch();
    [GeneratedRegex(@"youtube\.com/embed/([A-Za-z0-9_-]{5,20})")] private static partial Regex YouTubeEmbed();
    [GeneratedRegex(@"vimeo\.com/(?:video/)?(\d{5,12})")] private static partial Regex Vimeo();
    [GeneratedRegex(@"(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/)|youtu\.be/)([A-Za-z0-9_-]{5,20})")] private static partial Regex YouTubeAny();
}
