<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\ContentModel;
use App\Models\ContactModel;
use App\Models\TutorModel;

final class ContactController
{
    public function index(): void
    {
        $content      = (new ContentModel())->getAll();
        $contactModel = new ContactModel();
        $formError    = '';
        $formData     = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_form') {
            $formData = [
                'nome'      => trim((string) ($_POST['nome']      ?? '')),
                'sobrenome' => trim((string) ($_POST['sobrenome'] ?? '')),
                'email'     => trim((string) ($_POST['email']     ?? '')),
                'matricula' => trim((string) ($_POST['matricula'] ?? '')),
                'assunto'   => trim((string) ($_POST['assunto']   ?? '')),
                'mensagem'  => trim((string) ($_POST['mensagem']  ?? '')),
            ];

            if (!$formData['nome'] || !$formData['email'] || !$formData['assunto'] || !$formData['mensagem']) {
                $formError = 'Preencha os campos obrigatórios: Nome, E-mail, Assunto e Mensagem.';
            } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $formError = 'Informe um endereço de e-mail válido.';
            } else {
                $recipients = $content['site']['contact_emails'] ?? [];
                if (!empty($recipients)) {
                    $nomeCompleto = $formData['nome'] . ' ' . $formData['sobrenome'];
                    $subject = '=?UTF-8?B?' . base64_encode('Atendimento: ' . $formData['assunto']) . '?=';
                    $body    = $this->buildEmailBody($formData, $nomeCompleto);
                    $headers = implode("\r\n", [
                        'MIME-Version: 1.0',
                        'Content-Type: text/html; charset=UTF-8',
                        'From: =?UTF-8?B?' . base64_encode('Site UNIVAG EAD') . '?= <no-reply@univag.edu.br>',
                        'Reply-To: ' . $formData['email'],
                    ]);
                    foreach ($recipients as $to) {
                        @mail($to, $subject, $body, $headers);
                    }
                }
                header('Location: contact.php?sent=1');
                exit;
            }
        }

        $tutorModel  = new TutorModel();
        $tutorModel->ensureSchema();

        View::render('public.contact', [
            'site'         => $content['site'],
            'contactCards' => $contactModel->active(),
            'contactModel' => $contactModel,
            'sent'         => !empty($_GET['sent']),
            'formError'    => $formError,
            'formData'     => $formData,
            'tutors'       => $tutorModel->allActive(),
        ]);
    }

    private function buildEmailBody(array $d, string $nome): string
    {
        $fields = [
            'Nome completo' => htmlspecialchars($nome),
            'E-mail'        => htmlspecialchars($d['email']),
            'Matrícula'     => htmlspecialchars($d['matricula']) ?: '—',
            'Assunto'       => htmlspecialchars($d['assunto']),
        ];
        $rows = '';
        foreach ($fields as $label => $value) {
            $rows .= "<tr>
                <td style='padding:10px 16px;background:#f8f9ff;font-weight:700;color:#374151;width:140px;border-bottom:1px solid #e5e7eb;'>{$label}</td>
                <td style='padding:10px 16px;border-bottom:1px solid #e5e7eb;color:#111827;'>{$value}</td>
            </tr>";
        }
        $mensagem = nl2br(htmlspecialchars($d['mensagem']));
        return <<<HTML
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
        {$rows}
      </table>
      <div style="margin-top:20px;">
        <p style="margin:0 0 8px;font-weight:700;color:#374151;">Mensagem:</p>
        <div style="padding:16px;background:#f8f9ff;border-radius:10px;color:#111827;line-height:1.6;">{$mensagem}</div>
      </div>
    </div>
    <div style="padding:16px 32px;background:#f8f9ff;font-size:.78rem;color:#6b7280;text-align:center;">
      Mensagem enviada pelo formulário do site UNIVAG EAD
    </div>
  </div>
</body>
</html>
HTML;
    }
}
