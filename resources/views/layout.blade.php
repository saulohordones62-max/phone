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
    $navigationGroups = [
        'Atendimento' => [
            ['route' => 'orders.index', 'module' => 'orders', 'label' => 'Ordens de serviço', 'icon' => 'orders'],
            ['route' => 'clients.index', 'module' => 'clients', 'label' => 'Clientes', 'icon' => 'users'],
            ['route' => 'devices.index', 'module' => 'devices', 'label' => 'Aparelhos', 'icon' => 'device'],
        ],
        'Operação' => [
            ['route' => 'products.index', 'module' => 'products', 'label' => 'Estoque e produtos', 'icon' => 'box'],
            ['route' => 'finance.index', 'module' => 'finance', 'label' => 'Financeiro', 'icon' => 'wallet'],
        ],
        'Gestão' => [
            ['route' => 'docs.index', 'module' => 'docs', 'label' => 'Biblioteca técnica', 'icon' => 'book'],
            ['route' => 'users.index', 'module' => 'users', 'label' => 'Usuários', 'icon' => 'users'],
        ],
    ];
    $currentPage = $title ?? 'PhoneTech Pro';
    $roleLabels = ['admin' => 'Administrador', 'tecnico' => 'Técnico', 'atendente' => 'Atendente'];
@endphp
<div class="pt-app" id="phoneTechApp">
    <aside class="pt-sidebar" id="phoneTechSidebar" aria-label="Navegação principal">
        <div class="pt-brand">
            <span class="pt-brand-mark"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 3h8a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8"/><path d="M10 6h4M11 18h2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m13.7 9-3.4 3h3l-1 3 3.4-3h-3l1-3Z" fill="currentColor"/></svg></span>
            <span class="pt-brand-copy"><span class="pt-brand-name">PhoneTech Pro</span><span class="pt-brand-caption">Service management</span></span>
            <button class="pt-collapse" id="sidebarCollapse" type="button" aria-label="Recolher menu"><svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        </div>
        <nav class="pt-nav">
            @foreach($navigationGroups as $group => $navigationItems)
                <section class="pt-nav-group">
                    <div class="pt-nav-label">{{ $group }}</div>
                    @foreach($navigationItems as $navigationItem)
                        @if($currentUser->allowed($navigationItem['module'], 'view'))
                            <a class="pt-nav-link {{ request()->routeIs($navigationItem['module'].'.*') ? 'is-active' : '' }}" href="{{ route($navigationItem['route']) }}" title="{{ $navigationItem['label'] }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    @switch($navigationItem['icon'])
                                        @case('orders')<path d="M8 4h8l3 3v13H5V4h3Z"/><path d="M8 4v4h8V4M8 12h8M8 16h5"/>@break
                                        @case('users')<path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM16 4.2a3.5 3.5 0 0 1 0 6.8M17 15h.5a3.5 3.5 0 0 1 3.5 3.5V20"/>@break
                                        @case('device')<rect x="6" y="2.5" width="12" height="19" rx="2"/><path d="M10 5h4M11 18h2"/>@break
                                        @case('box')<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 8 9 5 9-5M3 8v9l9 5 9-5V8M12 13v9"/>@break
                                        @case('wallet')<rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 9h18M16 15h2M6 5V3h12v2"/>@break
                                        @case('book')<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22V5.5Z"/><path d="M4 18a2 2 0 0 1 2-2h14M8 7h8M8 11h7"/>@break
                                    @endswitch
                                </svg>
                                <span class="pt-nav-text">{{ $navigationItem['label'] }}</span>
                            </a>
                        @endif
                    @endforeach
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
                <button class="pt-mobile-toggle" id="mobileMenuToggle" type="button" aria-label="Abrir menu"><svg width="19" height="19" viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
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
        const storageKey = 'phonetech-sidebar-collapsed';
        if (window.matchMedia('(min-width: 901px)').matches && localStorage.getItem(storageKey) === 'true') app.classList.add('is-collapsed');
        collapse?.addEventListener('click', () => {
            app.classList.toggle('is-collapsed');
            localStorage.setItem(storageKey, String(app.classList.contains('is-collapsed')));
        });
        const toggleMobileMenu = () => app.classList.toggle('mobile-open');
        mobileToggle?.addEventListener('click', toggleMobileMenu);
        backdrop?.addEventListener('click', () => app.classList.remove('mobile-open'));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') app.classList.remove('mobile-open');
        });
    })();
</script>
@endauth
</body>
</html>
