@php
    $siteContent = app(\App\Domain\Cms\Repositories\SiteContentRepositoryInterface::class);
    $site = $siteContent->get('site', []);
    // Per-page options (Livewire ->layoutData()), mirroring the legacy page.php / sobre.php:
    $showNav = $showNav ?? true;
    $showFooter = $showFooter ?? true;
    $bgColor = isset($bgColor) && preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $bgColor) ? $bgColor : null;
    $customCode = app(\App\Domain\Cms\Services\CustomCodeService::class);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? $site['site_name'] ?? 'UNIVAG EAD' }}</title>
    @if (\App\Domain\Cms\Support\NamedImage::exists('favicon'))
        <link rel="icon" href="{{ \App\Domain\Cms\Support\NamedImage::url('favicon') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    @stack('styles')
    @if ($bgColor && strtolower($bgColor) !== '#ffffff')
        <style>body { background: {{ $bgColor }} !important; }</style>
    @endif
    @livewireStyles
    @if ($customCode->hasCss())
        <link rel="stylesheet" href="{{ route('custom-style') }}?v={{ $customCode->cssVersion() }}">
    @endif
    {!! $customCode->get(\App\Domain\Cms\Services\CustomCodeService::HEAD) !!}
</head>
<body class="{{ $bodyClass ?? '' }}">
    @if ($showNav)
    <header class="header {{ $headerClass ?? '' }}" @isset($headerId) id="{{ $headerId }}" @endisset>
        <div class="topbar">
            <div class="container topbar__links">
                @foreach ($site['top_links'] ?? [] as $link)
                    <a href="{{ $link['url'] }}">
                        @if (str_starts_with((string) ($link['icon'] ?? ''), 'bi-'))<i class="bi {{ $link['icon'] }}" aria-hidden="true"></i>@endif
                        <span class="topbar__text">{{ $link['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="nav">
            <div class="container nav__inner">
                @php
                    $menuItems = $site['main_menu'] ?? [];
                    $half = (int) ceil(count($menuItems) / 2);
                    $leftMenu = array_slice($menuItems, 0, $half);
                    $rightMenu = array_slice($menuItems, $half);
                @endphp
                <button class="nav__hamburger" aria-label="Menu" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
                <nav class="nav__menu nav__menu--left">
                    @foreach ($leftMenu as $item)
                        <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
                <a class="nav__brand" href="{{ route('home') }}">
                    @if (\App\Domain\Cms\Support\NamedImage::exists('logo_nav'))
                        <img src="{{ \App\Domain\Cms\Support\NamedImage::url('logo_nav') }}" alt="{{ $site['logo_text'] ?? '' }}" class="nav__logo-img">
                    @else
                        {{ $site['logo_text'] ?? '' }}
                    @endif
                </a>
                <nav class="nav__menu nav__menu--right">
                    @foreach ($rightMenu as $item)
                        <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @endforeach
                    <a id="nav-ava-btn" class="nav__ava-btn" href="https://avaunivag.univagead.com.br/login/index.php" target="_blank" rel="noopener">
                        <span class="nav__ava-short">AVA</span><span class="nav__ava-text">Plataforma AVA</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>
    @endif

    <main>
        {{ $slot }}
    </main>

    @if ($showFooter)
    <footer class="footer">
        <div class="container footer__cta">
            @foreach ($site['footer_ctas'] ?? [] as $cta)
                <a href="{{ $cta['url'] }}">{{ $cta['label'] }}</a>
            @endforeach
        </div>
        <div class="container footer__main">
            <div class="footer__brand">
                <a href="{{ route('home') }}" class="nav__brand nav__brand--footer">
                    @if (\App\Domain\Cms\Support\NamedImage::exists('logo_footer'))
                        <img src="{{ \App\Domain\Cms\Support\NamedImage::url('logo_footer') }}" alt="{{ $site['logo_text'] ?? '' }}" class="nav__logo-img nav__logo-img--footer">
                    @else
                        {{ $site['logo_text'] ?? '' }}
                    @endif
                </a>
                @if ($emecUrl = \App\Domain\Cms\Support\NamedImage::url('emec_qr'))
                    @php $emecLabel = ($site['emec_qr_label'] ?? '') ?: 'Consulta e-MEC'; @endphp
                    <span class="footer__brand-sep"></span>
                    @if (!empty($site['emec_qr_url']))
                        <a href="{{ $site['emec_qr_url'] }}" target="_blank" rel="noopener" class="footer__emec"><img src="{{ $emecUrl }}" alt="{{ $emecLabel }}" class="footer__emec-img"></a>
                    @else
                        <div class="footer__emec"><img src="{{ $emecUrl }}" alt="{{ $emecLabel }}" class="footer__emec-img"></div>
                    @endif
                @endif
            </div>
            <div class="footer__columns">
                @foreach ($site['footer_columns'] ?? [] as $column)
                    <div>
                        <h3 @if (!empty($column['title_color'])) style="color:{{ $column['title_color'] }}" @endif>{{ $column['title'] }}</h3>
                        @foreach ($column['links'] ?? [] as $link)
                            <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
        <div class="footer__addresses">
            <div class="container footer__address-grid">
                @foreach ($site['addresses'] ?? [] as $address)
                    <a href="{{ $address['url'] }}">
                        <h3>{{ $address['title'] }}</h3>
                        <p>{!! nl2br(e($address['description'])) !!}</p>
                        @if (!empty($site['campus_cta_text']))
                            <span class="footer__addr-cta" style="color:{{ $site['campus_cta_color'] ?? '#ffffff' }}"><i class="bi bi-geo-alt-fill"></i>{{ $site['campus_cta_text'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
        @php $socials = array_filter($site['social_links'] ?? [], fn ($s) => !empty($s['url'])); @endphp
        @if ($socials)
            <div class="footer__social">
                <div class="container footer__social-row">
                    @foreach ($socials as $soc)
                        <a class="footer__social-btn" href="{{ $soc['url'] }}" target="_blank" rel="noopener noreferrer"
                           style="--sc:{{ $soc['color'] ?? '#6b7280' }};" title="{{ $soc['label'] ?? '' }}" aria-label="{{ $soc['label'] ?? '' }}">
                            <i class="bi {{ $soc['icon'] ?? '' }}"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        <div class="footer__bottom">
            <div class="container">
                @if (!empty($site['copyright']))<span>{{ $site['copyright'] }}</span>@endif
                <a href="{{ $site['privacy_url'] ?? '#' }}">{{ $site['privacy_text'] ?? 'Política de Privacidade' }}</a>
            </div>
        </div>
    </footer>
    @endif

    @php $wa = $site['whatsapp_button'] ?? []; @endphp
    @if (!empty($wa['enabled']) && !empty($wa['phone']))
        <a href="https://wa.me/{{ $wa['phone'] }}" target="_blank" rel="noopener noreferrer" class="wa-float" title="WhatsApp" style="background:{{ $wa['color'] ?? '#25D366' }};">
            <i class="bi bi-{{ $wa['icon'] ?? 'whatsapp' }}"></i>
        </a>
    @endif

    <script src="{{ asset('assets/js/site.js') }}"></script>
    @php
        $cb = $site['cookie_banner'] ?? [];
        $cbPolicy = ($cb['policy_url'] ?? '') ?: \App\Domain\Cms\Support\NamedImage::url('cookie_policy_pdf');
    @endphp
    @if (!empty($cb['enabled']))
        <div id="cookie-banner" style="display:none;position:fixed;bottom:0;left:0;right:0;z-index:9999;background:#fff;border-top:1px solid #e5e7eb;box-shadow:0 -4px 32px rgba(0,0,0,.12);padding:20px 32px">
            <div style="max-width:1180px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap">
                <p style="margin:0;font-size:.88rem;color:#374151;line-height:1.55;flex:1;min-width:200px">
                    {{ $cb['text'] ?? '' }}
                    @if ($cbPolicy)
                        <a href="{{ $cbPolicy }}" target="_blank" rel="noopener" style="font-weight:700;text-decoration:underline;color:inherit;white-space:nowrap">{{ ($cb['policy_text'] ?? '') ?: 'Política de Privacidade' }}</a>.
                    @endif
                </p>
                <button type="button" id="cookie-banner-ok"
                        style="background:var(--brand);color:#fff;border:none;padding:13px 32px;border-radius:8px;font-weight:700;font-size:.88rem;cursor:pointer;white-space:nowrap;flex-shrink:0">
                    {{ ($cb['button_text'] ?? '') ?: 'Prosseguir' }}
                </button>
            </div>
        </div>
        <script>
            (function () {
                var banner = document.getElementById('cookie-banner');
                try { if (localStorage.getItem('cookie_ok')) return; } catch (e) {}
                banner.style.display = 'block';
                document.getElementById('cookie-banner-ok').addEventListener('click', function () {
                    try { localStorage.setItem('cookie_ok', '1'); } catch (e) {}
                    banner.style.display = 'none';
                });
            })();
        </script>
    @endif

    @livewireScripts
    @stack('scripts')
    {!! $customCode->get(\App\Domain\Cms\Services\CustomCodeService::BODY) !!}
</body>
</html>
