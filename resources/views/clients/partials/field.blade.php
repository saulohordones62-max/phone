@php
    $fieldValue = old($name, $value ?? '');
    $fieldType = $type ?? 'text';
    $fieldId = 'client-'.$name;
@endphp
<label for="{{ $fieldId }}" class="flex flex-col gap-1.5 text-sm font-medium text-slate-200">
    <span>{{ $label }}@if($required)<span class="text-rose-300"> *</span>@endif</span>
    <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $fieldType }}" value="{{ $fieldValue }}" @if($required) required @endif @isset($mask)data-mask="{{ $mask }}"@endisset @isset($inputmode)inputmode="{{ $inputmode }}"@endisset @isset($placeholder)placeholder="{{ $placeholder }}"@endisset @isset($autocomplete)autocomplete="{{ $autocomplete }}"@endisset @isset($maxlength)maxlength="{{ $maxlength }}"@endisset class="w-full rounded-lg border {{ $errors->has($name) ? 'border-rose-400' : 'border-slate-600' }} bg-slate-950 px-3 py-2 text-white placeholder:text-slate-500 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
    @error($name)<span class="text-sm text-rose-300">{{ $message }}</span>@enderror
</label>
