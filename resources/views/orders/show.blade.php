@extends('layout')

@section('title', 'Ordem OS-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT))

@section('content')
<style>
    .order-detail{display:grid;gap:18px;max-width:1120px;margin:0 auto;animation:detail-enter .35s ease both}@keyframes detail-enter{from{opacity:0;transform:translateY(7px)}to{opacity:1;transform:translateY(0)}}
    .order-detail-hero{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:24px 27px;border:1px solid #dceaf4;border-radius:20px;background:radial-gradient(circle at 90% 20%,#c5f5ff 0,transparent 19rem),linear-gradient(120deg,#fff,#f4fbff);box-shadow:0 9px 26px #102b4b08}.order-detail-kicker{color:#1289b4;font-size:10px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}.order-detail-hero h1{margin:8px 0 5px;color:#192b43;font-size:25px;letter-spacing:-.04em}.order-detail-hero p{margin:0;color:#7c8ca1;font-size:12px}.order-detail-actions{display:flex;gap:8px}.order-detail-button{display:inline-flex;min-height:38px;align-items:center;justify-content:center;padding:0 13px;border:1px solid #dfe8f0;border-radius:10px;background:white;color:#496078;font-size:11px;font-weight:750}.order-detail-button.primary{border-color:#0878bd;background:#0878bd;color:white}.order-detail-card{padding:22px;border:1px solid #e5ebf2;border-radius:18px;background:white;box-shadow:0 6px 20px #102b4b07}.order-detail-card h2{margin:0 0 17px;color:#23364e;font-size:14px}.order-detail-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:19px}.order-detail-label{display:block;margin-bottom:6px;color:#8997a9;font-size:9px;font-weight:800;letter-spacing:.09em;text-transform:uppercase}.order-detail-value{color:#33475f;font-size:12px;font-weight:650;overflow-wrap:anywhere}.order-detail-value.long{line-height:1.7;font-weight:450}.order-detail-total{color:#087fa9;font-size:20px;font-weight:800}.order-detail-status{display:inline-flex;padding:6px 10px;border-radius:999px;background:#eaf8f1;color:#258354;font-size:10px;font-weight:800}
    .order-status-update{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) auto;align-items:end;gap:12px}.order-status-update label{display:grid;gap:6px;color:#66788f;font-size:11px;font-weight:700}.order-status-update select,.order-status-update textarea{width:100%;min-height:40px;padding:9px 11px;border:1px solid #dfe7ef;border-radius:10px;background:#fff;color:#33475f;font:inherit}.order-status-update textarea{min-height:40px;resize:vertical}.order-status-update button{min-height:40px;padding:0 15px;border:0;border-radius:10px;background:#0878bd;color:#fff;font-size:11px;font-weight:750;cursor:pointer}.order-status-error{grid-column:1/-1;color:#b42318;font-size:12px}.order-timeline{display:grid;gap:0;margin:0;padding:0;list-style:none}.order-timeline-item{position:relative;display:grid;grid-template-columns:20px minmax(0,1fr);gap:12px;padding-bottom:22px}.order-timeline-item:not(:last-child):before{position:absolute;top:15px;bottom:0;left:7px;width:2px;background:#dbe8f2;content:""}.order-timeline-dot{z-index:1;width:16px;height:16px;border:4px solid #d9f3fb;border-radius:50%;background:#1289b4}.order-timeline-item:first-child .order-timeline-dot{border-color:#d9f5e4;background:#258354}.order-timeline-heading{display:flex;flex-wrap:wrap;align-items:center;gap:7px;color:#33475f;font-size:12px;font-weight:750}.order-timeline-time{margin-left:auto;color:#8997a9;font-size:10px;font-weight:500}.order-timeline-meta,.order-timeline-comment{margin-top:5px;color:#7c8ca1;font-size:11px;line-height:1.6}.order-timeline-comment{color:#52657d;overflow-wrap:anywhere}
    @media(max-width:650px){.order-detail-hero{align-items:flex-start;flex-direction:column;padding:19px}.order-detail-hero h1{font-size:21px}.order-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.order-detail-card{padding:17px}.order-detail-actions{width:100%}.order-detail-button{flex:1}.order-status-update{grid-template-columns:minmax(0,1fr)}.order-timeline-time{width:100%;margin-left:0}}
</style>
<div class="order-detail">
    <section class="order-detail-hero">
        <div><span class="order-detail-kicker">Detalhes da ordem</span><h1>OS-{{ str_pad((string) $order->id, 5, '0', STR_PAD_LEFT) }}</h1><p>Registrada em {{ $order->created_at?->format('d/m/Y H:i') ?? '—' }}</p></div>
        <div class="order-detail-actions"><a class="order-detail-button" href="{{ route('orders.index') }}">Voltar às ordens</a>@if(auth()->user()->allowed('orders', 'edit'))<a class="order-detail-button primary" href="{{ route('orders.edit', $order->id) }}">Editar ordem</a>@endif</div>
    </section>
    <section class="order-detail-card"><h2>Equipamento e atendimento</h2><div class="order-detail-grid">
        <div><span class="order-detail-label">Cliente</span><div class="order-detail-value">{{ $order->client?->name ?? 'Cliente removido' }}</div></div>
        <div><span class="order-detail-label">Aparelho</span><div class="order-detail-value">{{ $order->device_display }}</div></div>
        <div><span class="order-detail-label">Técnico responsável</span><div class="order-detail-value">{{ $order->technician?->name ?? 'Não atribuído' }}</div></div>
        <div><span class="order-detail-label">Status atual</span><span class="order-detail-status">{{ $statusOptions[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}</span></div>
        <div><span class="order-detail-label">Previsão de conclusão</span><div class="order-detail-value">{{ $order->expected_completion ? \Illuminate\Support\Carbon::parse($order->expected_completion)->format('d/m/Y') : 'Não informada' }}</div></div>
        <div><span class="order-detail-label">Valor total</span><div class="order-detail-total">{{ $order->total_display }}</div></div>
    </div></section>
    @if(auth()->user()->allowed('orders', 'edit'))
        <section class="order-detail-card">
            <h2>Atualizar andamento</h2>
            <form method="post" action="{{ route('orders.status.update', $order->id) }}" class="order-status-update">
                @csrf
                @method('patch')
                <label for="status">Nova etapa
                    <select id="status" name="status" required>
                        <option value="">Selecione a próxima etapa</option>
                        @foreach($statusOptions as $statusKey => $statusLabel)
                            @if($statusKey !== $order->status)
                                <option value="{{ $statusKey }}" @selected(old('status') === $statusKey)>{{ $statusLabel }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
                <label for="status_comment">Observação
                    <textarea id="status_comment" name="status_comment" maxlength="2000" rows="1" placeholder="Adicione um detalhe desta etapa">{{ old('status_comment') }}</textarea>
                </label>
                <button type="submit">Registrar etapa</button>
                @error('status')<span class="order-status-error" role="alert">{{ $message }}</span>@enderror
                @error('status_comment')<span class="order-status-error" role="alert">{{ $message }}</span>@enderror
            </form>
        </section>
    @endif
    <section class="order-detail-card">
        <h2>Histórico do reparo</h2>
        @if($order->statusHistories->isNotEmpty())
            <ol class="order-timeline">
                @foreach($order->statusHistories as $history)
                    <li class="order-timeline-item">
                        <span class="order-timeline-dot" aria-hidden="true"></span>
                        <div>
                            <div class="order-timeline-heading">
                                {{ $statusOptions[$history->to_status] ?? ucfirst(str_replace('_', ' ', $history->to_status)) }}
                                <time class="order-timeline-time" datetime="{{ $history->created_at?->toIso8601String() }}">{{ $history->created_at?->format('d/m/Y H:i') }}</time>
                            </div>
                            <p class="order-timeline-meta">
                                {{ $history->from_status ? 'Etapa anterior: '.($statusOptions[$history->from_status] ?? ucfirst(str_replace('_', ' ', $history->from_status))) : 'Abertura da ordem' }}
                                · {{ $history->user?->name ?? 'Sistema' }}
                            </p>
                            @if($history->comment)<p class="order-timeline-comment">{{ $history->comment }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="order-timeline-meta">Ainda não há etapas registradas para esta ordem.</p>
        @endif
    </section>
    <section class="order-detail-card"><h2>Relato e serviço</h2><div class="order-detail-grid">
        <div><span class="order-detail-label">Defeito relatado</span><div class="order-detail-value long">{{ $order->reported_defect }}</div></div>
        <div><span class="order-detail-label">Serviço solicitado</span><div class="order-detail-value long">{{ $order->requested_service ?: 'Não informado' }}</div></div>
        <div><span class="order-detail-label">Observações</span><div class="order-detail-value long">{{ $order->notes ?: 'Sem observações' }}</div></div>
    </div></section>
    <section class="order-detail-card"><h2>Composição do valor</h2><div class="order-detail-grid">
        <div><span class="order-detail-label">Mão de obra</span><div class="order-detail-value">R$ {{ number_format((float) $order->labor_cost, 2, ',', '.') }}</div></div>
        <div><span class="order-detail-label">Peças</span><div class="order-detail-value">R$ {{ number_format((float) $order->parts_cost, 2, ',', '.') }}</div></div>
        <div><span class="order-detail-label">Desconto</span><div class="order-detail-value">R$ {{ number_format((float) $order->discount, 2, ',', '.') }}</div></div>
    </div></section>
</div>
@endsection
