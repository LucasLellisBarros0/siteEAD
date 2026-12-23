@php
    /*
     * Sidebar em dois níveis, como no CMS legado (app/Views/admin/partials/header.php):
     * itens de nível 1 (Dashboard, Website EAD, Usuários, Zoom, Configurações); os grupos
     * abrem/expandem para mostrar suas subcategorias. O grupo que contém a rota atual
     * já vem aberto. Itens restritos por Gate somem para quem não tem permissão.
     */
    $user = auth()->user();
    $nav = [
        ['label' => 'Dashboard', 'icon' => 'bi-grid', 'route' => 'admin.dashboard'],
        ['label' => 'Website EAD', 'icon' => 'bi-globe', 'id' => 'website', 'children' => [
            ['label' => 'Banners', 'route' => 'admin.banners.index', 'match' => ['admin.banners.index', 'admin.banners.edit']],
            ['label' => 'Novo Banner', 'route' => 'admin.banners.create'],
            ['label' => 'Conteúdo do Site', 'route' => 'admin.content.edit'],
            ['label' => 'Páginas', 'route' => 'admin.pages.index'],
            ['label' => 'Como Acessar o AVA', 'route' => 'admin.ava-guide.edit'],
            ['label' => 'Manuais', 'route' => 'admin.manuals.index'],
            ['label' => 'Modalidades', 'route' => 'admin.modalities.index'],
            ['label' => 'Notícias', 'route' => 'admin.news.index'],
            ['label' => 'Atendimento', 'route' => 'admin.contact.index'],
            ['label' => 'Calendário', 'route' => 'admin.calendar.index'],
            ['label' => 'FAQ', 'route' => 'admin.faq.index'],
            ['label' => 'Nivelamento', 'route' => 'admin.nivelamento.index'],
            ['label' => 'Tutores', 'route' => 'admin.tutors.index'],
            ['label' => 'Sobre', 'route' => 'admin.sobre.edit'],
            ['label' => 'Backup / Restore', 'route' => 'admin.backup.index', 'can' => 'manage-backups'],
            ['label' => 'Ver Site', 'url' => route('home'), 'external' => true],
        ]],
        ['label' => 'Usuários', 'icon' => 'bi-people', 'route' => 'admin.users.index', 'can' => 'manage-users'],
        ['label' => 'Zoom', 'icon' => 'bi-camera-video', 'id' => 'zoom', 'children' => [
            ['label' => 'Reuniões agendadas', 'route' => 'admin.zoom.meetings'],
            ['label' => 'Criação em massa', 'route' => 'admin.zoom.bulk'],
        ]],
        ['label' => 'Configurações', 'icon' => 'bi-gear', 'route' => 'admin.settings.edit'],
        ['label' => 'Logs', 'icon' => 'bi-journal-text', 'route' => 'admin.logs.index', 'can' => 'manage-system'],
    ];

    $allowed = fn (array $item) => !isset($item['can']) || $user?->can($item['can']);
    $isActive = fn (array $item) => isset($item['route']) && request()->routeIs(...($item['match'] ?? [$item['route']]));
    $nav = array_values(array_filter($nav, $allowed));
    foreach ($nav as &$item) {
        if (isset($item['children'])) {
            $item['children'] = array_values(array_filter($item['children'], $allowed));
            $item['open'] = collect($item['children'])->contains(fn ($c) => $isActive($c));
        }
    }
    unset($item);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Admin' }} - CMS UNIVAG EAD</title>
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/admin-extra.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    {{-- TinyMCE 7 (GPL, CDN) for <x-admin.rich-editor> is now lazy-loaded by that component itself
         on first use (see its loadTinyMCE()) — it used to load here on every single admin page,
         even ones with no rich editor at all (Dashboard, Usuários, Calendário, Zoom...), which was
         a real, measurable chunk of every admin page's load time (~500KB+ blocking <head> script). --}}
    <style>[x-cloak]{display:none !important}</style>
    {{-- Per-user theme (legacy header.php): gradient on the topbar / table headers + optional Google font. --}}
    @if ($grad = $user?->themeGradient())
        <style>
            :root { --admin-topbar-bg-color: {{ $user->ui_color }}; --sidebar-btn-hover-is-active: {{ $grad }}; }
            .admin-topbar { background: {{ $grad }} !important; }
            .admin-table thead tr { background: {{ $grad }} !important; }
            .admin-table th { background: transparent !important; }
        </style>
    @endif
    @if ($font = $user?->themeFont())
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family={{ str_replace(' ', '+', $font) }}:wght@400;600;700&display=swap">
        <style>.admin-shell, .admin-shell *:not(.bi):not([class^="bi-"]):not([class*=" bi-"]) { font-family: '{{ $font }}', system-ui, sans-serif !important; }</style>
    @endif
    @livewireStyles
</head>
<body class="admin-shell">
    <header class="admin-topbar">
        <div class="admin-topbar__title">
            <strong>CMS UNIVAG EAD</strong>
            <span>{{ $title ?? '' }}</span>
        </div>
        <div class="admin-topbar__user">
            <a href="{{ route('admin.profile') }}" class="admin-topbar__avatar" title="Meu perfil — {{ $user->name ?: $user->username }}">
                @if ($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->username }}">
                @else
                    {{ $user->initial() }}
                @endif
            </a>
            <a href="{{ route('admin.profile') }}" style="color:inherit;text-decoration:none">{{ $user->name ?: $user->username }}</a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="admin-btn admin-btn--danger">Sair</button>
            </form>
        </div>
    </header>
    <aside class="admin-sidebar">
        <nav>
            @foreach ($nav as $item)
                @if (isset($item['children']))
                    <div class="admin-nav-group {{ $item['open'] ? 'is-open' : '' }}" id="nav-group-{{ $item['id'] }}">
                        <button type="button" class="admin-nav-item admin-nav-toggle {{ $item['open'] ? 'is-active' : '' }}"
                                aria-expanded="{{ $item['open'] ? 'true' : 'false' }}"
                                onclick="const g=this.parentElement; g.classList.toggle('is-open'); this.setAttribute('aria-expanded', g.classList.contains('is-open'))">
                            <i class="bi {{ $item['icon'] }}"></i>
                            {{ $item['label'] }}
                            <svg class="admin-nav-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="admin-nav-submenu">
                            @foreach ($item['children'] as $child)
                                @if (!empty($child['external']))
                                    <a href="{{ $child['url'] }}" target="_blank" rel="noopener">{{ $child['label'] }}
                                        <i class="bi bi-box-arrow-up-right" style="margin-left:auto;opacity:.5;font-size:.7rem"></i></a>
                                @else
                                    <a href="{{ route($child['route']) }}" class="{{ $isActive($child) ? 'is-active' : '' }}">{{ $child['label'] }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ route($item['route']) }}" class="admin-nav-item {{ $isActive($item) ? 'is-active' : '' }}">
                        <i class="bi {{ $item['icon'] }}"></i>
                        {{ $item['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>
    </aside>
    <main class="admin-main">
        {{-- Flash messages render inside each Livewire component (admin.partials.flash),
             since Livewire actions re-render the component, never this layout. --}}
        {{ $slot }}
    </main>

    @include('admin.partials.icon-picker-modal')
    @livewireScripts
</body>
</html>
