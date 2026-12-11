@extends('layout')

@section('title', 'Ordens de serviço')

@section('content')
<style>
    .orders-page{--ink:#18283e;--muted:#7f8ea3;--line:#e8edf4;display:grid;gap:22px;animation:orders-enter .45s ease both}
    @keyframes orders-enter{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
    .orders-hero{position:relative;display:flex;min-height:218px;align-items:center;justify-content:space-between;gap:25px;overflow:hidden;padding:30px clamp(22px,4vw,45px);border:1px solid #ffffff20;border-radius:25px;background:radial-gradient(circle at 92% 15%,#20d7ef36 0,transparent 20rem),linear-gradient(115deg,#082957 0%,#0d4e8c 50%,#087a92 100%);color:#fff;box-shadow:0 20px 50px #063b7026}
    .orders-hero:before,.orders-hero:after{position:absolute;content:"";pointer-events:none}.orders-hero:before{right:11%;top:-150px;width:340px;height:340px;border:1px solid #b7f5ff20;border-radius:50%;box-shadow:0 0 0 35px #b7f5ff08,0 0 0 75px #b7f5ff05}.orders-hero:after{right:30%;bottom:-90px;width:220px;height:220px;border:1px solid #b7f5ff18;border-radius:50%}
    .orders-hero-copy,.orders-hero-side{position:relative;z-index:1}.orders-kicker{display:inline-flex;align-items:center;gap:8px;color:#aeefff;font-size:10px;font-weight:800;letter-spacing:.18em;text-transform:uppercase}.orders-kicker:before{width:7px;height:7px;border-radius:50%;background:#48e2da;box-shadow:0 0 12px #48e2da;content:""}.orders-hero h1{margin:13px 0 8px;color:#fff;font-size:clamp(23px,3vw,33px);font-weight:760;letter-spacing:-.045em}.orders-hero p{max-width:560px;margin:0;color:#d1e7f8;font-size:13px;line-height:1.7}.orders-hero-chips{display:flex;flex-wrap:wrap;gap:9px;margin-top:20px}.orders-hero-chip{display:inline-flex;align-items:center;gap:7px;padding:8px 11px;border:1px solid #d8f7ff30;border-radius:10px;background:#e6faff12;color:#eaf9ff;font-size:11px;font-weight:650}.orders-hero-chip strong{color:#fff;font-size:13px}.orders-primary{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:45px;padding:0 17px;border:1px solid #ffffff40;border-radius:13px;background:linear-gradient(120deg,#20bce2,#29d3c7);color:#06304a;font-size:12px;font-weight:800;box-shadow:0 10px 24px #003d5d42;transition:transform .2s ease,box-shadow .2s ease}.orders-primary:hover{transform:translateY(-2px);box-shadow:0 14px 30px #003d5d55}.orders-hero-note{margin-top:12px;color:#b9d9eb;font-size:10px;text-align:center}
    .orders-metrics{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:13px}.orders-metric{position:relative;display:flex;min-height:123px;align-items:flex-start;gap:13px;overflow:hidden;padding:17px;border:1px solid #e8edf4;border-radius:18px;background:#fff;box-shadow:0 5px 16px #102b4b08;transition:transform .2s ease,box-shadow .2s ease}.orders-metric:hover{transform:translateY(-4px);box-shadow:0 14px 28px #102b4b12}.orders-metric-icon{display:grid;width:39px;height:39px;flex:none;place-items:center;border-radius:12px}.orders-metric-icon.blue{background:#eaf3ff;color:#2c79d7}.orders-metric-icon.cyan{background:#e7fbfc;color:#0795a7}.orders-metric-icon.amber{background:#fff6e6;color:#c48119}.orders-metric-icon.green{background:#e9f9ef;color:#1d9b5a}.orders-metric-icon.violet{background:#f2edff;color:#805bd5}.orders-metric-label{margin-top:2px;color:#8290a3;font-size:10px;font-weight:750;letter-spacing:.07em;text-transform:uppercase}.orders-metric-value{margin-top:8px;color:#18283e;font-size:clamp(19px,2.1vw,25px);font-weight:780;letter-spacing:-.05em;white-space:nowrap}.orders-metric-sub{margin-top:4px;color:#a0aaba;font-size:10px}
    .orders-panel{overflow:hidden;border:1px solid #e5ebf2;border-radius:21px;background:#fff;box-shadow:0 9px 30px #102b4b08}.orders-panel-head{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:21px 23px 15px}.orders-panel-title{margin:0;color:#1b2b42;font-size:16px;font-weight:760;letter-spacing:-.025em}.orders-panel-copy{margin:5px 0 0;color:#94a0b0;font-size:11px}.orders-count-pill{padding:7px 10px;border:1px solid #e2eaf2;border-radius:9px;background:#f8fafc;color:#607087;font-size:10px;font-weight:700;white-space:nowrap}
    .order-filters{display:grid;grid-template-columns:minmax(180px,1.5fr) minmax(155px,1fr) minmax(140px,.8fr) minmax(140px,.8fr) auto auto;align-items:end;gap:10px;padding:0 23px 17px}.order-filter label{display:block;margin-bottom:6px;color:#718198;font-size:10px;font-weight:750}.order-filter input,.order-filter select{width:100%;height:39px;padding:0 11px;border:1px solid #e1e8f0;border-radius:10px;outline:none;background:#fbfcfe;color:#32445e;font-size:11px}.order-filter input:focus,.order-filter select:focus{border-color:#74c7e7;box-shadow:0 0 0 3px #d9f5ff}.order-filter-submit,.order-filter-reset{display:inline-flex;height:39px;align-items:center;justify-content:center;gap:7px;padding:0 13px;border:1px solid #dbe5ef;border-radius:10px;background:#fff;color:#465b74;font-size:11px;font-weight:700;white-space:nowrap;cursor:pointer}.order-filter-submit{border-color:#0878bd;background:#0878bd;color:white}.order-filter-submit:hover{background:#066aa9}.order-filter-reset:hover{background:#f5f8fb}
    .orders-table-wrap{overflow-x:auto;border-top:1px solid #edf1f5}.orders-table{width:100%;border-collapse:collapse;text-align:left}.orders-table thead{background:#f8fafc}.orders-table th{padding:12px 16px;color:#8996a8;font-size:9px;font-weight:800;letter-spacing:.11em;text-transform:uppercase;white-space:nowrap}.orders-table th:first-child,.orders-table td:first-child{padding-left:23px}.orders-table th:last-child,.orders-table td:last-child{padding-right:23px}.orders-table td{padding:14px 16px;border-top:1px solid #eff2f6;color:#46566b;font-size:11px;vertical-align:middle}.orders-table tbody tr{transition:background .15s}.orders-table tbody tr:hover{background:#f9fcff}.order-number{color:#1875b9;font-size:11px;font-weight:800}.order-client{color:#24364d;font-size:11px;font-weight:750}.order-subline{margin-top:4px;color:#9aa6b5;font-size:10px}.order-device{color:#41536a;font-weight:650}.order-date{white-space:nowrap;color:#69798d}.order-value{white-space:nowrap;color:#24364d;font-weight:800}.order-status{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border:1px solid transparent;border-radius:999px;font-size:9px;font-weight:750;white-space:nowrap}.order-status:before{width:6px;height:6px;border-radius:50%;background:currentColor;content:""}.order-status.waiting{border-color:#f8e7bd;background:#fff8e9;color:#ab7416}.order-status.progress{border-color:#cfe8ff;background:#eff8ff;color:#1974b9}.order-status.parts{border-color:#ffdfc8;background:#fff5ec;color:#c26920}.order-status.done{border-color:#ccebd6;background:#effaf2;color:#27834b}.order-status.canceled{border-color:#f6d3d3;background:#fff1f1;color:#c44d4d}.order-status.neutral{border-color:#e1e7ed;background:#f5f7f9;color:#758397}.order-actions{display:flex;align-items:center;gap:6px}.order-action{display:grid;width:30px;height:30px;place-items:center;border:1px solid #e5ebf1;border-radius:9px;background:white;color:#60738b;transition:.15s}.order-action:hover{border-color:#a9d9ec;background:#f2fbff;color:#0879ae}.order-action.danger{color:#b97171}.order-action.danger:hover{border-color:#f1caca;background:#fff4f4;color:#c33d3d}.order-action-form{display:inline-flex}.orders-empty{padding:48px 20px;text-align:center}.orders-empty-icon{display:inline-grid;width:55px;height:55px;place-items:center;border-radius:17px;background:#edf7ff;color:#2687c4}.orders-empty h3{margin:13px 0 5px;color:#2a3c54;font-size:14px}.orders-empty p{margin:0;color:#8c9aad;font-size:11px}.orders-pagination{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:15px 23px;border-top:1px solid #edf1f5}.orders-pagination-copy{color:#8a98a9;font-size:10px}.orders-pagination nav{display:flex;align-items:center;gap:4px}.orders-pagination nav span,.orders-pagination nav a{display:inline-flex;min-width:30px;height:30px;align-items:center;justify-content:center;padding:0 8px;border:1px solid #e6ebf1;border-radius:8px;background:white;color:#62748a;font-size:10px}.orders-pagination nav [aria-current=page] span{border-color:#1689c5;background:#1689c5;color:white}.orders-pagination nav a:hover{border-color:#9bd5ec;color:#0879ae}.orders-mobile-list{display:none}
    @media(max-width:1200px){.orders-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}.order-filters{grid-template-columns:repeat(3,minmax(0,1fr))}.order-filter:first-child{grid-column:span 3}}
    @media(max-width:760px){.orders-page{gap:15px}.orders-hero{min-height:0;align-items:flex-start;flex-direction:column;padding:24px 21px;border-radius:19px}.orders-hero-side{display:flex;width:100%;align-items:center;gap:12px}.orders-hero-note{margin:0}.orders-metrics{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.orders-metric{min-height:108px;gap:10px;padding:13px}.orders-metric-icon{width:34px;height:34px}.orders-metric-label{font-size:9px}.orders-metric-sub{font-size:9px}.orders-panel-head{padding:17px 16px 13px}.order-filters{grid-template-columns:repeat(2,minmax(0,1fr));padding:0 16px 15px}.order-filter:first-child{grid-column:span 2}.order-filter-submit,.order-filter-reset{width:100%}.orders-table-wrap{display:none}.orders-mobile-list{display:grid;gap:10px;padding:0 12px 12px}.orders-mobile-card{padding:15px;border:1px solid #e8edf3;border-radius:15px;background:#fff;box-shadow:0 3px 10px #1a395309}.orders-mobile-top,.orders-mobile-bottom{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.orders-mobile-top .order-client{font-size:12px}.orders-mobile-details{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px;padding:12px 0;border-top:1px solid #edf1f5;border-bottom:1px solid #edf1f5}.orders-mobile-label{display:block;margin-bottom:5px;color:#96a2b1;font-size:9px;font-weight:750;letter-spacing:.07em;text-transform:uppercase}.orders-mobile-bottom{align-items:center;padding-top:12px}.orders-mobile-bottom .order-actions{margin-left:auto}.orders-pagination{padding:13px 15px}.orders-pagination-copy{max-width:50%;line-height:1.5}}
    @media(max-width:420px){.orders-metrics{grid-template-columns:1fr 1fr}.orders-metric{display:block}.orders-metric-value{font-size:19px}.order-filters{gap:8px}.order-filter input,.order-filter select{font-size:10px}.orders-pagination{align-items:flex-start;flex-direction:column}.orders-pagination-copy{max-width:none}}
    @media(prefers-reduced-motion:reduce){.orders-page{animation:none}}
</style>

@php
    $statusTone = [
        'aguardando_avaliacao' => 'waiting',
        'aguardando_aprovacao' => 'waiting',
        'em_analise' => 'progress',
        'em_manutencao' => 'progress',
        'em_teste' => 'progress',
        'aguardando_peca' => 'parts',
        'concluido' => 'done',
        'pronto_para_retirada' => 'done',
        'entregue' => 'done',
        'cancelado' => 'canceled',
    ];
    $canCreateOrders = auth()->user()->allowed('orders', 'create');
    $canEditOrders = auth()->user()->allowed('orders', 'edit');
    $canDeleteOrders = auth()->user()->allowed('orders', 'delete');
@endphp

<div class="orders-page">
    <section class="orders-hero">
        <div class="orders-hero-copy">
            <span class="orders-kicker">Painel de assistência técnica</span>
            <h1>Central de Ordens de Serviço</h1>
            <p>Acompanhe cada reparo, organize a operação da bancada e mantenha sua equipe conectada ao andamento de cada aparelho.</p>
            <div class="orders-hero-chips">
                <span class="orders-hero-chip"><strong>{{ number_format($orderStats['total'], 0, ',', '.') }}</strong> ordens cadastradas</span>
                <span class="orders-hero-chip"><strong>{{ number_format($orderStats['in_progress'], 0, ',', '.') }}</strong> em andamento</span>
                <span class="orders-hero-chip"><strong>{{ number_format($orderStats['awaiting'], 0, ',', '.') }}</strong> aguardando ação</span>
            </div>
        </div>
        @if($canCreateOrders)
            <div class="orders-hero-side">
                <a class="orders-primary" href="{{ route('orders.create') }}"><svg width="17" height="17" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>Nova Ordem de Serviço</a>
                <span class="orders-hero-note">Cadastro integrado à sua operação</span>
            </div>
        @endif
    </section>

    <section class="orders-metrics" aria-label="Indicadores das ordens">
        <article class="orders-metric"><span class="orders-metric-icon blue"><svg width="19" height="19" viewBox="0 0 24 24" fill="none"><path d="M7 3h8l4 4v14H5V3h2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><div class="orders-metric-label">Total de ordens</div><div class="orders-metric-value">{{ number_format($orderStats['total'], 0, ',', '.') }}</div><div class="orders-metric-sub">Registros no sistema</div></div></article>
        <article class="orders-metric"><span class="orders-metric-icon cyan"><svg width="19" height="19" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><div class="orders-metric-label">Em andamento</div><div class="orders-metric-value">{{ number_format($orderStats['in_progress'], 0, ',', '.') }}</div><div class="orders-metric-sub">Análise e manutenção</div></div></article>
        <article class="orders-metric"><span class="orders-metric-icon amber"><svg width="19" height="19" viewBox="0 0 24 24" fill="none"><path d="M12 3 2.8 19h18.4L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M12 9v4M12 16.5h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span><div><div class="orders-metric-label">Aguardando</div><div class="orders-metric-value">{{ number_format($orderStats['awaiting'], 0, ',', '.') }}</div><div class="orders-metric-sub">Avaliação, aprovação ou peça</div></div></article>
        <article class="orders-metric"><span class="orders-metric-icon green"><svg width="19" height="19" viewBox="0 0 24 24" fill="none"><path d="m5 12 4 4L19 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5"/></svg></span><div><div class="orders-metric-label">Concluídas</div><div class="orders-metric-value">{{ number_format($orderStats['completed'], 0, ',', '.') }}</div><div class="orders-metric-sub">Concluídas e entregues</div></div></article>
        <article class="orders-metric"><span class="orders-metric-icon violet"><svg width="19" height="19" viewBox="0 0 24 24" fill="none"><path d="M3 7h18M5 3h14a2 2 0 0 1 2 2v14H3V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7"/><path d="M7 15h3M7 11h10" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><div class="orders-metric-label">Faturamento fechado</div><div class="orders-metric-value">R$ {{ number_format($orderStats['revenue'], 2, ',', '.') }}</div><div class="orders-metric-sub">Ordens concluídas e entregues</div></div></article>
    </section>

    <section class="orders-panel">
        <div class="orders-panel-head">
            <div><h2 class="orders-panel-title">Ordens registradas</h2><p class="orders-panel-copy">Pesquise e filtre as ordens da sua assistência.</p></div>
            <span class="orders-count-pill">{{ number_format($items->total(), 0, ',', '.') }} resultado(s)</span>
        </div>
        <form class="order-filters" method="get" action="{{ route('orders.index') }}">
            <div class="order-filter"><label for="order-search">Pesquisa</label><input id="order-search" name="q" type="search" value="{{ request('q') }}" placeholder="OS, defeito ou status"></div>
            <div class="order-filter"><label for="order-status">Status</label><select id="order-status" name="status"><option value="">Todos os status</option>@foreach($statusOptions as $statusKey => $statusLabel)<option value="{{ $statusKey }}" @selected(request('status') === $statusKey)>{{ $statusLabel }}</option>@endforeach</select></div>
            <div class="order-filter"><label for="order-from">Entrada a partir de</label><input id="order-from" type="date" name="from" value="{{ request('from') }}"></div>
            <div class="order-filter"><label for="order-to">Entrada até</label><input id="order-to" type="date" name="to" value="{{ request('to') }}"></div>
            <button class="order-filter-submit" type="submit"><svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="m20 20-4.2-4.2M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>Filtrar</button>
            @if(request()->filled('q') || request()->filled('status') || request()->filled('from') || request()->filled('to'))<a class="order-filter-reset" href="{{ route('orders.index') }}">Limpar</a>@else<button class="order-filter-reset" type="reset">Limpar</button>@endif
        </form>

        <div class="orders-table-wrap">
            <table class="orders-table">
                <thead><tr><th>Ordem</th><th>Cliente</th><th>Aparelho</th><th>Técnico</th><th>Entrada</th><th>Status</th><th>Valor</th><th>Ações</th></tr></thead>
                <tbody>
                @forelse($items as $item)
                    @php
                        $statusLabel = $statusOptions[$item->status] ?? ucfirst(str_replace('_', ' ', $item->status));
                    @endphp
                    <tr>
                        <td><span class="order-number">OS-{{ str_pad((string) $item->id, 5, '0', STR_PAD_LEFT) }}</span></td>
                        <td><div class="order-client">{{ $item->client?->name ?? 'Cliente removido' }}</div><div class="order-subline">{{ $item->reported_defect }}</div></td>
                        <td><span class="order-device">{{ $item->device_display }}</span></td>
                        <td>{{ $item->technician?->name ?? 'Não atribuído' }}</td>
                        <td class="order-date">{{ $item->created_at_display }}</td>
                        <td><span class="order-status {{ $statusTone[$item->status] ?? 'neutral' }}">{{ $statusLabel }}</span></td>
                        <td class="order-value">{{ $item->total_display }}</td>
                        <td><div class="order-actions">
                            <a class="order-action" href="{{ route('orders.show', $item->id) }}" aria-label="Visualizar ordem OS-{{ $item->id }}" title="Visualizar"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7"/></svg></a>
                            @if($canEditOrders)<a class="order-action" href="{{ route('orders.edit', $item->id) }}" aria-label="Editar ordem OS-{{ $item->id }}" title="Editar"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="m14 5 5 5M4 20l4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></a>@endif
                            @if($canDeleteOrders)<form class="order-action-form" method="post" action="{{ route('orders.destroy', $item->id) }}" onsubmit="return confirm('Excluir esta ordem de serviço?')">@csrf @method('DELETE')<button class="order-action danger" type="submit" aria-label="Excluir ordem OS-{{ $item->id }}" title="Excluir"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button></form>@endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="orders-empty"><span class="orders-empty-icon"><svg width="23" height="23" viewBox="0 0 24 24" fill="none"><path d="M7 3h8l4 4v14H5V3h2Z" stroke="currentColor" stroke-width="1.7"/><path d="M9 13h6M9 17h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><h3>Nenhuma ordem encontrada</h3><p>Ajuste os filtros ou registre uma nova ordem de serviço.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="orders-mobile-list">
            @forelse($items as $item)
                @php
                    $statusLabel = $statusOptions[$item->status] ?? ucfirst(str_replace('_', ' ', $item->status));
                @endphp
                <article class="orders-mobile-card">
                    <div class="orders-mobile-top"><div><div class="order-number">OS-{{ str_pad((string) $item->id, 5, '0', STR_PAD_LEFT) }}</div><div class="order-client" style="margin-top:6px">{{ $item->client?->name ?? 'Cliente removido' }}</div><div class="order-subline">{{ $item->reported_defect }}</div></div><span class="order-status {{ $statusTone[$item->status] ?? 'neutral' }}">{{ $statusLabel }}</span></div>
                    <div class="orders-mobile-details"><div><span class="orders-mobile-label">Aparelho</span><span class="order-device">{{ $item->device_display }}</span></div><div><span class="orders-mobile-label">Técnico</span>{{ $item->technician?->name ?? 'Não atribuído' }}</div><div><span class="orders-mobile-label">Entrada</span>{{ $item->created_at_display }}</div><div><span class="orders-mobile-label">Valor</span><span class="order-value">{{ $item->total_display }}</span></div></div>
                    <div class="orders-mobile-bottom"><a class="order-action" href="{{ route('orders.show', $item->id) }}" aria-label="Visualizar ordem OS-{{ $item->id }}" title="Visualizar"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7"/></svg></a><div class="order-actions">@if($canEditOrders)<a class="order-action" href="{{ route('orders.edit', $item->id) }}" aria-label="Editar ordem OS-{{ $item->id }}"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="m14 5 5 5M4 20l4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Z" stroke="currentColor" stroke-width="1.7"/></svg></a>@endif @if($canDeleteOrders)<form class="order-action-form" method="post" action="{{ route('orders.destroy', $item->id) }}" onsubmit="return confirm('Excluir esta ordem de serviço?')">@csrf @method('DELETE')<button class="order-action danger" type="submit" aria-label="Excluir ordem OS-{{ $item->id }}"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3" stroke="currentColor" stroke-width="1.7"/></svg></button></form>@endif</div></div>
                </article>
            @empty
                <div class="orders-empty"><h3>Nenhuma ordem encontrada</h3><p>Ajuste os filtros ou registre uma nova ordem.</p></div>
            @endforelse
        </div>

        <div class="orders-pagination"><span class="orders-pagination-copy">Exibindo {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} de {{ number_format($items->total(), 0, ',', '.') }} ordens</span><div>{{ $items->links('pagination::simple-tailwind') }}</div></div>
    </section>
</div>
@endsection
