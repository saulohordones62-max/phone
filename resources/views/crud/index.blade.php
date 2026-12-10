@extends('layout')
@section('content')
<h1>{{ $title }}</h1>
<form><input name="q" value="{{ request('q') }}" placeholder="Buscar"><button>Buscar</button></form>
<a href="{{ route($route.'.create') }}">+ Novo</a>
<table>
<tr>@foreach($columns as $c)<th>{{ $fields[$c][0] }}</th>@endforeach<th></th></tr>
@foreach($items as $item)
<tr>@foreach($columns as $c)<td>{{ isset($fields[$c][3]) ? ($fields[$c][3][$item->$c] ?? '') : $item->$c }}</td>@endforeach
<td><a href="{{ route($route.'.edit', $item->id) }}">Editar</a>
<form class="i" method="post" action="{{ route($route.'.destroy', $item->id) }}" onsubmit="return confirm('Excluir?')">@csrf @method('DELETE')<button>Excluir</button></form></td></tr>
@endforeach
</table>
{{ $items->links('pagination::simple-default') }}
@endsection
