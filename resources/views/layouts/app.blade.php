<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Prospecção')</title>
    <style>
        :root { --bg:#f6f7f9; --card:#fff; --ink:#1d2433; --muted:#667085; --line:#e4e7ec; --ok:#12805c; --warn:#b54708; --accent:#1f6feb; }
        * { box-sizing: border-box; }
        body { margin:0; font:14px/1.45 system-ui, -apple-system, "Segoe UI", sans-serif; background:var(--bg); color:var(--ink); }
        header { background:var(--ink); color:#fff; padding:12px 24px; display:flex; gap:24px; align-items:center; }
        header a { color:#fff; text-decoration:none; opacity:.85; } header a:hover { opacity:1; }
        header strong { margin-right:auto; }
        main { padding:20px 24px; max-width:1400px; margin:0 auto; }
        .cards { display:flex; gap:12px; margin-bottom:16px; flex-wrap:wrap; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:8px; padding:12px 16px; }
        .card b { font-size:20px; display:block; }
        table { width:100%; border-collapse:collapse; background:var(--card); border:1px solid var(--line); }
        th, td { padding:8px 10px; border-bottom:1px solid var(--line); text-align:left; vertical-align:top; }
        th { font-size:12px; text-transform:uppercase; color:var(--muted); background:#fafbfc; }
        .muted { color:var(--muted); font-size:12px; }
        .msg { white-space:pre-wrap; max-width:420px; font-size:13px; }
        .pill { display:inline-block; padding:2px 8px; border-radius:99px; font-size:12px; background:#eef2f6; }
        .btn { border:0; border-radius:6px; padding:6px 12px; cursor:pointer; font:inherit; background:var(--accent); color:#fff; text-decoration:none; display:inline-block; }
        .btn.wa { background:#25d366; color:#0b3d22; font-weight:600; }
        .btn.ghost { background:#eef2f6; color:var(--ink); }
        form.inline { display:inline; }
        .filters { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px; }
        select, input, textarea { font:inherit; padding:6px 8px; border:1px solid var(--line); border-radius:6px; background:#fff; }
        .flash { padding:10px 14px; border-radius:6px; margin-bottom:12px; }
        .flash.ok { background:#e7f6ef; color:var(--ok); } .flash.err { background:#fdf0e7; color:var(--warn); }
    </style>
</head>
<body>
<header>
    <strong>Painel de Prospecção</strong>
    <a href="{{ url('/hoje') }}">Hoje</a>
    <a href="{{ url('/leads') }}">Todos os leads</a>
    <a href="{{ url('/cities') }}">Cidades</a>
</header>
<main>
    @if (session('ok')) <div class="flash ok">{{ session('ok') }}</div> @endif
    @if ($errors->any()) <div class="flash err">{{ $errors->first() }}</div> @endif
    @yield('content')
</main>
</body>
</html>
