using MailKit.Net.Smtp;
using MailKit.Security;
using MimeKit;

namespace Univag.Api.Services;

public record ContactMessage(string Name, string? LastName, string Email, string? Registration, string Topic, string Message);

public interface IContactMailer
{
    Task SendAsync(IEnumerable<string> recipients, ContactMessage msg, CancellationToken ct);
}

public class SmtpContactMailer(IConfiguration config, ILogger<SmtpContactMailer> log) : IContactMailer
{
    public async Task SendAsync(IEnumerable<string> recipients, ContactMessage m, CancellationToken ct)
    {
        var s = config.GetSection("Mail");
        var from = s["FromAddress"] ?? "ead@univag.edu.br";
        var msg = new MimeMessage();
        msg.From.Add(new MailboxAddress(s["FromName"] ?? "UNIVAG EAD", from));
        foreach (var r in recipients) msg.To.Add(MailboxAddress.Parse(r));
        msg.ReplyTo.Add(new MailboxAddress($"{m.Name} {m.LastName}".Trim(), m.Email));
        msg.Subject = $"[Contato] {m.Topic}";
        static string enc(string s) => System.Net.WebUtility.HtmlEncode(s);
        msg.Body = new BodyBuilder
        {
            HtmlBody = $"<p><b>Nome:</b> {enc($"{m.Name} {m.LastName}".Trim())}<br><b>E-mail:</b> {enc(m.Email)}<br>" +
                       $"<b>Matrícula:</b> {enc(m.Registration ?? "-")}<br><b>Assunto:</b> {enc(m.Topic)}</p>" +
                       $"<p>{enc(m.Message).Replace("\n", "<br>")}</p>",
            TextBody = $"Nome: {m.Name} {m.LastName}\nE-mail: {m.Email}\nMatrícula: {m.Registration}\nAssunto: {m.Topic}\n\n{m.Message}",
        }.ToMessageBody();

        using var smtp = new SmtpClient();
        var secure = (s["Scheme"] ?? "").Equals("smtp", StringComparison.OrdinalIgnoreCase)
            ? SecureSocketOptions.StartTlsWhenAvailable : SecureSocketOptions.None;
        await smtp.ConnectAsync(s["Host"] ?? "localhost", int.TryParse(s["Port"], out var p) ? p : 25, secure, ct);
        if (!string.IsNullOrEmpty(s["Username"])) await smtp.AuthenticateAsync(s["Username"], s["Password"], ct);
        await smtp.SendAsync(msg, ct);
        await smtp.DisconnectAsync(true, ct);
        log.LogInformation("Contact form e-mail sent to {Count} recipient(s)", msg.To.Count);
    }
}
