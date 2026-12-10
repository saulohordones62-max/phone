@extends('layout')
@section('content')
<h1>{{ $title }}</h1>
<form><input name="q" value="{{ request('q') }}" placeholder="Buscar"><button>Buscar</button></form>
<a href="{{ route($route.'.create') }}">+ Novo</a>
<table>
<tr>
@foreach($columns as $c)
    <th>{{ $columnLabels[$c] ?? data_get($fields, $c.'.0', \Illuminate\Support\Str::headline($c)) }}</th>
@endforeach
    <th></th>
</tr>
@foreach($items as $item)
<tr>
@foreach($columns as $c)
    @php
    $definition = $fields[$c] ?? null;
    $value = data_get($item, $displayColumns[$c] ?? $c);
    $options = $definition[3] ?? null;
    if ($value !== null && $options !== null) {
        $value = data_get($options, (string) $value, $value);
    }
    if ($value instanceof \DateTimeInterface) {
        $value = $value->format('d/m/Y H:i');
    }
@endphp
    <td>{{ $value === null || $value === '' ? '—' : $value }}</td>
@endforeach
<td><a href="{{ route($route.'.edit', $item->id) }}">Editar</a>
<form class="i" method="post" action="{{ route($route.'.destroy', $item->id) }}" onsubmit="return confirm('Excluir?')">@csrf @method('DELETE')<button>Excluir</button></form></td></tr>
@endforeach
</table>
{{ $items->links('pagination::simple-tailwind') }}
@endsection
