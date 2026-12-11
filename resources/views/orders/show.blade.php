@extends('layout')

@section('title', 'Ordem OS-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT))

@section('content')
<style>
    .order-detail{display:grid;gap:18px;max-width:1120px;margin:0 auto;animation:detail-enter .35s ease both}@keyframes detail-enter{from{opacity:0;transform:translateY(7px)}to{opacity:1;transform:translateY(0)}}
    .order-detail-hero{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:24px 27px;border:1px solid #dceaf4;border-radius:20px;background:radial-gradient(circle at 90% 20%,#c5f5ff 0,transparent 19rem),linear-gradient(120deg,#fff,#f4fbff);box-shadow:0 9px 26px #102b4b08}.order-detail-kicker{color:#1289b4;font-size:10px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}.order-detail-hero h1{margin:8px 0 5px;color:#192b43;font-size:25px;letter-spacing:-.04em}.order-detail-hero p{margin:0;color:#7c8ca1;font-size:12px}.order-detail-actions{display:flex;gap:8px}.order-detail-button{display:inline-flex;min-height:38px;align-items:center;justify-content:center;padding:0 13px;border:1px solid #dfe8f0;border-radius:10px;background:white;color:#496078;font-size:11px;font-weight:750}.order-detail-button.primary{border-color:#0878bd;background:#0878bd;color:white}.order-detail-card{padding:22px;border:1px solid #e5ebf2;border-radius:18px;background:white;box-shadow:0 6px 20px #102b4b07}.order-detail-card h2{margin:0 0 17px;color:#23364e;font-size:14px}.order-detail-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:19px}.order-detail-label{display:block;margin-bottom:6px;color:#8997a9;font-size:9px;font-weight:800;letter-spacing:.09em;text-transform:uppercase}.order-detail-value{color:#33475f;font-size:12px;font-weight:650;overflow-wrap:anywhere}.order-detail-value.long{line-height:1.7;font-weight:450}.order-detail-total{color:#087fa9;font-size:20px;font-weight:800}.order-detail-status{display:inline-flex;padding:6px 10px;border-radius:999px;background:#eaf8f1;color:#258354;font-size:10px;font-weight:800}
    @media(max-width:650px){.order-detail-hero{align-items:flex-start;flex-direction:column;padding:19px}.order-detail-hero h1{font-size:21px}.order-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.order-detail-card{padding:17px}.order-detail-actions{width:100%}.order-detail-button{flex:1}}
</style>
@php
    $statuses = [
        'aguardando_avaliacao' => 'Aguardando avaliação',
        'em_analise' => 'Em análise',
        'aguardando_aprovacao' => 'Aguardando aprovação',
        'aguardando_peca' => 'Aguardando peça',
        'em_manutencao' => 'Em manutenção',
        'concluido' => 'Concluída',
        'entregue' => 'Entregue',
        'cancelado' => 'Cancelada',
    ];
@endphp
<div class="order-detail">
    <section class="order-detail-hero">
        <div><span class="order-detail-kicker">Detalhes da ordem</span><h1>OS-{{ str_pad((string) $order->id, 5, '0', STR_PAD_LEFT) }}</h1><p>Registrada em {{ $order->created_at?->format('d/m/Y H:i') ?? '—' }}</p></div>
        <div class="order-detail-actions"><a class="order-detail-button" href="{{ route('orders.index') }}">Voltar às ordens</a>@if(auth()->user()->allowed('orders', 'edit'))<a class="order-detail-button primary" href="{{ route('orders.edit', $order->id) }}">Editar ordem</a>@endif</div>
    </section>
    <section class="order-detail-card"><h2>Equipamento e atendimento</h2><div class="order-detail-grid">
        <div><span class="order-detail-label">Cliente</span><div class="order-detail-value">{{ $order->client?->name ?? 'Cliente removido' }}</div></div>
        <div><span class="order-detail-label">Aparelho</span><div class="order-detail-value">{{ $order->device_display }}</div></div>
        <div><span class="order-detail-label">Técnico responsável</span><div class="order-detail-value">{{ $order->technician?->name ?? 'Não atribuído' }}</div></div>
        <div><span class="order-detail-label">Status</span><span class="order-detail-status">{{ $statuses[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}</span></div>
        <div><span class="order-detail-label">Previsão de conclusão</span><div class="order-detail-value">{{ $order->expected_completion ? \Illuminate\Support\Carbon::parse($order->expected_completion)->format('d/m/Y') : 'Não informada' }}</div></div>
        <div><span class="order-detail-label">Valor total</span><div class="order-detail-total">{{ $order->total_display }}</div></div>
    </div></section>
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
