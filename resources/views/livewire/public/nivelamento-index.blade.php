@php
    $months = ['', 'Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
    $fmt = fn ($d) => $d ? $d->format('d') . ' ' . $months[(int) $d->format('n')] . ' ' . $d->format('Y') : '';
@endphp
<div>
    <div class="nivel-hero">
        <div class="nivel-hero__bg" @if ($heroCover) style="background-image:url('{{ $heroCover }}')" @endif></div>
        <div class="nivel-hero__overlay"></div>
        <div class="nivel-hero__body container">
            <p class="nivel-hero__label">UNIVAG EAD</p>
            <h1 class="nivel-hero__title">{{ $heroTitle }}</h1>
            <p class="nivel-hero__sub">{!! nl2br(e($heroSubtitle)) !!}</p>
            @if ($courses->count() > 1)
                <div class="nivel-hero__tabs">
                    @foreach ($courses as $c)
                        <a class="nivel-hero__tab" href="#curso-{{ $c->id }}">{{ $c->title }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if ($courses->isEmpty())
        <div style="text-align:center;padding:80px 24px;color:#9ca3af">Nenhum curso disponível no momento.</div>
    @endif

    @foreach ($courses as $i => $c)
        @php
            $regStart = $fmt($c->registration_start);
            $regEnd = $fmt($c->registration_end);
            $enrollUrl = trim((string) $c->enrollment_url);
        @endphp
        <section class="nivel-detail {{ $i % 2 === 1 ? 'nivel-detail--alt' : '' }}" id="curso-{{ $c->id }}"
                 wire:key="nivel-{{ $c->id }}" x-data="{ open: false }">
            <div class="container">
                <h2 class="nivel-course__title">{{ $c->title }}</h2>

                <div class="nivel-detail__grid">
                    {{-- Certificado --}}
                    <div class="nivel-col-cert">
                        <div class="nivel-tilt js-tilt">
                            @if ($c->certificate_path)
                                <img src="{{ $c->fileUrl('certificate') }}" alt="Certificado – {{ $c->title }}" class="nivel-cert-img">
                            @else
                                <div class="nivel-cert-ph"><i class="bi bi-award-fill"></i><span>Certificado</span></div>
                            @endif
                        </div>
                        <div class="nivel-cert-card">
                            <div class="nivel-cert-card__icon"><i class="bi bi-patch-check-fill"></i></div>
                            <div class="nivel-cert-card__body">
                                <span class="nivel-cert-card__label">Incluso no curso</span>
                                <span class="nivel-cert-card__title">Certificado de Conclusão</span>
                            </div>
                        </div>
                    </div>

                    {{-- Informações --}}
                    <div class="nivel-col-info">
                        <div class="nivel-info-boxes">
                            @if ($c->carga_horaria)
                                <div class="nivel-info-box">
                                    <div class="nivel-info-box__badge nivel-info-box__badge--blue">
                                        <i class="bi bi-clock-fill nivel-info-box__badge-icon"></i>
                                    </div>
                                    <div class="nivel-info-box__content">
                                        <span class="nivel-info-box__label">Carga Horária</span>
                                        <span class="nivel-info-box__value">{{ $c->carga_horaria }}</span>
                                    </div>
                                </div>
                            @endif

                            @if ($regStart || $regEnd)
                                <div class="nivel-info-box">
                                    <div class="nivel-info-box__badge nivel-info-box__badge--pink">
                                        @if ($c->registration_start)
                                            <span class="nivel-info-box__badge-day">{{ $c->registration_start->format('d') }}</span>
                                            <span class="nivel-info-box__badge-mon">{{ $months[(int) $c->registration_start->format('n')] }}</span>
                                            <span class="nivel-info-box__badge-yr">{{ $c->registration_start->format('Y') }}</span>
                                        @else
                                            <i class="bi bi-calendar-check-fill nivel-info-box__badge-icon"></i>
                                        @endif
                                    </div>
                                    <div class="nivel-info-box__content">
                                        <span class="nivel-info-box__label">Período de Inscrição</span>
                                        <span class="nivel-info-box__value">
                                            @if ($regStart && $regEnd)
                                                {{ $regStart }} <em>até</em> {{ $regEnd }}
                                            @elseif ($regStart)
                                                A partir de {{ $regStart }}
                                            @else
                                                Até {{ $regEnd }}
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            @endif

                            @if ($c->classes_start)
                                <div class="nivel-info-box">
                                    <div class="nivel-info-box__badge nivel-info-box__badge--light-blue">
                                        <span class="nivel-info-box__badge-day">{{ $c->classes_start->format('d') }}</span>
                                        <span class="nivel-info-box__badge-mon">{{ $months[(int) $c->classes_start->format('n')] }}</span>
                                        <span class="nivel-info-box__badge-yr">{{ $c->classes_start->format('Y') }}</span>
                                    </div>
                                    <div class="nivel-info-box__content">
                                        <span class="nivel-info-box__label">Início das Aulas</span>
                                        <span class="nivel-info-box__value">{{ $fmt($c->classes_start) }}</span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="nivel-inst">
                            @if ($c->instructor_photo_path)
                                <img src="{{ $c->fileUrl('instructor_photo') }}" alt="{{ $c->instructor_name }}" class="nivel-inst__photo">
                            @else
                                <div class="nivel-inst__avatar"><i class="bi bi-person-fill"></i></div>
                            @endif
                            <div class="nivel-inst__body">
                                <div class="nivel-inst__role">Instrutor(a)</div>
                                <div class="nivel-inst__name">{{ $c->instructor_name ?: 'A definir' }}</div>
                                @if ($c->instructor_email)
                                    <a href="mailto:{{ $c->instructor_email }}" class="nivel-inst__email">
                                        <i class="bi bi-envelope-fill"></i>{{ $c->instructor_email }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="nivel-btns">
                            @if ($c->edital_path)
                                <a href="{{ $c->fileUrl('edital') }}" target="_blank" rel="noopener" class="nivel-btn nivel-btn--edital">
                                    <i class="bi bi-file-earmark-pdf-fill"></i><span>Acessar Edital</span>
                                </a>
                            @else
                                <span class="nivel-btn nivel-btn--disabled" aria-disabled="true">
                                    <i class="bi bi-file-earmark-pdf"></i><span>Edital em breve</span>
                                </span>
                            @endif

                            @if ($enrollUrl)
                                <a href="{{ $enrollUrl }}" target="_blank" rel="noopener" class="nivel-btn nivel-btn--enroll">
                                    <i class="bi bi-pencil-square"></i><span>Fazer Inscrição</span>
                                </a>
                            @else
                                <span class="nivel-btn nivel-btn--disabled" aria-disabled="true">
                                    <i class="bi bi-pencil-square"></i><span>Fazer Inscrição</span>
                                </span>
                            @endif

                            @if ($c->hasEmenta())
                                <button type="button" class="nivel-btn nivel-btn--ementa" :class="{ 'is-active': open }"
                                        @click="open = !open" :aria-expanded="open" aria-controls="ementa-{{ $c->id }}">
                                    <i class="bi bi-list-columns-reverse"></i><span>Conteúdo Programático</span>
                                    <i class="bi bi-chevron-down nivel-btn__chev" :style="open ? 'transform:rotate(180deg)' : ''"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($c->hasEmenta())
                    {{-- Rich text from the admin editor (trusted, same as news/pages). --}}
                    <div class="nivel-ementa-wrap nivel-ementa-wrap--in" id="ementa-{{ $c->id }}" x-show="open" style="display:none"
                         x-transition.opacity.duration.300ms>
                        <p class="nivel-ementa-lbl"><i class="bi bi-list-columns-reverse"></i> Conteúdo Programático</p>
                        <div class="nivel-ementa-body">{!! $c->ementaHtml() !!}</div>
                    </div>
                @endif
            </div>
        </section>
    @endforeach

    @if ($courses->isNotEmpty())
        @assets
            <script src="{{ asset('vendor/vanilla-tilt/vanilla-tilt.min.js') }}"></script>
        @endassets
        @script
        <script>
            if (window.VanillaTilt) {
                VanillaTilt.init(document.querySelectorAll('.js-tilt'), {
                    max: 8, perspective: 1000, glare: true, 'max-glare': 0.18, scale: 1.02, speed: 500,
                });
            }
        </script>
        @endscript
    @endif
</div>
