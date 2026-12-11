<div>
    <!-- It is quality rather than quantity that matters. - Lucius Annaeus Seneca -->
</div>
@extends('layout')

@section('title', 'Movimentação de estoque')

@section('content')
<main class="pt-stock-page mx-auto grid w-full max-w-5xl gap-6 px-4 py-6 sm:px-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Estoque / {{ $product->name }}</p><h1 class="mt-1 text-2xl font-semibold">Movimentação de estoque</h1></div>
        <a href="{{ route('products.index') }}">Voltar aos produtos</a>
    </header>
    <section class="grid gap-4 rounded-2xl border bg-white p-5 shadow-sm sm:grid-cols-3">
        <div><p class="text-sm text-slate-500">Produto</p><p class="font-semibold">{{ $product->name }}</p></div>
        <div><p class="text-sm text-slate-500">Saldo disponível</p><p class="text-xl font-semibold">{{ $product->quantity }}</p></div>
        <div><p class="text-sm text-slate-500">Alerta de estoque baixo</p><p class="font-semibold">{{ $product->quantity <= $product->min_stock ? 'Abaixo do mínimo' : 'Normal' }} (mínimo {{ $product->min_stock }})</p></div>
    </section>
    <section class="grid gap-6 rounded-2xl border bg-white p-5 shadow-sm lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
        <form method="post" action="{{ route('products.stock.store', $product->id) }}" class="grid content-start gap-4">
            @csrf
            <h2 class="text-lg font-semibold">Registrar movimentação</h2>
            <label class="grid gap-2 text-sm font-medium">Tipo
                <select name="type" required class="rounded-lg border px-3 py-2">
                    @if($canStockIn)<option value="entrada">Entrada</option>@endif
                    @if($canStockOut)<option value="saida">Saída</option><option value="ordem">Peça usada em ordem</option>@endif
                    @if($canAdjustStock)<option value="ajuste">Ajuste para saldo contado</option>@endif
                </select>
            </label>
            <label class="grid gap-2 text-sm font-medium">Quantidade
                <input name="quantity" type="number" min="1" required class="rounded-lg border px-3 py-2">
                <span class="font-normal text-slate-500">Em ajuste, informe o novo saldo contado.</span>
            </label>
            <label class="grid gap-2 text-sm font-medium">Nº da ordem (obrigatório para peça usada)
                <input name="service_order_id" type="number" min="1" class="rounded-lg border px-3 py-2">
            </label>
            <label class="grid gap-2 text-sm font-medium">Observação
                <textarea name="comment" rows="3" maxlength="2000" class="rounded-lg border px-3 py-2"></textarea>
            </label>
            <button class="rounded-lg bg-sky-700 px-4 py-2.5 font-semibold text-white hover:bg-sky-800">Salvar movimentação</button>
        </form>
        <div class="min-w-0 overflow-x-auto">
            <h2 class="mb-3 text-lg font-semibold">Histórico recente</h2>
            <table class="w-full text-left text-sm"><thead><tr class="border-b text-slate-500"><th class="py-2 pr-3">Data</th><th class="py-2 pr-3">Tipo</th><th class="py-2 pr-3">Qtd.</th><th class="py-2 pr-3">Saldo</th><th class="py-2">Responsável</th></tr></thead><tbody>
            @forelse($movements as $movement)
                <tr class="border-b"><td class="py-2 pr-3">{{ $movement->created_at->format('d/m/Y H:i') }}</td><td class="py-2 pr-3">{{ ucfirst($movement->type) }}</td><td class="py-2 pr-3">{{ $movement->quantity }}</td><td class="py-2 pr-3">{{ $movement->balance_after }}</td><td class="py-2">{{ $movement->user?->name ?? 'Sistema' }}</td></tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">Nenhuma movimentação registrada.</td></tr>
            @endforelse
            </tbody></table>
        </div>
    </section>
</main>
@endsection
