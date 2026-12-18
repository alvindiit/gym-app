<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', config('gym.name'))</title>
<style>
  :root { --bg:#eef1f4; --card:#fff; --ink:#16202a; --muted:#5b6773; --line:#d5dbe1; --accent:#0f6b66; --warn:#9a5b00; --bad:#a3262a; --ok:#1d6b3a; }
  * { box-sizing: border-box; }
  body { margin:0; background:var(--bg); color:var(--ink); font:16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
  a { color:var(--accent); }
  header { background:var(--ink); color:#fff; }
  header .bar { max-width:960px; margin:0 auto; padding:12px 16px; display:flex; gap:16px; align-items:center; flex-wrap:wrap; }
  header .brand { font-weight:700; font-size:18px; color:#fff; text-decoration:none; margin-right:auto; }
  header a, header button { color:#fff; background:none; border:0; font:inherit; cursor:pointer; text-decoration:none; padding:0; }
  header a:hover, header button:hover { text-decoration:underline; }
  main { max-width:960px; margin:0 auto; padding:24px 16px 56px; }
  h1 { font-size:26px; margin:0 0 6px; } h2 { font-size:19px; margin:24px 0 8px; }
  .muted { color:var(--muted); }
  .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:16px; margin-top:20px; }
  .card { background:var(--card); border:1px solid var(--line); border-radius:6px; padding:18px; }
  .plan { display:flex; flex-direction:column; gap:8px; }
  .plan .price { font-size:28px; font-weight:700; }
  .plan form { margin-top:auto; }
  .btn { display:inline-block; background:var(--ink); color:#fff; border:0; border-radius:4px; padding:10px 16px; font:inherit; font-weight:600; cursor:pointer; text-decoration:none; }
  .btn:hover { background:#000; } .btn.accent { background:var(--accent); } .btn.bad { background:var(--bad); } .btn.light { background:#fff; color:var(--ink); border:1px solid var(--line); }
  label { display:block; font-weight:600; margin:14px 0 4px; }
  input[type=text], input[type=email], input[type=password], input[type=tel], input[type=file], textarea { width:100%; padding:10px; border:1px solid var(--line); border-radius:4px; font:inherit; background:#fff; }
  input:focus-visible, button:focus-visible, a:focus-visible, textarea:focus-visible { outline:3px solid #7fb8b3; outline-offset:2px; }
  .alert { padding:12px 14px; border-radius:4px; margin-bottom:16px; border:1px solid; }
  .alert.ok { background:#e8f4ec; border-color:#a9d3b8; color:#164d2a; }
  .alert.err { background:#fbeaea; border-color:#e3a9ab; color:#7a1c1f; }
  .alert.info { background:#fff6e5; border-color:#ecd49b; color:#6b4300; }
  .alert ul { margin:0; padding-left:18px; }
  table { width:100%; border-collapse:collapse; background:var(--card); border:1px solid var(--line); }
  th, td { text-align:left; padding:10px; border-bottom:1px solid var(--line); vertical-align:top; }
  th { background:#e4e9ee; font-size:14px; } .scroll { overflow-x:auto; }
  .badge { display:inline-block; padding:2px 8px; border-radius:10px; font-size:13px; font-weight:600; background:#e4e9ee; }
  .badge.paid { background:#d6eddd; color:var(--ok); } .badge.awaiting_verification { background:#ffeccc; color:var(--warn); }
  .badge.expired, .badge.cancelled { background:#f1dada; color:var(--bad); }
  .tabs { display:flex; gap:8px; flex-wrap:wrap; margin:16px 0; }
  .tabs a { padding:6px 12px; border:1px solid var(--line); border-radius:4px; background:#fff; text-decoration:none; color:var(--ink); }
  .tabs a.on { background:var(--ink); color:#fff; border-color:var(--ink); }
  .two { display:grid; grid-template-columns:1fr 1fr; gap:16px; } @media (max-width:700px){ .two { grid-template-columns:1fr; } }
  dl { margin:0; display:grid; grid-template-columns:max-content 1fr; gap:6px 14px; } dt { color:var(--muted); }
  .receipt img { max-width:100%; border:1px solid var(--line); border-radius:4px; }
  .code { font-size:28px; letter-spacing:6px; text-align:center; }
  .inline { display:inline; }
</style>
</head>
<body>
<header><div class="bar">
  <a class="brand" href="{{ route('plans') }}">{{ config('gym.name') }}</a>
  <a href="{{ route('plans') }}">Plans</a>
  @auth
    @if(auth()->user()->role === 'admin') <a href="{{ route('admin.orders.index') }}">Admin</a> @endif
    <a href="{{ route('account') }}">My account</a>
    <form class="inline" method="post" action="{{ route('logout') }}">@csrf <button type="submit">Log out</button></form>
  @else
    <a href="{{ route('login') }}">Log in</a>
  @endauth
</div></header>
<main>
  @if(session('notice')) <div class="alert ok">{{ session('notice') }}</div> @endif
  @if(session('error')) <div class="alert err">{{ session('error') }}</div> @endif
  @if($errors->any()) <div class="alert err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div> @endif
  @yield('content')
</main>
</body>
</html>
