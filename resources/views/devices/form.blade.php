@extends('layout')
@section('content')
@php
    $editing = $item->exists;
    $selectedAccessories = $item->accessories ? array_map('trim', explode(',', $item->accessories)) : [];
    $accessories = old('accessories', $selectedAccessories);
    $storedStorage = old('storage', $item->storage);
    $isPresetStorage = in_array($storedStorage, ['16 GB', '32 GB', '64 GB', '128 GB', '256 GB', '512 GB', '1 TB', '2 TB'], true);
    $storageValue = $isPresetStorage || $storedStorage === 'Outros' ? $storedStorage : ($storedStorage ? 'Outros' : '');
    $storageCustom = old('storage_custom', $storedStorage && ! $isPresetStorage && $storedStorage !== 'Outros' ? $storedStorage : '');
    $formValues = [
        'client_id' => old('client_id', $item->client_id), 'category' => old('category', $item->category),
        'brand' => old('brand', $item->brand), 'model' => old('model', $item->model),
        'imei1' => old('imei1', $item->imei1), 'imei2' => old('imei2', $item->imei2),
        'serial_number' => old('serial_number', $item->serial_number), 'color' => old('color', $item->color),
        'physical_condition' => old('physical_condition', $item->physical_condition),
        'battery_health' => old('battery_health', $item->battery_health), 'battery_condition' => old('battery_condition', $item->battery_condition),
        'screen_lock' => old('screen_lock', $item->screen_lock),
    ];
