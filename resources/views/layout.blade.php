<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>PhoneTech Pro</title>
<style>body{font-family:system-ui;background:#0b1220;color:#e5e7eb;max-width:900px;margin:auto;padding:16px}a{color:#38bdf8;margin-right:12px}input,select,textarea,button{padding:8px;margin:4px 0;border-radius:6px;border:1px solid #334155;background:#111c30;color:inherit}label{display:block}label>*{display:block;width:100%;box-sizing:border-box}table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #334155;padding:8px;text-align:left}form.i{display:inline}</style>
</head>
<body>
@auth
<nav>@foreach(['orders'=>'OS','clients'=>'Clientes','devices'=>'Aparelhos','products'=>'Estoque','finance'=>'Financeiro','docs'=>'Biblioteca','users'=>'Usuários'] as $u=>$l)@if(auth()->user()->allowed($u,'view'))<a href="{{ route($u.'.index') }}">{{ $l }}</a>@endif @endforeach
<form class="i" method="post" action="{{ route('logout') }}">@csrf<button>Sair</button></form></nav>
@endauth
@if(session('ok'))<p>{{ session('ok') }}</p>@endif
@foreach($errors->all() as $e)<p style="color:#f87171">{{ $e }}</p>@endforeach
@yield('content')
</body>
</html>
