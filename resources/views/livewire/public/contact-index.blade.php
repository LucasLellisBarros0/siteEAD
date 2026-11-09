<div>
    <div class="contact-hero">
        <div class="container">
            <h1 class="contact-hero__title">Atendimento</h1>
            <p class="contact-hero__sub">Escolha o canal de atendimento mais próximo de você</p>
        </div>
    </div>

    {{-- Cards + painel de detalhes --}}
    <section class="section" style="padding-top:56px;padding-bottom:60px">
        <div class="container">
            @if ($cards->isNotEmpty())
                <div class="contact-grid" wire:ignore>
                    @foreach ($cards as $card)
                        <div class="contact-card" data-id="{{ $card->id }}" data-show-tutors="{{ $card->show_tutors ? '1' : '0' }}"
                             onclick="openContactDetail({{ $card->id }})" role="button" tabindex="0"
                             onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openContactDetail({{ $card->id }})}">
                            @if ($card->image_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($card->image_path) }}" alt="{{ $card->title }}" class="contact-card__bg">
                            @else
                                <div class="contact-card__bg contact-card__bg--placeholder"></div>
                            @endif
                            <div class="contact-card__overlay"></div>
                            <div class="contact-card__body">
                                <span class="contact-card__title">{{ $card->title }}</span>
                                <span class="contact-card__cta">{{ $card->show_tutors ? $tutoriaLabel : 'Ver detalhes' }} <i class="bi bi-arrow-right"></i></span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div id="contact-detail-wrap" wire:ignore>
                    @foreach ($cards as $card)
                        @continue($card->show_tutors)
                        @php
                            $hasLocal = (bool) $card->local_image_path;
                            $hasMaps = (bool) $card->maps_embed;
                            $colClass = $hasLocal && $hasMaps ? 'contact-detail__cols-3' : ($hasLocal || $hasMaps ? 'contact-detail__cols-2' : '');
                        @endphp
                        <div class="contact-detail" id="contact-detail-{{ $card->id }}">
                            <div class="contact-detail__header">
                                <div class="contact-detail__header-left">
                                    <div class="contact-detail__header-icon"><i class="bi bi-building"></i></div>
                                    <div>
                                        <div class="contact-detail__name">{{ $card->title }}</div>
                                        <div class="contact-detail__name-sub">Informações de Atendimento</div>
                                    </div>
                                </div>
                                <button type="button" class="contact-detail__close" onclick="closeContactDetail(event)" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
                            </div>
                            <div class="contact-detail__grid {{ $colClass }}">
                                <div class="contact-detail__info">
                                    @if ($card->hours)
                                        @php $st = $card->sectionStyle('hours'); @endphp
                                        <div class="tutor-card__info">
                                            <div class="tutor-card__info-icon" style="background:{{ $st['color'] }}"><i class="bi {{ $st['icon'] }}"></i></div>
                                            <div class="tutor-card__info-text">
                                                <span class="tutor-card__info-label">Horário de Atendimento</span>
                                                <span class="tutor-card__info-value">{!! nl2br(e($card->hours)) !!}</span>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($card->phones)
                                        @php $st = $card->sectionStyle('phone'); @endphp
                                        <div class="tutor-card__info">
                                            <div class="tutor-card__info-icon" style="background:{{ $st['color'] }}"><i class="bi {{ $st['icon'] }}"></i></div>
                                            <div class="tutor-card__info-text">
                                                <span class="tutor-card__info-label">Telefone{{ count($card->phones) > 1 ? 's' : '' }}</span>
                                                @foreach ($card->phones as $ph)
                                                    @php
                                                        // 0800/0300 dial as-is; DDD + number (10–11 digits) gets +55;
                                                        // already with DDI gets "+". (Legacy prefixed "+" to everything,
                                                        // turning "(65) 3688-6000" into a foreign number.)
                                                        $digits = preg_replace('/\D/', '', $ph);
                                                        $tel = match (true) {
                                                            str_starts_with(trim($ph), '+') => '+' . $digits,
                                                            str_starts_with($digits, '0') => $digits,
                                                            strlen($digits) <= 11 => '+55' . $digits,
                                                            default => '+' . $digits,
                                                        };
                                                    @endphp
                                                    <a href="tel:{{ $tel }}" class="tutor-card__info-value">{{ $ph }}</a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($card->whatsapps)
                                        @php $st = $card->sectionStyle('whatsapp'); @endphp
                                        <div class="tutor-card__info">
                                            <div class="tutor-card__info-icon" style="background:{{ $st['color'] }}"><i class="bi {{ $st['icon'] }}"></i></div>
                                            <div class="tutor-card__info-text">
                                                <span class="tutor-card__info-label">WhatsApp{{ count($card->whatsapps) > 1 ? 's' : '' }}</span>
                                                @foreach ($card->whatsapps as $wa)
                                                    @php $waDigits = preg_replace('/\D/', '', $wa); @endphp
                                                    {{-- wa.me needs the country code: DDD + number (10–11 digits, no "+") gets 55. --}}
                                                    <a href="https://wa.me/{{ !str_starts_with(trim($wa), '+') && strlen($waDigits) <= 11 ? '55' . $waDigits : $waDigits }}" target="_blank" rel="noopener" class="tutor-card__info-value" style="color:#15803d">{{ $wa }}</a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($card->emails)
                                        @php $st = $card->sectionStyle('email'); @endphp
                                        <div class="tutor-card__info">
                                            <div class="tutor-card__info-icon" style="background:{{ $st['color'] }}"><i class="bi {{ $st['icon'] }}"></i></div>
                                            <div class="tutor-card__info-text">
                                                <span class="tutor-card__info-label">E-mail{{ count($card->emails) > 1 ? 's' : '' }}</span>
                                                @foreach ($card->emails as $em)
                                                    <a href="mailto:{{ $em }}" class="tutor-card__info-value">{{ $em }}</a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($card->address)
                                        @php $st = $card->sectionStyle('address'); @endphp
                                        <div class="tutor-card__info">
                                            <div class="tutor-card__info-icon" style="background:{{ $st['color'] }}"><i class="bi {{ $st['icon'] }}"></i></div>
                                            <div class="tutor-card__info-text">
                                                <span class="tutor-card__info-label">Localização</span>
                                                <span class="tutor-card__info-value">{!! nl2br(e($card->address)) !!}</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                @if ($hasLocal)
                                    <div class="contact-detail__photo">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($card->local_image_path) }}" alt="{{ $card->title }}">
                                    </div>
                                @endif

                                @if ($hasMaps)
                                    <div class="contact-detail__map">
                                        <iframe src="{{ $card->maps_embed }}" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" title="Mapa — {{ $card->title }}"></iframe>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Seção Tutoria (aberta pelos cards marcados "abre a Tutoria") --}}
    @if ($tutors->isNotEmpty())
        <section class="section" id="tutoria" style="display:none;padding-top:64px;padding-bottom:80px" wire:ignore>
            <div class="container">
                <h2 class="section__title" style="font-size:clamp(1.8rem,4vw,3rem);margin-bottom:8px">{{ $tutoriaLabel }}</h2>
                <p style="text-align:center;color:#6b7280;margin:0 0 36px">Encontre seu tutor e tire suas dúvidas</p>

                @if ($tutorTags->count() > 1)
                    <div class="tutor-filters" id="tutor-filters">
                        <button type="button" class="tutor-filter is-active" data-filter="all">Todos</button>
                        @foreach ($tutorTags as $tag)
                            <button type="button" class="tutor-filter" data-filter="{{ $tag }}">{{ $tag }}</button>
                        @endforeach
                    </div>
                @endif

                <div class="tutor-grid" id="tutor-grid">
                    @foreach ($tutors as $t)
                        @php
                            $courses = array_values(array_filter((array) $t->courses));
                            $mods = array_values(array_filter((array) $t->modalities));
                        @endphp
                        <div class="tutor-card" data-tags="{{ implode('|', [...$courses, ...$mods]) }}">
                            <div class="tutor-card__photo">
                                @if ($t->photo_path)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($t->photo_path) }}" alt="{{ $t->name }}">
                                @else
                                    <span>{{ mb_strtoupper(mb_substr($t->name, 0, 2)) }}</span>
                                @endif
                            </div>
                            <div class="tutor-card__body">
                                <div class="tutor-card__info tutor-card__info--name"><strong class="tutor-card__name">{{ $t->name }}</strong></div>
                                <div class="tutor-card__infos">
                                    @if ($t->schedule)
                                        <div class="tutor-card__info">
                                            <div class="tutor-card__info-icon"><i class="bi bi-clock-fill"></i></div>
                                            <div class="tutor-card__info-text">
                                                <span class="tutor-card__info-label">Horário de Tutoria</span>
                                                <span class="tutor-card__info-value">{{ $t->schedule }}</span>
                                            </div>
                                        </div>
                                    @endif
                                    @if ($t->email)
                                        <div class="tutor-card__info">
                                            <div class="tutor-card__info-icon" style="background:#fd429f"><i class="bi bi-envelope-fill"></i></div>
                                            <div class="tutor-card__info-text">
                                                <span class="tutor-card__info-label">E-mail</span>
                                                <a href="mailto:{{ $t->email }}" class="tutor-card__info-value">{{ $t->email }}</a>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                @if ($courses || $mods)
                                    <div class="tutor-card__info tutor-card__info--tags">
                                        <div class="tutor-card__info-icon" style="background:#7c3aed"><i class="bi bi-tag-fill"></i></div>
                                        <div class="tutor-card__tags">
                                            @foreach ($courses as $tag)<span class="tutor-card__tag tutor-card__tag--course">{{ $tag }}</span>@endforeach
                                            @foreach ($mods as $tag)<span class="tutor-card__tag tutor-card__tag--mod">{{ $tag }}</span>@endforeach
                                        </div>
                                    </div>
                                @endif
                                @if ($t->ava_chat_url)
                                    <div class="tutor-card__info tutor-card__info--ava">
                                        <a href="{{ $t->ava_chat_url }}" target="_blank" rel="noopener" class="tutor-card__ava-btn"><i class="bi bi-chat-dots-fill"></i> Chat AVA</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Formulário de contato --}}
    @if ($form['enabled'] ?? true)
        <section class="section section--soft" style="padding-top:64px;padding-bottom:80px" id="contato-form">
            <div class="container">
                <div class="contact-form-wrap">
                    <div class="contact-form-head">
                        <h2 class="section__title" style="font-size:clamp(1.8rem,4vw,3rem);margin-bottom:8px">{{ ($form['title'] ?? '') ?: 'Envie uma mensagem' }}</h2>
                        @if (!empty($form['subtitle']))
                            <p style="text-align:center;opacity:.65;margin:0 0 32px">{{ $form['subtitle'] }}</p>
                        @else
                            <div style="margin-bottom:32px"></div>
                        @endif
                    </div>

                    @if ($sent)
                        <div class="contact-alert contact-alert--success"><i class="bi bi-check-circle-fill"></i> Mensagem enviada com sucesso! Em breve entraremos em contato.</div>
                    @elseif ($errors->any())
                        <div class="contact-alert contact-alert--error"><i class="bi bi-exclamation-circle-fill"></i> {{ $errors->first() }}</div>
                    @endif

                    <form wire:submit="send" class="contact-form" novalidate>
                        <div class="contact-form__row">
                            <div class="contact-form__field">
                                <label>Nome <span class="contact-form__req">*</span></label>
                                <input type="text" wire:model="name" placeholder="Seu nome" required>
                            </div>
                            <div class="contact-form__field">
                                <label>Sobrenome</label>
                                <input type="text" wire:model="lastName" placeholder="Seu sobrenome">
                            </div>
                        </div>
                        <div class="contact-form__row">
                            <div class="contact-form__field">
                                <label>E-mail <span class="contact-form__req">*</span></label>
                                <input type="email" wire:model="email" placeholder="seu@email.com" required>
                            </div>
                            <div class="contact-form__field">
                                <label>Matrícula</label>
                                <input type="text" wire:model="registration" placeholder="Número de matrícula">
                            </div>
                        </div>
                        <div class="contact-form__field">
                            <label>Assunto <span class="contact-form__req">*</span></label>
                            <input type="text" wire:model="topic" placeholder="Assunto da mensagem" required>
                        </div>
                        <div class="contact-form__field">
                            <label>Mensagem <span class="contact-form__req">*</span></label>
                            <textarea wire:model="messageBody" rows="5" placeholder="Escreva sua mensagem aqui…" required></textarea>
                        </div>
                        <button type="submit" class="contact-form__btn" wire:loading.attr="disabled"><i class="bi bi-send-fill"></i> Enviar</button>
                    </form>
                </div>
            </div>
        </section>
    @endif
