using System.Text.Json;

namespace Univag.Api.Controllers.Admin;

/// <summary>Leitura tolerante do corpo JSON (camelCase) do admin.</summary>
public readonly struct Body(JsonElement e)
{
    private bool TryGet(string name, out JsonElement v)
    {
        v = default;
        return e.ValueKind == JsonValueKind.Object && e.TryGetProperty(name, out v) && v.ValueKind != JsonValueKind.Null && v.ValueKind != JsonValueKind.Undefined;
    }

    public JsonElement? Raw(string name) => TryGet(name, out var v) ? v : null;
    public bool Has(string name) => e.ValueKind == JsonValueKind.Object && e.TryGetProperty(name, out _);
    // Corpo com UTF-8 inválido faz GetString() lançar; trata como campo ausente (a validação responde 422).
    public string? Str(string name)
    {
        if (!TryGet(name, out var v)) return null;
        try { return v.ValueKind == JsonValueKind.String ? v.GetString() : v.ToString(); }
        catch (InvalidOperationException) { return null; }
    }
    public bool Bool(string name, bool fallback = false) => TryGet(name, out var v) ? v.ValueKind switch
    {
        JsonValueKind.True => true, JsonValueKind.False => false,
        JsonValueKind.Number => v.GetDouble() != 0,
        JsonValueKind.String => bool.TryParse(v.GetString(), out var b) ? b : v.GetString() is "1" or "on",
        _ => fallback,
    } : fallback;
    public int Int(string name, int fallback = 0) => TryGet(name, out var v) && (v.ValueKind == JsonValueKind.Number ? v.TryGetInt32(out var i) : int.TryParse(v.ToString(), out i)) ? i : fallback;
    public DateOnly? Date(string name) => Str(name) is { Length: >= 10 } s && DateOnly.TryParse(s[..10], out var d) ? d : null;
    public List<string> Lines(string name)
    {
        if (!TryGet(name, out var v)) return [];
        IEnumerable<string> items = v.ValueKind == JsonValueKind.Array
            ? v.EnumerateArray().Select(x => x.ToString())
            : v.ToString().Split(["\r\n", "\n", "\r"], StringSplitOptions.None);
        return items.Select(s => s.Trim()).Where(s => s.Length > 0).ToList();
    }
}