@endphp
<div class="mx-auto flex max-w-5xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-sm text-slate-400">Cadastro de aparelhos</p><h1 class="text-2xl font-semibold text-white">{{ $editing ? 'Editar aparelho' : 'Novo aparelho' }}</h1></div><a class="text-sm text-blue-300 hover:text-blue-200" href="{{ route('devices.index') }}">Voltar para aparelhos</a></div>
    @if($errors->any())<div role="alert" class="rounded-xl border border-rose-500/40 bg-rose-950/40 p-4 text-sm text-rose-100"><p class="mb-2 font-semibold">Confira os campos destacados:</p><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="post" action="{{ $editing ? route('devices.update', $item->id) : route('devices.store') }}" class="flex flex-col gap-5" id="device-form">
        @csrf @if($editing) @method('PUT') @endif
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-white"><span aria-hidden="true">▣</span> Informações do aparelho</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Cliente <span class="text-rose-300">*</span><select name="client_id" required class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white"><option value="">Selecione um cliente</option>@foreach($clients as $clientId => $clientName)<option value="{{ $clientId }}" @selected((string) $formValues['client_id'] === (string) $clientId)>{{ $clientName }}</option>@endforeach</select>@error('client_id')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Categoria <span class="text-rose-300">*</span><select id="device-category" name="category" required class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white"><option value="">Selecione</option>@foreach(array_keys($brands) as $category)<option value="{{ $category }}" @selected($formValues['category'] === $category)>{{ $category }}</option>@endforeach</select>@error('category')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Marca <span class="text-rose-300">*</span><select id="device-brand" name="brand" required class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white"><option value="">Selecione uma categoria primeiro</option></select>@error('brand')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Modelo <span class="text-rose-300">*</span><input id="device-model" name="model" list="device-model-suggestions" required maxlength="150" value="{{ $formValues['model'] }}" placeholder="Digite ou selecione uma sugestão" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white placeholder:text-slate-500">@error('model')<span class="text-rose-300">{{ $message }}</span>@enderror<datalist id="device-model-suggestions"></datalist><span class="text-xs text-slate-400">Sugestões vêm dos aparelhos já cadastrados nesta equipe; modelos novos também podem ser digitados.</span></label>
            </div>
        </section>
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-white"><span aria-hidden="true">⌗</span> Identificação do aparelho</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach(['imei1' => 'IMEI 1', 'imei2' => 'IMEI 2'] as $name => $label)<label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">{{ $label }} <span class="text-xs font-normal text-slate-400">Opcional · 15 dígitos com verificação</span><input name="{{ $name }}" data-imei maxlength="15" inputmode="numeric" value="{{ $formValues[$name] }}" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white">@error($name)<span class="text-rose-300">{{ $message }}</span>@enderror</label>@endforeach
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Número de série<input name="serial_number" maxlength="100" value="{{ $formValues['serial_number'] }}" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white">@error('serial_number')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Cor<input name="color" list="device-color-options" maxlength="60" value="{{ old('color', $item->color) }}" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white"><datalist id="device-color-options"><option value="Preto"><option value="Branco"><option value="Prata"><option value="Azul"><option value="Dourado"></datalist></label>
            </div>
        </section>
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-white"><span aria-hidden="true">◇</span> Estado e características</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Estado físico <span class="text-rose-300">*</span><select name="physical_condition" required class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white"><option value="">Selecione</option>@foreach(['Novo', 'Excelente', 'Bom', 'Regular', 'Ruim', 'Danificado', 'Não liga'] as $condition)<option @selected($formValues['physical_condition'] === $condition)>{{ $condition }}</option>@endforeach</select>@error('physical_condition')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Armazenamento<select id="device-storage" name="storage" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white"><option value="">Não informado</option>@foreach(['16 GB', '32 GB', '64 GB', '128 GB', '256 GB', '512 GB', '1 TB', '2 TB'] as $storage)<option value="{{ $storage }}" @selected($storedStorage === $storage)>{{ $storage }}</option>@endforeach<option value="Outros" @selected($storageValue === 'Outros')>Outros (informar)</option></select><input id="device-storage-custom" name="storage_custom" value="{{ $storageCustom }}" maxlength="60" placeholder="Informe a capacidade" class="{{ $storageValue === 'Outros' ? '' : 'hidden' }} rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white">@error('storage_custom')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Saúde da bateria (%)<input type="number" name="battery_health" min="0" max="100" value="{{ $formValues['battery_health'] }}" placeholder="0 a 100" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white">@error('battery_health')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Condição da bateria (texto)<input name="battery_condition" maxlength="120" value="{{ $formValues['battery_condition'] }}" placeholder="Útil para notebooks" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white">@error('battery_condition')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">Tela de bloqueio <span class="text-rose-300">*</span><select name="screen_lock" required class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white"><option value="">Selecione</option>@foreach(['Sem bloqueio', 'PIN', 'Senha', 'Padrão', 'Biometria', 'Bloqueio de conta', 'Outro'] as $lock)<option @selected($formValues['screen_lock'] === $lock)>{{ $lock }}</option>@endforeach</select>@error('screen_lock')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
                <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-200 sm:col-span-2">Observações sobre o bloqueio<textarea name="screen_lock_observations" rows="2" maxlength="500" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white" placeholder="Não informe PIN, senha ou padrão">{{ old('screen_lock_observations', $item->screen_lock_observations) }}</textarea>@error('screen_lock_observations')<span class="text-rose-300">{{ $message }}</span>@enderror</label>
            </div>
            <p class="mt-3 text-xs text-slate-400">Não registre senhas, PINs ou padrões neste formulário.</p>
        </section>
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6">
            <h2 class="mb-1 flex items-center gap-2 text-lg font-semibold text-white"><span aria-hidden="true">▧</span> Acessórios <span class="text-rose-300">*</span></h2><p class="mb-4 text-sm text-slate-400">Selecione pelo menos uma opção.</p>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@foreach($accessoryOptions as $accessory)<label class="flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-950/60 px-3 py-2 text-sm text-slate-200"><input type="checkbox" name="accessories[]" value="{{ $accessory }}" @checked(in_array($accessory, $accessories, true)) class="rounded border-slate-500 bg-slate-900 text-blue-500">{{ $accessory }}</label>@endforeach</div>
            @error('accessories')<p class="mt-2 text-sm text-rose-300">{{ $message }}</p>@enderror @error('accessories.*')<p class="mt-2 text-sm text-rose-300">{{ $message }}</p>@enderror
            <label class="mt-4 flex flex-col gap-1.5 text-sm font-medium text-slate-200">Observações dos acessórios<textarea name="accessories_observations" rows="2" maxlength="1000" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white">{{ old('accessories_observations', $item->accessories_observations) }}</textarea></label>
        </section>
        <section class="rounded-2xl border border-slate-700 bg-slate-900/70 p-5 sm:p-6"><h2 class="mb-4 text-lg font-semibold text-white">Observações adicionais</h2><textarea name="notes" rows="3" maxlength="5000" class="w-full rounded-lg border border-slate-600 bg-slate-950 px-3 py-2 text-white">{{ old('notes', $item->notes) }}</textarea>@error('notes')<p class="mt-1 text-sm text-rose-300">{{ $message }}</p>@enderror</section>
        <div class="flex flex-wrap justify-end gap-3"><a href="{{ route('devices.index') }}" class="rounded-lg border border-slate-600 px-4 py-2 text-slate-200">Cancelar</a><button class="rounded-lg bg-blue-600 px-5 py-2 font-semibold text-white hover:bg-blue-500">{{ $editing ? 'Salvar alterações' : 'Cadastrar aparelho' }}</button></div>
    </form>