</div>

@push('scripts')
<script>
function openContactDetail(id) {
    var wrap = document.getElementById('contact-detail-wrap');
    var target = document.getElementById('contact-detail-' + id);
    var card = document.querySelector('.contact-card[data-id="' + id + '"]');
    var tutoria = document.getElementById('tutoria');
    var isTutor = card && card.dataset.showTutors === '1';
    var wasOpen = target && target.classList.contains('is-open');
    var wasTutor = card && card.classList.contains('is-selected') && isTutor;

    wrap.querySelectorAll('.contact-detail').forEach(function (el) { el.classList.remove('is-open'); });
    document.querySelectorAll('.contact-card').forEach(function (c) { c.classList.remove('is-selected'); });
    if (tutoria) tutoria.style.display = 'none';

    // Clicking the open card again closes it (legacy toggle behavior).
    if (isTutor ? wasTutor : wasOpen) return;
    card.classList.add('is-selected');
    if (isTutor) {
        if (tutoria) {
            tutoria.style.display = '';
            requestAnimationFrame(function () { requestAnimationFrame(function () {
                window.scrollTo({ top: tutoria.getBoundingClientRect().top + window.pageYOffset - 24, behavior: 'smooth' });
            }); });
        }
    } else if (target) {
        target.classList.add('is-open');
        setTimeout(function () { target.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }, 60);
    }
}

function closeContactDetail(e) {
    e.stopPropagation();
    document.querySelectorAll('.contact-detail').forEach(function (el) { el.classList.remove('is-open'); });
    document.querySelectorAll('.contact-card').forEach(function (c) { c.classList.remove('is-selected'); });
    var tutoria = document.getElementById('tutoria');
    if (tutoria) tutoria.style.display = 'none';
}

(function () {
    var filters = document.querySelectorAll('.tutor-filter');
    var cards = document.querySelectorAll('.tutor-card');
    filters.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filters.forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            var f = btn.dataset.filter;
            cards.forEach(function (card) {
                card.style.display = (f === 'all' || (card.dataset.tags || '').split('|').indexOf(f) !== -1) ? '' : 'none';
            });
        });
    });
})();
</script>
@endpush
