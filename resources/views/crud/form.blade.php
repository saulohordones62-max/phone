@extends('layout')
@section('content')
<h1>{{ $title }}</h1>
<form method="post" action="{{ $item->exists ? route($route.'.update', $item->id) : route($route.'.store') }}">
@csrf @if($item->exists) @method('PUT') @endif
@foreach($fields as $name => $f)
@continue($f[1] === 'hidden')
@php $value = $f[1] === 'password' ? '' : old($name, $item->$name ?? ($name === 'active' ? 1 : '')); @endphp
<label>{{ $f[0] }}
@if($f[1] === 'select')<select name="{{ $name }}">@foreach($f[3] as $k => $l)<option value="{{ $k }}" @selected((string) $k === (string) (is_bool($value) ? (int) $value : $value))>{{ $l }}</option>@endforeach</select>
@elseif($f[1] === 'textarea')<textarea name="{{ $name }}">{{ $value }}</textarea>
@else<input type="{{ $f[1] }}" name="{{ $name }}" step="0.01" value="{{ $f[1] === 'date' ? substr((string) $value, 0, 10) : $value }}">
@endif
</label>
@endforeach
<button>Salvar</button>
</form>
@endsection
