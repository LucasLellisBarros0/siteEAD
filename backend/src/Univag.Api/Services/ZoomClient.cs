using System.Globalization;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text;
using System.Text.Json;
using System.Text.Json.Nodes;
using System.Text.RegularExpressions;
using Microsoft.Extensions.Caching.Memory;

namespace Univag.Api.Services;

public class ZoomApiException(string message, int status = 0) : Exception(message)
{
    public int Status { get; } = status;
}

/// <summary>Cliente Server-to-Server OAuth da API do Zoom (porta do ZoomClient.php).</summary>
public class ZoomClient(HttpClient http, IConfiguration config, IMemoryCache cache)
{
    private string? AccountId => config["Zoom:AccountId"];
    private string? ClientId => config["Zoom:ClientId"];
    private string? ClientSecret => config["Zoom:ClientSecret"];
    private string Api => (config["Zoom:ApiBase"] is { Length: > 0 } a ? a : "https://api.zoom.us/v2").TrimEnd('/');
    private string TokenUrl => config["Zoom:TokenUrl"] is { Length: > 0 } t ? t : "https://zoom.us/oauth/token";

    public bool IsConfigured => !string.IsNullOrEmpty(AccountId) && !string.IsNullOrEmpty(ClientId) && !string.IsNullOrEmpty(ClientSecret);

    private async Task<string> TokenAsync()
    {
        if (!IsConfigured) throw new ZoomApiException("Credenciais Zoom ausentes. Configure Zoom__AccountId, Zoom__ClientId e Zoom__ClientSecret.");
        var key = "zoom:token:" + AccountId;
        if (cache.TryGetValue(key, out string? cached) && cached is not null) return cached;

        using var req = new HttpRequestMessage(HttpMethod.Post, TokenUrl)
        {
            Content = new FormUrlEncodedContent(new Dictionary<string, string> { ["grant_type"] = "account_credentials", ["account_id"] = AccountId! }),
        };
        req.Headers.Authorization = new AuthenticationHeaderValue("Basic", Convert.ToBase64String(Encoding.UTF8.GetBytes($"{ClientId}:{ClientSecret}")));
        using var res = await http.SendAsync(req);
        if (!res.IsSuccessStatusCode) throw new ZoomApiException($"Falha na autenticação Zoom (HTTP {(int)res.StatusCode}): {await Message(res)}", (int)res.StatusCode);
        var token = (await res.Content.ReadFromJsonAsync<JsonObject>())?["access_token"]?.GetValue<string>() ?? throw new ZoomApiException("Resposta de autenticação do Zoom sem token.");
        cache.Set(key, token, TimeSpan.FromSeconds(3500));
        return token;
    }

    private static async Task<string> Message(HttpResponseMessage r)
    {
        var body = await r.Content.ReadAsStringAsync();
        try
        {
            var o = JsonNode.Parse(body);
            return o?["message"]?.ToString() ?? o?["reason"]?.ToString() ?? body[..Math.Min(300, body.Length)];
        }
        catch (JsonException) { return body[..Math.Min(300, body.Length)]; }
    }

    /// <summary>Repete em HTTP 429 (até 3 tentativas), como o loop do zoom_api.py.</summary>
    private async Task<JsonNode?> SendAsync(HttpMethod method, string path, object? body = null, Dictionary<string, string>? query = null)
    {
        for (var attempt = 1; attempt <= 3; attempt++)
        {
            var url = Api + path + (query is { Count: > 0 } ? "?" + string.Join("&", query.Select(kv => $"{kv.Key}={Uri.EscapeDataString(kv.Value)}")) : "");
            using var req = new HttpRequestMessage(method, url);
            req.Headers.Authorization = new AuthenticationHeaderValue("Bearer", await TokenAsync());
            if (body is not null) req.Content = JsonContent.Create(body);
            using var res = await http.SendAsync(req);
            if ((int)res.StatusCode == 429 && attempt < 3)
            {
                var wait = res.Headers.RetryAfter?.Delta?.TotalSeconds ?? 2 * attempt;
                await Task.Delay(TimeSpan.FromSeconds(Math.Min(wait, 30)));
                continue;
            }
            if (!res.IsSuccessStatusCode) throw new ZoomApiException($"HTTP {(int)res.StatusCode}: {await Message(res)}", (int)res.StatusCode);
            var text = await res.Content.ReadAsStringAsync();
            return text.Length == 0 ? null : JsonNode.Parse(text);
        }
        throw new ZoomApiException("Falha ao chamar a API Zoom após múltiplas tentativas (rate limit).");
    }

