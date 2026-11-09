<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f1f2f8;font-family:Segoe UI,sans-serif;">
  <div style="max-width:600px;margin:32px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.1);">
    <div style="background:#0d0f5e;padding:28px 32px;">
      <h1 style="margin:0;color:#fff;font-size:1.4rem;font-weight:900;letter-spacing:.03em;">UNIVAG EAD — Atendimento</h1>
    </div>
    <div style="padding:24px 32px;">
      <table style="width:100%;border-collapse:collapse;border-radius:10px;overflow:hidden;border:1px solid #e5e7eb;">
        @foreach (['Nome completo' => $fullName, 'E-mail' => $fromEmail, 'Matrícula' => $registration ?: '—', 'Assunto' => $topic] as $label => $value)
          <tr>
            <td style="padding:10px 16px;background:#f8f9ff;font-weight:700;color:#374151;width:140px;border-bottom:1px solid #e5e7eb;">{{ $label }}</td>
            <td style="padding:10px 16px;border-bottom:1px solid #e5e7eb;color:#111827;">{{ $value }}</td>
          </tr>
        @endforeach
      </table>
      <div style="margin-top:20px;">
        <p style="margin:0 0 8px;font-weight:700;color:#374151;">Mensagem:</p>
        <div style="padding:16px;background:#f8f9ff;border-radius:10px;color:#111827;line-height:1.6;">{!! nl2br(e($messageBody)) !!}</div>
      </div>
    </div>
    <div style="padding:16px 32px;background:#f8f9ff;font-size:.78rem;color:#6b7280;text-align:center;">
      Mensagem enviada pelo formulário do site UNIVAG EAD
    </div>
  </div>
</body>
</html>
