<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Christmas Party</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;700&display=swap" rel="stylesheet">
<style>
:root{--pine:#0f4a37;--paper:#fff;--snow:#eef3f1;--ticket:#ffd45c;--holly:#b3202e;--ink:#14231e}
*{box-sizing:border-box}body{margin:0;background:var(--snow);color:var(--ink);font:16px/1.5 'Bricolage Grotesque',sans-serif}
nav{background:var(--pine);padding:12px 16px;display:flex;gap:16px;flex-wrap:wrap;align-items:center}
nav a{color:#fff}nav form{margin-left:auto}main{max-width:860px;margin:auto;padding:16px}
input,button,.btn{font:inherit;padding:10px 14px;border:1px solid #9db3aa;border-radius:6px;max-width:100%}
button,.btn{background:var(--pine);color:#fff;border-color:var(--pine);cursor:pointer;text-decoration:none;display:inline-block}
.row{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}
.stub{background:var(--paper);border-left:8px dashed var(--ticket);padding:16px;margin:12px 0}
.ok{background:var(--ticket);padding:12px}.err{background:var(--holly);color:#fff;padding:12px}
.scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;background:var(--paper)}td,th{text-align:left;padding:8px;border-bottom:1px solid #d5e0db}
.winner{font-size:2.5rem;font-weight:700;color:var(--holly)}
</style></head><body>
@auth
<nav><a href="{{ url('/scan') }}">Check-in</a><a href="{{ url('/employees') }}">Employees</a>
<a href="{{ url('/raffle') }}">Raffle</a>
<form method="post" action="{{ url('/logout') }}">@csrf<button>Log out</button></form></nav>
@endauth
<main>
@if(session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
@if($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
@yield('content')
</main></body></html>
