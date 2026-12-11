<div>
    <!-- If you do not have a consistent goal in life, you can not live it in a consistent way. - Marcus Aurelius -->
</div>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $order->public_number }} · PhoneTech Pro</title>
    <style>
        body{font:14px/1.55 Arial,sans-serif;color:#172334;margin:0;background:#eef2f6}.sheet{max-width:850px;margin:28px auto;padding:38px;background:white;border:1px solid #dbe3ec;border-radius:14px}.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #0e7490;padding-bottom:18px;margin-bottom:24px}.top h1{margin:0;font-size:24px}.muted{color:#64748b}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin:20px 0}.item{padding:12px;border:1px solid #e2e8f0;border-radius:8px}.label{display:block;color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:.07em;margin-bottom:4px}.actions{max-width:850px;margin:16px auto;text-align:right}.actions button{border:0;background:#0e7490;color:#fff;padding:10px 16px;border-radius:8px;font-weight:bold}@media print{body{background:#fff}.sheet{margin:0 auto;border:0;border-radius:0;box-shadow:none}.actions{display:none}}
    </style>
</head>
<body>
<div class="actions"><button onclick="window.print()">Imprimir / salvar em PDF</button></div>
<main class="sheet">
    <header class="top"><div><p class="muted">PHONETECH PRO · ASSISTÊNCIA TÉCNICA</p><h1>Ordem de serviço {{ $order->public_number }}</h1></div><div class="muted">Entrada: {{ $order->created_at?->format('d/m/Y H:i') }}</div></header>
    <section class="grid">
        <div class="item"><span class="label">Cliente</span>{{ $order->client?->name }}<br>{{ $order->client?->phone }}<br>{{ $order->client?->email }}</div>
        <div class="item"><span class="label">Aparelho</span>{{ $order->device_display }}<br>IMEI: {{ $order->device?->imei1 ?? '—' }}<br>Série: {{ $order->device?->serial_number ?? '—' }}</div>
        <div class="item"><span class="label">Técnico</span>{{ $order->technician?->name ?? 'Não atribuído' }}</div>
        <div class="item"><span class="label">Status / previsão</span>{{ $order->status }}<br>{{ $order->expected_completion ? \Illuminate\Support\Carbon::parse($order->expected_completion)->format('d/m/Y') : 'Sem previsão' }}</div>
    </section>
    <section class="grid"><div class="item"><span class="label">Defeito relatado</span>{{ $order->reported_defect }}</div><div class="item"><span class="label">Diagnóstico / serviço</span>{{ $order->requested_service ?: 'Não informado' }}</div><div class="item"><span class="label">Observações</span>{{ $order->notes ?: '—' }}</div></section>
    @if($canViewFinancials)<section class="grid"><div class="item"><span class="label">Mão de obra</span>R$ {{ number_format((float) $order->labor_cost, 2, ',', '.') }}</div><div class="item"><span class="label">Peças</span>R$ {{ number_format((float) $order->parts_cost, 2, ',', '.') }}</div><div class="item"><span class="label">Desconto</span>R$ {{ number_format((float) $order->discount, 2, ',', '.') }}</div><div class="item"><span class="label">Total</span><strong>R$ {{ number_format((float) $order->total, 2, ',', '.') }}</strong></div></section>@endif
    <footer class="muted">Documento emitido em {{ now()->format('d/m/Y H:i') }}</footer>
</main>
</body>
</html>
