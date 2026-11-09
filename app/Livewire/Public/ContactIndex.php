<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Mail\ContactFormSubmitted;
use App\Models\ContactCard;
use App\Models\Tutor;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Port of legacy app/Views/public/contact.php + ContactController:
 * contact cards (click opens the detail panel — phones/WhatsApp/e-mails as
 * tel:/wa.me/mailto: links, hours, address, local photo, Google Maps — or, for
 * cards flagged show_tutors, the "Tutoria" section with tutors filterable by
 * course/modality), and the contact form (nome*, sobrenome, e-mail*, matrícula,
 * assunto*, mensagem*) sent to the recipients configured in the admin.
 */
#[Layout('components.layouts.public')]
class ContactIndex extends Component
{
    public string $name = '';
    public string $lastName = '';
    public string $email = '';
    public string $registration = '';
    public string $topic = '';
    public string $messageBody = '';
    public bool $sent = false;

    public function send(SiteContentRepositoryInterface $siteContent): void
    {
        abort_unless((bool) $siteContent->get('site.contact_form.enabled', true), 403);

        $this->validate([
            'name' => 'required|string|max:120',
            'lastName' => 'nullable|string|max:120',
            'email' => 'required|email|max:255',
            'registration' => 'nullable|string|max:50',
            'topic' => 'required|string|max:200',
            'messageBody' => 'required|string|max:5000',
        ], [
            'email.email' => 'Informe um endereço de e-mail válido.',
        ], [
            'name' => 'nome', 'lastName' => 'sobrenome', 'email' => 'e-mail', 'registration' => 'matrícula',
            'topic' => 'assunto', 'messageBody' => 'mensagem',
        ]);

        // Public form that sends e-mail: cap per IP (the legacy had none).
        $key = 'contact-form:' . request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('messageBody', 'Muitas mensagens enviadas em sequência. Tente novamente em alguns minutos.');

            return;
        }
        RateLimiter::hit($key, 600);

        // Recipients configured in Admin → Atendimento; .env address as fallback.
        $recipients = array_values(array_filter((array) $siteContent->get('site.contact_emails', [])));
        Mail::to($recipients ?: config('mail.contact_form_to', config('mail.from.address')))
            ->send(new ContactFormSubmitted($this->name, $this->lastName, $this->email, $this->registration, $this->topic, $this->messageBody));

        $this->sent = true;
        $this->reset(['name', 'lastName', 'email', 'registration', 'topic', 'messageBody']);
    }

    public function render(SiteContentRepositoryInterface $siteContent)
    {
        $site = (array) $siteContent->get('site', []);
        $tutoriaEnabled = filter_var($site['tutoria_enabled'] ?? false, FILTER_VALIDATE_BOOL);
        $tutors = $tutoriaEnabled
            ? Tutor::query()->where('active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();

        return view('livewire.public.contact-index', [
            'cards' => ContactCard::query()->where('active', true)->orderBy('sort_order')->orderBy('id')->get(),
            'form' => (array) ($site['contact_form'] ?? []),
            'tutoriaLabel' => ($site['tutoria_button_label'] ?? '') ?: 'Tutoria',
            'tutors' => $tutors,
            'tutorTags' => $tutors->flatMap(fn ($t) => [...(array) $t->courses, ...(array) $t->modalities])->filter()->unique()->values(),
        ])->title('Atendimento');
    }
}