    public async Task<JsonNode> CreateMeetingAsync(string userEmail, string topic, bool recurring, IReadOnlyList<string>? alternativeHosts, string? agenda)
    {
        var settings = new JsonObject
        {
            ["host_video"] = false, ["participant_video"] = false, ["join_before_host"] = false, ["mute_upon_entry"] = true,
            ["waiting_room"] = false, ["meeting_authentication"] = false, ["auto_recording"] = "cloud",
        };
        if (alternativeHosts is { Count: > 0 }) settings["alternative_hosts"] = string.Join(",", alternativeHosts);
        var body = new JsonObject { ["topic"] = topic, ["type"] = recurring ? 3 : 1, ["password"] = "", ["settings"] = settings };
        if (!string.IsNullOrEmpty(agenda)) body["agenda"] = agenda;
        return await SendAsync(HttpMethod.Post, $"/users/{Uri.EscapeDataString(userEmail)}/meetings", body) ?? throw new ZoomApiException("Resposta vazia do Zoom.");
    }

    public Task UpdateAlternativeHostsAsync(string meetingId, IEnumerable<string> hosts) =>
        SendAsync(HttpMethod.Patch, $"/meetings/{Uri.EscapeDataString(meetingId)}", new { settings = new { alternative_hosts = string.Join(",", hosts) } });

    public Task UpdateDetailsAsync(string meetingId, string topic, string? agenda) =>
        SendAsync(HttpMethod.Patch, $"/meetings/{Uri.EscapeDataString(meetingId)}", new { topic, agenda = agenda ?? "" });

    public Task DeleteMeetingAsync(string meetingId) => SendAsync(HttpMethod.Delete, $"/meetings/{Uri.EscapeDataString(meetingId)}");

    public async Task<JsonNode> GetMeetingAsync(string meetingId) =>
        await SendAsync(HttpMethod.Get, $"/meetings/{Uri.EscapeDataString(meetingId)}") ?? throw new ZoomApiException("Resposta vazia do Zoom.");

    public async Task<JsonNode> ListUserMeetingsAsync(string userEmail, string? nextPageToken = null)
    {
        var q = new Dictionary<string, string> { ["type"] = "scheduled", ["page_size"] = "300" };
        if (nextPageToken is not null) q["next_page_token"] = nextPageToken;
        return await SendAsync(HttpMethod.Get, $"/users/{Uri.EscapeDataString(userEmail)}/meetings", null, q) ?? new JsonObject();
    }
}

public static partial class ZoomAgenda
{
    public static string? Build(string curso, string professor)
    {
        var parts = new List<string>();
        if (curso.Length > 0) parts.Add($"Curso: {curso}");
        if (professor.Length > 0) parts.Add($"Professor: {professor}");
        return parts.Count == 0 ? null : string.Join("\n", parts);
    }

    public static (string Curso, string Professor) Extract(string? agenda)
    {
        if (string.IsNullOrEmpty(agenda)) return ("", "");
        var c = CursoRx().Match(agenda);
        var p = ProfRx().Match(agenda);
        return (c.Success ? c.Groups[1].Value.Trim() : "", p.Success ? p.Groups[1].Value.Trim() : "");
    }

    [GeneratedRegex(@"^curso:[ \t]*(.+)$", RegexOptions.IgnoreCase | RegexOptions.Multiline)] private static partial Regex CursoRx();
    [GeneratedRegex(@"^professor:[ \t]*(.+)$", RegexOptions.IgnoreCase | RegexOptions.Multiline)] private static partial Regex ProfRx();
}
