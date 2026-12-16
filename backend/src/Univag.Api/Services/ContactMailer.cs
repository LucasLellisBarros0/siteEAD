using MailKit.Net.Smtp;
using MailKit.Security;
using MimeKit;

namespace Univag.Api.Services;

public record ContactMessage(string Name, string? LastName, string Email, string? Registration, string Topic, string Message);

public interface IContactMailer
{
    Task SendAsync(IEnumerable<string> recipients, ContactMessage msg, CancellationToken ct);
    Task SendPasswordResetAsync(string to, string displayName, string url, int minutes, CancellationToken ct);
}

public class SmtpContactMailer(IConfiguration config, ILogger<SmtpContactMailer> log) : IContactMailer
{
    static string Enc(string s) => System.Net.WebUtility.HtmlEncode(s);

    private MimeMessage NewMessage(string subject)
    {
        var s = config.GetSection("Mail");
        var msg = new MimeMessage();
        msg.From.Add(new MailboxAddress(s["FromName"] ?? "UNIVAG EAD", s["FromAddress"] ?? "ead@univag.edu.br"));
        msg.Subject = subject;
        return msg;
    }

    private async Task DeliverAsync(MimeMessage msg, CancellationToken ct)
    {
        var s = config.GetSection("Mail");
        using var smtp = new SmtpClient();
        var secure = (s["Scheme"] ?? "").Equals("smtp", StringComparison.OrdinalIgnoreCase)
            ? SecureSocketOptions.StartTlsWhenAvailable : SecureSocketOptions.None;
        await smtp.ConnectAsync(s["Host"] ?? "localhost", int.TryParse(s["Port"], out var p) ? p : 25, secure, ct);
        if (!string.IsNullOrEmpty(s["Username"])) await smtp.AuthenticateAsync(s["Username"], s["Password"], ct);
        await smtp.SendAsync(msg, ct);
        await smtp.DisconnectAsync(true, ct);
    }

    public async Task SendAsync(IEnumerable<string> recipients, ContactMessage m, CancellationToken ct)
    {
        var msg = NewMessage($"[Contato] {m.Topic}");
        foreach (var r in recipients) msg.To.Add(MailboxAddress.Parse(r));
        msg.ReplyTo.Add(new MailboxAddress($"{m.Name} {m.LastName}".Trim(), m.Email));
        msg.Body = new BodyBuilder
        {
            HtmlBody = $"<p><b>Nome:</b> {Enc($"{m.Name} {m.LastName}".Trim())}<br><b>E-mail:</b> {Enc(m.Email)}<br>" +
                       $"<b>Matrícula:</b> {Enc(m.Registration ?? "-")}<br><b>Assunto:</b> {Enc(m.Topic)}</p>" +
                       $"<p>{Enc(m.Message).Replace("\n", "<br>")}</p>",
            TextBody = $"Nome: {m.Name} {m.LastName}\nE-mail: {m.Email}\nMatrícula: {m.Registration}\nAssunto: {m.Topic}\n\n{m.Message}",
        }.ToMessageBody();
        await DeliverAsync(msg, ct);
        log.LogInformation("Contact form e-mail sent to {Count} recipient(s)", msg.To.Count);
    }

    public async Task SendPasswordResetAsync(string to, string displayName, string url, int minutes, CancellationToken ct)
    {
        var msg = NewMessage("Redefinição de senha — CMS UNIVAG EAD");
        msg.To.Add(MailboxAddress.Parse(to));
        msg.Body = new BodyBuilder
        {
            HtmlBody = $"<p>Olá, {Enc(displayName)}!</p>" +
                       "<p>Recebemos um pedido para redefinir a senha da sua conta no CMS UNIVAG EAD.</p>" +
                       $"<p><a href=\"{Enc(url)}\">Redefinir senha</a></p>" +
                       $"<p>Este link expira em {minutes} minutos e só pode ser usado uma vez.</p>" +
                       "<p>Se você não fez esse pedido, ignore este e-mail: sua senha continua a mesma.</p>",
            TextBody = $"Olá, {displayName}!\n\nRecebemos um pedido para redefinir a senha da sua conta no CMS UNIVAG EAD.\n" +
                       $"Redefinir senha: {url}\n\nEste link expira em {minutes} minutos e só pode ser usado uma vez.\n" +
                       "Se você não fez esse pedido, ignore este e-mail: sua senha continua a mesma.",
        }.ToMessageBody();
        await DeliverAsync(msg, ct);
        log.LogInformation("Password reset e-mail sent");
    }
}
