<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#070d19">
    <title>@yield('title', $title ?? 'PhoneTech Pro') · PhoneTech Pro</title>
    @vite(['resources/css/app.css'])
    @fonts
</head>
<body class="pt-theme">
@auth
@php
    $currentUser = auth()->user();
    $currentTeam = $currentUser->currentTeam;
    $navigationGroups = [
        [
            'key' => 'overview',
            'label' => 'Visão geral',
            'items' => [
                ['route' => 'dashboard', 'active' => ['dashboard'], 'label' => 'Painel', 'icon' => 'dashboard'],
            ],
        ],
        [
            'key' => 'service',
            'label' => 'Atendimento',
            'items' => [
                ['route' => 'clients.index', 'module' => 'clients', 'label' => 'Clientes', 'icon' => 'users'],
                ['route' => 'devices.index', 'module' => 'devices', 'label' => 'Aparelhos', 'icon' => 'device'],
                ['route' => 'orders.index', 'module' => 'orders', 'label' => 'Ordens de serviço', 'icon' => 'orders'],
            ],
        ],
        [
            'key' => 'operations',
            'label' => 'Operação',
            'items' => [
                ['route' => 'products.index', 'module' => 'products', 'label' => 'Estoque e produtos', 'icon' => 'box'],
                ['route' => 'finance.index', 'module' => 'finance', 'label' => 'Financeiro', 'icon' => 'wallet'],
            ],
        ],
        [
            'key' => 'knowledge',
            'label' => 'Conhecimento',
            'items' => [
                ['route' => 'docs.index', 'module' => 'docs', 'label' => 'Biblioteca técnica', 'icon' => 'book'],
            ],
        ],
        [
            'key' => 'management',
            'label' => 'Gestão',
            'items' => [
                ['route' => 'users.index', 'module' => 'users', 'label' => 'Usuários', 'icon' => 'users'],
                ['route' => 'teams.index', 'label' => 'Equipes', 'icon' => 'teams', 'requires_verified' => true],
                ['route' => 'teams.edit', 'params' => ['team' => $currentTeam?->slug], 'active' => ['teams.edit', 'teams.update'], 'label' => 'Permissões', 'icon' => 'permissions', 'requires_verified' => true, 'requires_team' => true],
            ],
        ],
        [
            'key' => 'system',
            'label' => 'Sistema',
            'items' => [
                ['route' => 'profile.edit', 'active' => ['profile.*', 'security.*', 'appearance.*'], 'label' => 'Configurações', 'icon' => 'settings'],
            ],
        ],
    ];
    $navigationGroups = collect($navigationGroups)
        ->map(function (array $group) use ($currentUser, $currentTeam): array {
            $group['items'] = collect($group['items'])
                ->filter(function (array $item) use ($currentUser, $currentTeam): bool {
                    if (isset($item['module']) && ! $currentUser->allowed($item['module'], 'view')) {
                        return false;
                    }
                    if (($item['requires_verified'] ?? false) && ! $currentUser->hasVerifiedEmail()) {
                        return false;
                    }
                    if (($item['requires_team'] ?? false) && ! $currentTeam) {
                        return false;
                    }

                    return true;
                })
                ->values()
                ->all();

            return $group;
        })
        ->filter(fn (array $group): bool => $group['items'] !== [])
        ->values();
    $currentPage = $title ?? 'PhoneTech Pro';
    $roleLabels = ['admin' => 'Administrador', 'tecnico' => 'Técnico', 'atendente' => 'Atendente'];
