using System.Security.Cryptography;
using System.Text;
using Konscious.Security.Cryptography;

namespace Univag.Api.Services;

/// <summary>
/// Senhas compatíveis com o Laravel: lê bcrypt ($2y$) e Argon2id (PHC, o padrão do config/hashing.php) e grava Argon2id
/// com o mesmo custo (m=65536, t=4, p=2). Gravar no formato do Laravel mantém o login dos dois sistemas funcionando
/// enquanto a migração não termina (o Laravel recusa bcrypt quando HASH_DRIVER=argon2id).
/// </summary>
public static class Passwords
{
    private const int Memory = 65536, Iterations = 4, Parallelism = 2, SaltBytes = 16, HashBytes = 32;

    public static string Hash(string password, int memory = Memory, int iterations = Iterations, int parallelism = Parallelism)
    {
        var salt = RandomNumberGenerator.GetBytes(SaltBytes);
        var hash = Compute(password, salt, memory, iterations, parallelism, HashBytes);
        return $"$argon2id$v=19$m={memory},t={iterations},p={parallelism}${B64(salt)}${B64(hash)}";
    }

    public static bool Verify(string password, string? stored)
    {
        if (string.IsNullOrEmpty(stored) || string.IsNullOrEmpty(password)) return false;
        try
        {
            if (stored.StartsWith("$argon2id$")) return VerifyArgon(password, stored);
            if (stored.StartsWith("$2")) return BCrypt.Net.BCrypt.Verify(password, "$2a$" + stored[4..]);
        }
        catch (Exception) { /* hash malformado no banco: trata como senha inválida */ }
        return false;
    }

    /// <summary>Senha antiga (bcrypt) ou com custo diferente do atual: convém regravar no próximo login.</summary>
    public static bool NeedsRehash(string stored) => !stored.StartsWith($"$argon2id$v=19$m={Memory},t={Iterations},p={Parallelism}$");

    private static bool VerifyArgon(string password, string phc)
    {
        // $argon2id$v=19$m=65536,t=4,p=2$<salt>$<hash>
        var parts = phc.Split('$');
        if (parts.Length != 6 || parts[2] != "v=19") return false;
        var p = parts[3].Split(',').Select(x => x.Split('=')).ToDictionary(x => x[0], x => int.Parse(x[1]));
        var salt = FromB64(parts[4]);
        var expected = FromB64(parts[5]);
        // Limites defensivos: um hash adulterado no banco não pode pedir GBs de memória.
        if (p["m"] is < 8 or > 1 << 20 || p["t"] is < 1 or > 20 || p["p"] is < 1 or > 16) return false;
        var actual = Compute(password, salt, p["m"], p["t"], p["p"], expected.Length);
        return CryptographicOperations.FixedTimeEquals(actual, expected);
    }

    private static byte[] Compute(string password, byte[] salt, int memory, int iterations, int parallelism, int length)
    {
        using var argon = new Argon2id(Encoding.UTF8.GetBytes(password)) { Salt = salt, MemorySize = memory, Iterations = iterations, DegreeOfParallelism = parallelism };
        return argon.GetBytes(length);
    }

    private static string B64(byte[] b) => Convert.ToBase64String(b).TrimEnd('=');

    private static byte[] FromB64(string s) => Convert.FromBase64String(s.PadRight((s.Length + 3) / 4 * 4, '='));
}