</div>
<script>
    (() => {
        const brandCatalog = @json($brands);
        const deviceModels = @json($deviceModels);
        const category = document.getElementById('device-category');
        const brand = document.getElementById('device-brand');
        const model = document.getElementById('device-model');
        const modelSuggestions = document.getElementById('device-model-suggestions');
        const storage = document.getElementById('device-storage');
        const storageCustom = document.getElementById('device-storage-custom');
        const accessoryChecks = [...document.querySelectorAll('input[name="accessories[]"]')];
        const selectedBrand = @json($formValues['brand']);
        const setBrands = (selected = '') => {
            const values = brandCatalog[category.value] || [];
            brand.replaceChildren(new Option(values.length ? 'Selecione' : 'Selecione uma categoria primeiro', ''));
            values.forEach((value) => brand.add(new Option(value, value, false, value === selected)));
        };
        const setModels = () => {
            modelSuggestions.replaceChildren();
            deviceModels.filter((device) => device.category === category.value && device.brand === brand.value)
                .map((device) => device.model).filter((value, index, values) => values.indexOf(value) === index)
                .sort().forEach((value) => modelSuggestions.append(new Option(value, value)));
        };
        const setStorageOptions = () => {
            const mobileStorage = ['16 GB', '32 GB', '64 GB', '128 GB', '256 GB', '512 GB', '1 TB'];
            const notebookStorage = ['128 GB', '256 GB', '512 GB', '1 TB', '2 TB'];
            const options = category.value === 'Notebook' ? notebookStorage : mobileStorage;
            const current = storage.value;
            storage.replaceChildren(new Option('Não informado', ''));
            options.forEach((value) => storage.add(new Option(value, value)));
            storage.add(new Option('Outros (informar)', 'Outros'));
            storage.value = options.includes(current) || current === 'Outros' ? current : '';
            storageCustom.classList.toggle('hidden', storage.value !== 'Outros');
        };
        category.addEventListener('change', () => { setBrands(); model.value = ''; setModels(); setStorageOptions(); });
        brand.addEventListener('change', () => { model.value = ''; setModels(); });
        storage.addEventListener('change', () => { storageCustom.classList.toggle('hidden', storage.value !== 'Outros'); });
        accessoryChecks.forEach((check) => check.addEventListener('change', () => {
            const none = accessoryChecks.find((input) => input.value === 'Nenhum acessório');
            if (check === none && check.checked) accessoryChecks.filter((input) => input !== none).forEach((input) => { input.checked = false; });
            if (check !== none && check.checked && none) none.checked = false;
        }));
        document.querySelectorAll('[data-imei]').forEach((input) => input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, '').slice(0, 15); }));
        setBrands(selectedBrand);
        setModels();
        setStorageOptions();
    })();
</script>
@endsection
