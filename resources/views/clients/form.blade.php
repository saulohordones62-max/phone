@extends('layout')
@section('content')
@php($editing = $item->exists)
<div class="mx-auto flex max-w-5xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-sm text-slate-400">Cadastro de clientes</p><h1 class="text-2xl font-semibold text-white">{{ $editing ? 'Editar cliente' : 'Novo cliente' }}</h1></div>
        <a class="text-sm text-blue-300 hover:text-blue-200" href="{{ route('clients.index') }}">Voltar para clientes</a>
    </div>
    @if($errors->any())
        <div role="alert" class="rounded-xl border border-rose-500/40 bg-rose-950/40 p-4 text-sm text-rose-100"><p class="mb-2 font-semibold">Confira os campos destacados:</p><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="post" action="{{ $editing ? route('clients.update', $item->id) : route('clients.store') }}" class="flex flex-col gap-5" data-normalize-numbers>
        @csrf @if($editing) @method('PUT') @endif
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-white"><span aria-hidden="true">♙</span> Dados pessoais</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @include('clients.partials.field', ['name' => 'name', 'label' => 'Nome completo', 'required' => true, 'value' => $item->name, 'autocomplete' => 'name'])
                @include('clients.partials.field', ['name' => 'cpf', 'label' => 'CPF', 'required' => true, 'value' => $item->cpf, 'mask' => 'cpf', 'inputmode' => 'numeric', 'placeholder' => '000.000.000-00'])
            </div>
        </section>
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-white"><span aria-hidden="true">⌕</span> Contato</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @include('clients.partials.field', ['name' => 'phone', 'label' => 'Telefone', 'required' => true, 'value' => $item->phone, 'mask' => 'phone', 'inputmode' => 'numeric', 'placeholder' => '(11) 3333-4444'])
                @include('clients.partials.field', ['name' => 'whatsapp', 'label' => 'WhatsApp', 'required' => true, 'value' => $item->whatsapp, 'mask' => 'phone', 'inputmode' => 'numeric', 'placeholder' => '(11) 99999-8888'])
                <div class="sm:col-span-2">@include('clients.partials.field', ['name' => 'email', 'label' => 'E-mail', 'required' => true, 'value' => $item->email, 'type' => 'email', 'autocomplete' => 'email'])</div>
            </div>
        </section>
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-white"><span aria-hidden="true">⌖</span> Endereço</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label for="client-cep" class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">
                    <span>CEP<span class="text-rose-300"> *</span></span>
                    <span class="relative block">
                        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <input id="client-cep" name="cep" type="text" value="{{ old('cep', $item->cep) }}" required maxlength="9" inputmode="numeric" autocomplete="postal-code" data-mask="cep" placeholder="00000-000" class="w-full rounded-lg border {{ $errors->has('cep') ? 'border-rose-400' : 'border-slate-600' }} bg-slate-950 py-2 pr-3 pl-10 text-white placeholder:text-slate-500 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    </span>
                    <span class="flex min-h-5 items-center gap-2">
                        <svg id="cep-lookup-spinner" class="hidden size-4 animate-spin text-blue-300" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <span id="cep-lookup-feedback" role="status" aria-live="polite" class="text-xs text-slate-400"></span>
                    </span>
                    @error('cep')<span class="text-sm text-rose-300">{{ $message }}</span>@enderror
                </label>
                @include('clients.partials.field', ['name' => 'state', 'label' => 'Estado (UF)', 'required' => true, 'value' => $item->state, 'maxlength' => 2, 'placeholder' => 'SP'])
                @include('clients.partials.field', ['name' => 'city', 'label' => 'Cidade', 'required' => true, 'value' => $item->city])
                @include('clients.partials.field', ['name' => 'district', 'label' => 'Bairro', 'required' => true, 'value' => $item->district])
                @include('clients.partials.field', ['name' => 'street', 'label' => 'Rua/Avenida', 'required' => true, 'value' => $item->street])
                @include('clients.partials.field', ['name' => 'address_number', 'label' => 'Número', 'required' => true, 'value' => $item->address_number])
                <div class="sm:col-span-2 lg:col-span-3">@include('clients.partials.field', ['name' => 'complement', 'label' => 'Complemento', 'required' => false, 'value' => $item->complement])</div>
            </div>
        </section>
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6">
            <h2 class="mb-4 text-lg font-semibold text-white">Observações</h2>
            <textarea name="notes" rows="3" maxlength="5000" class="w-full rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white" placeholder="Informações úteis para o atendimento">{{ old('notes', $item->notes) }}</textarea>
            @error('notes')<p class="mt-1 text-sm text-rose-300">{{ $message }}</p>@enderror
        </section>
        <div class="flex flex-wrap justify-end gap-3"><a href="{{ route('clients.index') }}" class="rounded-lg border border-slate-600 px-4 py-2 text-slate-200">Cancelar</a><button class="rounded-lg bg-blue-600 px-5 py-2 font-semibold text-white hover:bg-blue-500">{{ $editing ? 'Salvar alterações' : 'Cadastrar cliente' }}</button></div>
    </form>
</div>
<script>
    (() => {
        const digits = (value) => value.replace(/\D/g, '');
        const masks = {
            cpf: (value) => digits(value).slice(0, 11).replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2'),
            cep: (value) => digits(value).slice(0, 8).replace(/(\d{5})(\d)/, '$1-$2'),
            phone: (value) => { const number = digits(value).slice(0, 11); return number.replace(/^(\d{2})(\d)/, '($1) $2').replace(/(\d{4,5})(\d{4})$/, '$1-$2'); },
        };
        document.querySelectorAll('[data-mask]').forEach((input) => {
            const mask = masks[input.dataset.mask];
            input.value = mask(input.value);
            input.addEventListener('input', () => { input.value = mask(input.value); });
        });
        document.querySelector('[data-normalize-numbers]')?.addEventListener('submit', (event) => {
            event.currentTarget.querySelectorAll('[data-mask]').forEach((input) => { input.value = digits(input.value); });
        });
    })();
</script>
@vite(['resources/js/client-cep.ts'])
@endsection