@endphp
<div class="pt-app" id="phoneTechApp">
    <aside class="pt-sidebar" id="phoneTechSidebar" aria-label="Navegação principal">
        <div class="pt-brand">
            <span class="pt-brand-mark"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 3h8a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8"/><path d="M10 6h4M11 18h2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m13.7 9-3.4 3h3l-1 3 3.4-3h-3l1-3Z" fill="currentColor"/></svg></span>
            <span class="pt-brand-copy"><span class="pt-brand-name">PhoneTech Pro</span><span class="pt-brand-caption">Service management</span></span>
            <button class="pt-collapse" id="sidebarCollapse" type="button" aria-label="Recolher menu" title="Recolher menu" aria-expanded="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        </div>
        <nav class="pt-nav" aria-label="Menu principal">
            @foreach($navigationGroups as $navigationGroup)
                @php
                    $groupIsActive = collect($navigationGroup['items'])->contains(function (array $item): bool {
                        $activePatterns = $item['active'] ?? [isset($item['module']) ? $item['module'].'.*' : $item['route']];

                        return request()->routeIs(...$activePatterns);
                    });
                @endphp
                <section class="pt-nav-group" data-nav-group="{{ $navigationGroup['key'] }}" data-current="{{ $groupIsActive ? 'true' : 'false' }}">
                    <button class="pt-nav-group-toggle" type="button" aria-expanded="true" aria-controls="nav-group-{{ $navigationGroup['key'] }}">
                        <span class="pt-nav-label">{{ $navigationGroup['label'] }}</span>
                        <svg class="pt-nav-chevron" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m7 10 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div class="pt-nav-items" id="nav-group-{{ $navigationGroup['key'] }}">
                        @foreach($navigationGroup['items'] as $navigationItem)
                            @php
                                $activePatterns = $navigationItem['active'] ?? [isset($navigationItem['module']) ? $navigationItem['module'].'.*' : $navigationItem['route']];
                                $isActive = request()->routeIs(...$activePatterns);
                            @endphp
                            <a class="pt-nav-link {{ $isActive ? 'is-active' : '' }}" href="{{ route($navigationItem['route'], $navigationItem['params'] ?? []) }}" title="{{ $navigationItem['label'] }}" aria-current="{{ $isActive ? 'page' : 'false' }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    @switch($navigationItem['icon'])
                                        @case('dashboard')<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/>@break
                                        @case('orders')<path d="M8 4h8l3 3v13H5V4h3Z"/><path d="M8 4v4h8V4M8 12h8M8 16h5"/>@break
                                        @case('users')<path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM16 4.2a3.5 3.5 0 0 1 0 6.8M17 15h.5a3.5 3.5 0 0 1 3.5 3.5V20"/>@break
                                        @case('device')<rect x="6" y="2.5" width="12" height="19" rx="2"/><path d="M10 5h4M11 18h2"/>@break
                                        @case('box')<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 8 9 5 9-5M3 8v9l9 5 9-5V8M12 13v9"/>@break
                                        @case('wallet')<rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 9h18M16 15h2M6 5V3h12v2"/>@break
                                        @case('book')<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22V5.5Z"/><path d="M4 18a2 2 0 0 1 2-2h14M8 7h8M8 11h7"/>@break
                                        @case('teams')<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1H3ZM16 5.5a3 3 0 0 1 0 5.8M18 14a5 5 0 0 1 3 4.6V20h-3"/>@break
                                        @case('permissions')<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>@break
                                        @case('settings')<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1a1.7 1.7 0 1 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 1 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 1 1-2.4-2.4l.1-.1A1.7 1.7 0 0 0 4.2 12H4a1.7 1.7 0 1 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 1 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 1 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 1 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 1 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"/>@break
                                    @endswitch
                                </svg>
                                <span class="pt-nav-text">{{ $navigationItem['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </nav>
        <div class="pt-side-user">
            <a class="pt-avatar" href="{{ route('profile.edit') }}" aria-label="Meu perfil">@if($currentUser->avatar_path)<img src="{{ route('profile.avatar') }}" alt="Foto de {{ $currentUser->name }}">@else{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}@endif</a>
            <div class="pt-user-copy"><div class="pt-user-name">{{ $currentUser->name }}</div><div class="pt-user-role">{{ $roleLabels[$currentUser->role] ?? $currentUser->role }}</div></div>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="pt-logout" type="submit" aria-label="Sair" title="Sair"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button></form>
        </div>
    </aside>
    <div class="pt-mobile-backdrop" id="sidebarBackdrop"></div>
    <div class="pt-main">
        <header class="pt-topbar">
            <div class="pt-top-left">
                <button class="pt-mobile-toggle" id="mobileMenuToggle" type="button" aria-label="Abrir menu" aria-expanded="false"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path class="pt-menu-icon" d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path class="pt-close-icon" d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
                <div><div class="pt-crumb">PhoneTech Pro <span aria-hidden="true">/</span> Operação</div><div class="pt-page-name">{{ $currentPage }}</div></div>
            </div>
            <div class="pt-top-actions">
                <form class="pt-search" role="search" method="get" action="{{ route('orders.index') }}">
                    <button class="pt-search-submit" type="submit" aria-label="Buscar ordens"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar ordens..." aria-label="Buscar ordens de serviço">
                </form>
                @if(isset($orderStats))
                    <a class="pt-icon-button" href="{{ route('orders.index') }}" aria-label="Ordens aguardando ação" title="Ordens aguardando ação"><svg width="17" height="17" viewBox="0 0 24 24" fill="none"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>@if($orderStats['awaiting'] > 0)<span class="pt-notice-dot"></span>@endif</a>
                    <a class="pt-icon-button" href="{{ route('profile.edit') }}" aria-label="Configurações do perfil" title="Configurações do perfil"><svg width="17" height="17" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7"/><path d="M4 21a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></a>
                @else
                    <a class="pt-icon-button" href="{{ route('profile.edit') }}" aria-label="Meu perfil" title="Meu perfil"><svg width="17" height="17" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7"/><path d="M4 21a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></a>
                @endif
                <a class="pt-profile" href="{{ route('profile.edit') }}" aria-label="Meu perfil"><span class="pt-avatar">@if($currentUser->avatar_path)<img src="{{ route('profile.avatar') }}" alt="Foto de {{ $currentUser->name }}">@else{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}@endif</span><span class="pt-profile-copy"><span class="pt-profile-name">{{ $currentUser->name }}</span><span class="pt-profile-role">{{ $roleLabels[$currentUser->role] ?? $currentUser->role }}</span></span></a>
            </div>
        </header>
        <main class="pt-main-content">
            @if(session('ok') || session('status'))<div class="pt-alert" role="status">{{ session('ok') ?? session('status') }}</div>@endif
            @if($errors->any())<div class="pt-alert pt-alert-error" role="alert"><ul style="margin:0;padding-left:18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </main>
    </div>
</div>
@if(session('remember_authenticated_account'))
<script>
    (() => {
        try {
            const storageKey = 'phonetech.remembered-accounts';
            const account = {
                id: @json($currentUser->public_id),
                name: @json($currentUser->name),
                username: @json($currentUser->username),
                identity: @json($currentUser->username ?: $currentUser->email),
                thumbnail: null,
            };
            const stored = JSON.parse(localStorage.getItem(storageKey) || '[]');
            const accounts = Array.isArray(stored) ? stored : [];
            localStorage.setItem(storageKey, JSON.stringify([
                account,
                ...accounts.filter((saved) => saved.id !== account.id),
            ].slice(0, 5)));
        } catch {
            // Account remembering is optional; login remains available.
        }
    })();
</script>
@endif
<script>
    (() => {
        const app = document.getElementById('phoneTechApp');
        const collapse = document.getElementById('sidebarCollapse');
        const mobileToggle = document.getElementById('mobileMenuToggle');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!app) return;

        const sidebarStorageKey = 'phonetech-sidebar-collapsed';
        const groupStorageKey = 'phonetech-sidebar-groups';
        const desktopQuery = window.matchMedia('(min-width: 901px)');
        const readStorage = (key, fallback = null) => {
            try {
                return window.localStorage.getItem(key) ?? fallback;
            } catch {
                return fallback;
            }
        };
        const writeStorage = (key, value) => {
            try {
                window.localStorage.setItem(key, value);
            } catch {
                // Navigation remains usable when browser storage is disabled.
            }
        };
        const setCollapsed = (collapsed) => {
            app.classList.toggle('is-collapsed', collapsed && desktopQuery.matches);
            collapse?.setAttribute('aria-expanded', String(!collapsed));
            collapse?.setAttribute('aria-label', collapsed ? 'Expandir menu' : 'Recolher menu');
            collapse?.setAttribute('title', collapsed ? 'Expandir menu' : 'Recolher menu');
        };
        const applyViewport = () => {
            setCollapsed(readStorage(sidebarStorageKey) === 'true');
            if (!desktopQuery.matches) closeMobileMenu();
        };
        const groups = [...app.querySelectorAll('[data-nav-group]')];
        let savedGroups = {};
        try {
            savedGroups = JSON.parse(readStorage(groupStorageKey, '{}')) || {};
        } catch {
            savedGroups = {};
        }

        const setGroupOpen = (group, open, persist = false) => {
            const toggle = group.querySelector('.pt-nav-group-toggle');
            const items = group.querySelector('.pt-nav-items');
            const isCurrent = group.dataset.current === 'true';
            const expanded = isCurrent || open;
            group.dataset.open = String(expanded);
            toggle?.setAttribute('aria-expanded', String(expanded));
            if (items) items.hidden = !expanded;

            if (persist && !isCurrent) {
                savedGroups[group.dataset.navGroup] = open;
                writeStorage(groupStorageKey, JSON.stringify(savedGroups));
            }
        };

        groups.forEach((group) => {
            const storedState = savedGroups[group.dataset.navGroup];
            setGroupOpen(group, typeof storedState === 'boolean' ? storedState : true);
            group.querySelector('.pt-nav-group-toggle')?.addEventListener('click', () => {
                setGroupOpen(group, group.dataset.open !== 'true', true);
            });
        });

        const closeMobileMenu = () => {
            app.classList.remove('mobile-open');
            mobileToggle?.setAttribute('aria-expanded', 'false');
            mobileToggle?.setAttribute('aria-label', 'Abrir menu');
        };
        const openMobileMenu = () => {
            app.classList.add('mobile-open');
            mobileToggle?.setAttribute('aria-expanded', 'true');
            mobileToggle?.setAttribute('aria-label', 'Fechar menu');
        };

        applyViewport();
        desktopQuery.addEventListener('change', applyViewport);
        collapse?.addEventListener('click', () => {
            const collapsed = !app.classList.contains('is-collapsed');
            writeStorage(sidebarStorageKey, String(collapsed));
            setCollapsed(collapsed);
        });
        mobileToggle?.addEventListener('click', () => {
            app.classList.contains('mobile-open') ? closeMobileMenu() : openMobileMenu();
        });
        backdrop?.addEventListener('click', closeMobileMenu);
        app.querySelectorAll('.pt-nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (!desktopQuery.matches) closeMobileMenu();
            });
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeMobileMenu();
        });
    })();
</script>
@endauth
</body>
</html>
