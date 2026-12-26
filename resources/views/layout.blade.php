<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', config('gym.name'))</title>
<meta name="theme-color" content="#141416">
@php $shareDescription = __('Book your gym plan online. Pay by bank transfer or DuitNow QR and start training as soon as it is confirmed.'); @endphp
<meta name="description" content="{{ $shareDescription }}">
{{-- Icons: browser tab, phone home screen --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
{{-- Link preview when the page is shared in WhatsApp, Telegram, Facebook, etc. --}}
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('gym.name') }}">
<meta property="og:title" content="@yield('title', config('gym.name'))">
<meta property="og:description" content="{{ $shareDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('og-image.jpg') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ config('gym.name') }}">
<meta property="og:locale" content="{{ app()->getLocale() === 'zh_CN' ? 'zh_CN' : 'en_US' }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{{ asset('og-image.jpg') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet">
<script>document.documentElement.classList.add('js');</script>
<style>
  :root {
    /* PULSE LAB colours: dark grey + hot pink + light grey */
    --black:#141416; --surface:#1d1d20; --line:#333338;
    --text:#e9e9ec; --muted:#a2a2a8;
    --pink:#ff1f7a; --pink-hi:#ff4d97; --pink-lo:#c80f5c;
    --ok:#4ade80; --bad:#f87171; --warn:#ffb020;
    --display:"Barlow Condensed","Arial Narrow","PingFang SC","Microsoft YaHei","Noto Sans SC",system-ui,sans-serif;
    --body:"Barlow",system-ui,-apple-system,"Segoe UI",Roboto,"PingFang SC","Microsoft YaHei","Noto Sans SC",sans-serif;
  }
  * { box-sizing:border-box; }
  html { background:var(--black); }
  body { margin:0; min-height:100vh; display:flex; flex-direction:column; color:var(--text); background:var(--black); font:17px/1.55 var(--body); }
  /* The page is mostly dark grey; pink glows only in the far corners and fades into the grey. */
  body::before { content:""; position:fixed; inset:0; z-index:-1; pointer-events:none;
    background:
      radial-gradient(900px 520px at 105% 108%, rgba(255,31,122,.20), transparent 65%),
      radial-gradient(700px 420px at -10% -10%, rgba(255,31,122,.06), transparent 60%); }
  a { color:var(--pink-hi); }
  a:hover { color:#ff8cbf; }
  h1 { font:800 44px/1.02 var(--display); letter-spacing:.01em; margin:0 0 10px; }
  h2 { font:700 27px/1.1 var(--display); letter-spacing:.01em; margin:30px 0 12px; }
  .muted { color:var(--muted); }

  .site-header { position:sticky; top:0; z-index:20; background:rgba(20,20,22,.8); backdrop-filter:blur(10px); -webkit-backdrop-filter:blur(10px); border-bottom:1px solid rgba(255,255,255,.07); }
  .bar { max-width:1100px; margin:0 auto; padding:14px 20px; display:flex; align-items:center; gap:22px; flex-wrap:wrap; }
  .brand { display:flex; align-items:center; gap:10px; margin-right:auto; font:800 27px/1 var(--display); letter-spacing:.02em; color:#fff; text-decoration:none; }
  .brand::before { content:""; width:12px; height:20px; background:linear-gradient(160deg,var(--pink-hi),var(--pink-lo)); transform:skewX(-14deg); border-radius:2px; }
  .nav { display:flex; align-items:center; gap:22px; flex-wrap:wrap; }
  .nav a, .nav button { color:var(--muted); background:none; border:0; padding:0; font:500 16px/1 var(--body); text-decoration:none; cursor:pointer; transition:color .2s; }
  .nav a:hover, .nav button:hover { color:#fff; }
  .nav a.cta { background:linear-gradient(135deg,var(--pink-hi),var(--pink)); color:#0a0a0a; font-weight:600; padding:10px 20px; border-radius:999px; }
  .nav a.cta:hover { color:#0a0a0a; filter:brightness(1.08); }
  /* the page you are on: pink, with a short pink line under it */
  .nav > a.on:not(.cta) { position:relative; color:var(--pink); font-weight:600; }
  .nav > a.on:not(.cta)::after { content:""; position:absolute; left:0; right:0; bottom:-8px; height:2px; border-radius:2px; background:var(--pink); }
  .nav a.cta.on { box-shadow:0 0 0 2px var(--black), 0 0 0 4px var(--pink); }
  .nav .lang { display:flex; gap:6px; align-items:center; font-size:14px; }
  .nav .lang a.on { color:#fff; font-weight:600; }

  main { flex:1; width:100%; max-width:1100px; margin:0 auto; padding:34px 20px 72px; }
  .site-footer { border-top:1px solid rgba(255,255,255,.07); color:var(--muted); font-size:15px; }
  .site-footer .bar { justify-content:space-between; }

  /* hero (plans page) */
  .hero { position:relative; overflow:hidden; border:1px solid var(--line); border-radius:20px; padding:68px 48px 72px; margin-bottom:34px;
    background: radial-gradient(820px 430px at 100% 125%, rgba(255,31,122,.50), transparent 62%), linear-gradient(180deg,#101010,#0a0a0a); }
  .hero-text { position:relative; z-index:2; max-width:640px; }
  .hero h1 { font-size:clamp(42px,7vw,72px); margin-bottom:16px; }
  .hero p { margin:0; color:#cfcfcb; max-width:46ch; font-size:18px; }
  .hero-img { position:absolute; top:0; right:0; bottom:0; left:30%; background-size:cover; background-position:center;
    -webkit-mask-image:linear-gradient(90deg,transparent 0%,rgba(0,0,0,.55) 28%,#000 62%); mask-image:linear-gradient(90deg,transparent 0%,rgba(0,0,0,.55) 28%,#000 62%); }
  .hero-img::after { content:""; position:absolute; inset:0; background:linear-gradient(0deg,rgba(255,31,122,.36),transparent 50%); }

  .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(262px,1fr)); gap:18px; }
  .card { background:var(--surface); border:1px solid var(--line); border-radius:14px; padding:22px; }
  .plan { position:relative; overflow:hidden; display:flex; flex-direction:column; gap:10px; transition:border-color .25s; }
  .plan::before { content:""; position:absolute; left:0; right:0; bottom:0; height:65%; pointer-events:none; opacity:.55; transition:opacity .3s;
    background:linear-gradient(180deg,transparent,rgba(255,31,122,.17)); }
  .plan > * { position:relative; }
  .plan:hover { border-color:rgba(255,31,122,.65); }
  .plan:hover::before { opacity:1; }
  .plan-name { font:700 26px/1.1 var(--display); letter-spacing:.01em; margin:0; }
  .price { font:800 56px/1 var(--display); }
  .price small { font-size:21px; font-weight:700; color:var(--pink-hi); margin-right:5px; }
  .feat { list-style:none; margin:4px 0 8px; padding:0; display:grid; gap:7px; color:#dcdcd8; }
  .feat li { position:relative; padding-left:24px; }
  .feat li::before { content:""; position:absolute; left:1px; top:.5em; width:11px; height:6px; border-left:2px solid var(--pink); border-bottom:2px solid var(--pink); transform:rotate(-45deg); }
  .plan form { margin-top:auto; }
  .plan .btn { width:100%; }

  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:999px; padding:13px 24px; font:600 16px/1 var(--body); cursor:pointer; text-decoration:none; color:#0a0a0a; background:linear-gradient(135deg,var(--pink-hi),var(--pink)); transition:filter .2s; }
  .btn:hover { filter:brightness(1.1); color:#0a0a0a; }
  .btn.light { background:transparent; color:var(--text); border:1px solid #3b3b3b; }
  .btn.light:hover { border-color:var(--pink); color:#fff; filter:none; }
  .btn.sm { padding:9px 16px; font-size:14px; }
  .btn.bad { background:#b42318; color:#fff; }
  .btn.bad:hover { color:#fff; }

  label { display:block; font-weight:600; margin:16px 0 6px; }
  input[type=text], input[type=email], input[type=password], input[type=tel], input[type=file], input[type=number], input[type=date], textarea { width:100%; padding:12px 14px; border:1px solid #333; border-radius:10px; font:inherit; color:var(--text); background:#0e0e0e; }
  input[type=file]::file-selector-button { margin-right:12px; padding:8px 14px; border:1px solid #3b3b3b; border-radius:999px; background:#1b1b1b; color:var(--text); font:inherit; cursor:pointer; }
  input::placeholder, textarea::placeholder { color:#6f6f6c; }
  input[type=date] { color-scheme:dark; }
  label.check { display:flex; align-items:center; gap:10px; font-weight:500; cursor:pointer; }
  label.check input { width:18px; height:18px; accent-color:var(--pink); }
  .card-head { display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-bottom:6px; }
  .card-head h2 { margin:0; }
  /* Save button for a whole form laid out in several cards: centred under all of them. */
  .form-actions { grid-column:1 / -1; display:flex; flex-direction:column; align-items:center; gap:4px; padding-top:8px; text-align:center; }
  .form-actions .btn { min-width:220px; }
  .form-actions p { margin:6px 0 0; }
  /* On/off switch: a real checkbox (keyboard and screen readers work), drawn as a sliding toggle. */
  .switch { position:relative; display:inline-flex; align-items:center; gap:10px; margin:0; cursor:pointer; font-weight:500; user-select:none; }
  .switch input { position:absolute; opacity:0; width:1px; height:1px; }
  .switch-track { position:relative; width:46px; height:26px; flex:none; border-radius:999px; background:#2f2f2f; border:1px solid #3a3a3a; transition:background .25s, border-color .25s, box-shadow .25s; }
  .switch-track::after { content:""; position:absolute; top:3px; left:3px; width:18px; height:18px; border-radius:50%; background:#8a8a85; transition:transform .25s cubic-bezier(.3,1.5,.6,1), background .25s; }
  .switch input:checked + .switch-track { background:linear-gradient(135deg,var(--pink-hi),var(--pink)); border-color:var(--pink); box-shadow:0 0 14px rgba(255,31,122,.35); }
  .switch input:checked + .switch-track::after { transform:translateX(20px); background:#fff; }
  .switch input:focus-visible + .switch-track { outline:2px solid var(--pink-hi); outline-offset:3px; }
  .switch-text { font-size:14px; color:var(--muted); }
  .switch .on-text { display:none; color:#fff; }
  .switch input:checked ~ .switch-text .on-text { display:inline; }
  .switch input:checked ~ .switch-text .off-text { display:none; }
  input:focus, textarea:focus { outline:none; border-color:var(--pink); box-shadow:0 0 0 3px rgba(255,31,122,.25); }
  a:focus-visible, button:focus-visible { outline:3px solid var(--pink-hi); outline-offset:3px; }

  .alert { padding:13px 16px; border-radius:10px; margin-bottom:18px; border:1px solid; }
  .alert.ok { background:rgba(74,222,128,.08); border-color:rgba(74,222,128,.35); color:#c4f5d5; }
  .alert.err { background:rgba(248,113,113,.09); border-color:rgba(248,113,113,.4); color:#fecaca; }
  .alert.info { background:rgba(255,31,122,.09); border-color:rgba(255,31,122,.4); color:#ffd3e6; }
  .alert ul { margin:0; padding-left:18px; }

  .scroll { overflow-x:auto; border:1px solid var(--line); border-radius:12px; background:var(--surface); }
  table { width:100%; border-collapse:collapse; }
  th, td { text-align:left; padding:12px 14px; border-bottom:1px solid var(--line); vertical-align:top; }
  tr:last-child td { border-bottom:0; }
  th { font-weight:600; font-size:14px; color:var(--muted); background:#171717; }

  .row-link { cursor:pointer; }
  .actions { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
  .order-link { font-weight:600; text-decoration:underline; text-underline-offset:3px; text-decoration-color:rgba(255,77,151,.5); }
  .order-link:hover { text-decoration-color:currentColor; }
  tr:hover > td { background:#181818; }

  .badge { display:inline-block; padding:3px 11px; border-radius:999px; font-size:13px; font-weight:600; background:#262626; color:#d4d4d0; }
  .badge.paid { background:rgba(74,222,128,.15); color:var(--ok); }
  .badge.awaiting_verification { background:rgba(255,176,32,.16); color:var(--warn); }
  .badge.expired, .badge.cancelled { background:rgba(248,113,113,.15); color:var(--bad); }
  .badge.pending, .badge.submitted { background:rgba(255,31,122,.2); color:#ff6aa8; }
  .badge.confirmed { background:rgba(74,222,128,.15); color:#4ade80; }
  .badge.rejected { background:#d92d20; color:#fff; }

  .tabs { display:flex; gap:8px; flex-wrap:wrap; margin:18px 0; }
  .tabs a { padding:8px 16px; border:1px solid #333; border-radius:999px; background:transparent; text-decoration:none; color:var(--muted); font-weight:500; transition:border-color .2s,color .2s; }
  .tabs a:hover { border-color:var(--pink); color:#fff; }
  .tabs a.on { background:var(--pink); border-color:var(--pink); color:#0a0a0a; font-weight:600; }
  .admin { display:grid; grid-template-columns:190px minmax(0,1fr); gap:34px; align-items:start; }
  .admin-side { position:sticky; top:90px; display:flex; flex-direction:column; gap:6px; padding:14px; border:1px solid var(--line); border-radius:14px; background:rgba(255,255,255,.02); }
  .admin-side-title { margin:2px 8px 8px; font-size:12px; font-weight:600; letter-spacing:.12em; text-transform:uppercase; color:var(--muted); }
  .admin-side a { padding:10px 14px; border-radius:10px; text-decoration:none; color:var(--muted); font-weight:500; border-left:3px solid transparent; transition:background .2s,color .2s; }
  .admin-side a:hover { background:rgba(255,255,255,.05); color:#fff; }
  .admin-side a.on { background:rgba(255,31,122,.14); border-left-color:var(--pink); color:#fff; font-weight:600; }
  .admin-main > h1:first-child { margin-top:0; }
  /* Admin pages use more of the screen for their tables; the header and footer widen to match. */
  body:has(.admin) main, body:has(.admin) .bar { max-width:1600px; }
  @media (min-width:761px) { body:has(.admin) main, body:has(.admin) .bar { padding-left:32px; padding-right:32px; } }
  @media (max-width:760px) {
    .admin { grid-template-columns:1fr; gap:18px; }
    .admin-side { position:static; flex-direction:row; flex-wrap:wrap; padding:8px; }
    .admin-side-title { display:none; }
    .admin-side a { border-left:0; border-bottom:3px solid transparent; }
    .admin-side a.on { border-bottom-color:var(--pink); }
  }

  .two { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
  dl { margin:0; display:grid; grid-template-columns:max-content 1fr; gap:8px 18px; }
  dt { color:var(--muted); }
  dd { margin:0; }
  .receipt img { max-width:100%; border:1px solid var(--line); border-radius:10px; }
  .code { font-size:30px; letter-spacing:8px; text-align:center; }
  .inline { display:inline; }

  @media (max-width:760px) {
    .two { grid-template-columns:1fr; }
    .hero { padding:40px 24px 48px; }
    .hero-img { left:0; opacity:.35; }
    h1 { font-size:36px; }
    .nav { gap:16px; }
  }
  @media (prefers-reduced-motion:reduce) { * { transition:none !important; } }

  /* ---------- scroll animation (works going down AND up) ---------- */
  .js .reveal { opacity:0; transform:translateY(36px); transition:opacity .75s ease, transform .75s cubic-bezier(.2,.7,.2,1); transition-delay:var(--d,0s); will-change:opacity,transform; }
  .js .reveal.from-left { transform:translateX(-46px); }
  .js .reveal.from-right { transform:translateX(46px); }
  .js .reveal.zoom { transform:scale(.94); }
  .js .reveal.in { opacity:1; transform:none; }
  @media (prefers-reduced-motion:reduce) { .js .reveal, .js .reveal.in { opacity:1 !important; transform:none !important; } html { scroll-behavior:auto !important; } }
  html { scroll-behavior:smooth; }
  .site-header { transition:background .3s, box-shadow .3s; }
  .site-header.scrolled { background:rgba(20,20,22,.94); box-shadow:0 8px 30px rgba(0,0,0,.45); }

  /* ---------- pop-up message (form problems) ---------- */
  .popup { width:min(440px, calc(100vw - 40px)); padding:28px 26px 24px; border:1px solid rgba(255,31,122,.45); border-radius:16px; color:var(--text);
    background:radial-gradient(360px 200px at 100% 0%, rgba(255,31,122,.16), transparent 70%), var(--surface); box-shadow:0 24px 70px rgba(0,0,0,.6); }
  .popup::backdrop { background:rgba(20,20,22,.72); backdrop-filter:blur(4px); -webkit-backdrop-filter:blur(4px); }
  .popup[open] { animation:popIn .22s cubic-bezier(.2,.7,.2,1); }
  .popup h2 { display:flex; align-items:center; gap:12px; margin:0 0 14px; font-size:28px; }
  .popup h2::before { content:""; flex:none; width:10px; height:24px; border-radius:2px; transform:skewX(-14deg); background:linear-gradient(160deg,var(--pink-hi),var(--pink-lo)); }
  .popup ul { margin:0 0 22px; padding-left:20px; display:grid; gap:8px; color:#e6e6e2; }
  .popup .btn { width:100%; }
  @keyframes popIn { from { opacity:0; transform:translateY(14px) scale(.97); } to { opacity:1; transform:none; } }

  /* ---------- loading overlay, shown while a form is being sent ---------- */
  .loader { position:fixed; inset:0; z-index:1000; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:22px;
    background:rgba(20,20,22,.72); backdrop-filter:blur(4px); -webkit-backdrop-filter:blur(4px);
    opacity:0; visibility:hidden; transition:opacity .25s, visibility 0s linear .25s; cursor:wait; }
  .loader.on { opacity:1; visibility:visible; transition:opacity .25s; }
  html:not(.js) .loader { display:none; } /* without JavaScript nothing could hide it, so never show it */
  .loader-bars { display:flex; align-items:flex-end; gap:9px; height:46px; }
  .loader-bars span { width:12px; height:100%; border-radius:2px; transform-origin:bottom; transform:skewX(-14deg) scaleY(.35);
    background:linear-gradient(160deg,var(--pink-hi),var(--pink-lo)); box-shadow:0 0 22px rgba(255,31,122,.45);
    animation:loaderPulse 1s cubic-bezier(.45,0,.55,1) infinite; }
  .loader-bars span:nth-child(2) { animation-delay:.15s; }
  .loader-bars span:nth-child(3) { animation-delay:.3s; }
  .loader-text { font:600 15px/1 var(--body); letter-spacing:.16em; text-transform:uppercase; color:#d8d8d4; }
  @keyframes loaderPulse { 0%, 100% { transform:skewX(-14deg) scaleY(.35); opacity:.55; } 50% { transform:skewX(-14deg) scaleY(1); opacity:1; } }
  @media (prefers-reduced-motion:reduce) { .loader-bars span { animation:none; transform:skewX(-14deg); opacity:1; } }
</style>
@stack('styles')
</head>
<body>
@include('partials.lang-spell')
<header class="site-header"><div class="bar">
  <a class="brand" href="{{ route('home') }}">{{ config('gym.name') }}</a>
  <nav class="nav">
    {{-- the page you are on is shown in pink; each link also covers the pages that belong to it --}}
    @php $navOn = fn (...$routes) => request()->routeIs(...$routes) ? 'on' : ''; @endphp
    <a href="{{ route('home') }}" class="{{ $navOn('home') }}">{{ __('Home') }}</a>
    <a href="{{ route('plans') }}" class="{{ $navOn('plans', 'checkout') }}">{{ __('Plans') }}</a>
    <a href="{{ route('classes') }}" class="{{ $navOn('classes', 'classes.*') }}">{{ __('Classes') }}</a>
    @auth
      @if(auth()->user()->role === 'admin') <a href="{{ route('admin.orders.index') }}" class="{{ $navOn('admin.*') }}">{{ __('Admin') }}</a> @endif
      <a href="{{ route('account') }}" class="{{ $navOn('account', 'account.*', 'profile.*', 'orders.*', 'verify.*') }}">{{ __('My account') }}</a>
      <form class="inline" method="post" action="{{ route('logout') }}">@csrf <button type="submit">{{ __('Log out') }}</button></form>
    @else
      <a class="cta {{ $navOn('login', 'password.*') }}" href="{{ route('login') }}">{{ __('Log in') }}</a>
    @endauth
    <span class="lang">
      @foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
        @if(!$loop->first)<span class="muted">/</span>@endif
        <a href="{{ route('lang.switch', $code) }}" class="{{ app()->getLocale() === $code ? 'on' : '' }}" hreflang="{{ str_replace('_', '-', $code) }}">{{ $label }}</a>
      @endforeach
    </span>
  </nav>
</div></header>
<main>
  @if(session('notice')) <div class="alert ok">{{ session('notice') }}</div> @endif
  @if(session('error')) <div class="alert err">{{ session('error') }}</div> @endif
  @if($errors->any()) <div class="alert err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div> @endif
  @yield('content')
</main>
@php $popupErrors = $errors->any() ? $errors->all() : (session('error') ? [session('error')] : []); @endphp
<dialog class="popup" id="popup" aria-labelledby="popup-title" @if($popupErrors) data-open @endif>
  <h2 id="popup-title">{{ __('Please check') }}</h2>
  <ul id="popup-list">@foreach($popupErrors as $e)<li>{{ $e }}</li>@endforeach</ul>
  <button class="btn" type="button" id="popup-ok">{{ __('OK') }}</button>
</dialog>
<div class="loader on" id="loader" role="status" aria-live="polite" aria-hidden="false">
  <div class="loader-bars" aria-hidden="true"><span></span><span></span><span></span></div>
  <div class="loader-text">{{ __('Please wait...') }}</div>
</div>
<footer class="site-footer"><div class="bar">
  <span>{{ config('gym.name') }}</span>
  @if(config('gym.contact_phone'))<span>{{ config('gym.contact_phone') }}</span>@endif
</div></footer>
<script>
(function () {
  // Loading overlay: shows when a form is really being sent, and blocks clicks until the next page opens.
  var loader = document.getElementById('loader');
  var submitting = false;   // once a form is sent, only the next page may hide the loader
  // Pop-up for form problems: errors from the server after a save, and fields the browser refuses before sending.
  var popup = document.getElementById('popup'), popupList = document.getElementById('popup-list');
  function showPopup(items) {
    if (!popup || !popup.showModal) { alert(items.join('\n')); return; }
    if (items) { popupList.innerHTML = ''; items.forEach(function (t) { var li = document.createElement('li'); li.textContent = t; popupList.appendChild(li); }); }
    if (!popup.open) popup.showModal();
  }
  if (popup) {
    document.getElementById('popup-ok').addEventListener('click', function () { popup.close(); });
    popup.addEventListener('close', function () { if (firstInvalid) { firstInvalid.focus(); firstInvalid = null; } });
  }
  // Our own wording (translated), instead of the browser's message, which is always in the browser's language.
  var fieldText = {!! json_encode([
    'missing' => __('Please fill in this field.'),
    'choose' => __('Please choose an option.'),
    'email' => __('Please enter a valid email address.'),
    'number' => __('Please enter a number.'),
    'date' => __('Please enter a full date, or clear it completely.'),
    'min' => __('Must be at least :min.'),
    'max' => __('Must be no more than :max.'),
    'short' => __('Must be at least :min characters.'),
    'long' => __('Must be no more than :max characters.'),
    'step' => __('Please enter a valid value.'),
  ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
  function fieldProblem(el) {
    var v = el.validity, t = el.type;
    if (v.badInput) return t === 'date' ? fieldText.date : fieldText.number;
    if (v.valueMissing) return (t === 'checkbox' || t === 'radio' || el.tagName === 'SELECT') ? fieldText.choose : fieldText.missing;
    if (v.typeMismatch) return t === 'email' ? fieldText.email : fieldText.step;
    if (v.rangeUnderflow) return fieldText.min.replace(':min', el.min);
    if (v.rangeOverflow) return fieldText.max.replace(':max', el.max);
    if (v.tooShort) return fieldText.short.replace(':min', el.minLength);
    if (v.tooLong) return fieldText.long.replace(':max', el.maxLength);
    if (v.stepMismatch || v.patternMismatch) return fieldText.step;
    return el.validationMessage;
  }
  var invalidNow = [], firstInvalid = null;
  document.addEventListener('invalid', function (e) {
    e.preventDefault(); // use our pop-up instead of the small browser bubble
    var el = e.target, label = el.labels && el.labels[0] ? el.labels[0].textContent.trim() : (el.placeholder || el.name);
    if (!invalidNow.length) {
      firstInvalid = el;
      setTimeout(function () { showPopup(invalidNow); invalidNow = []; }, 0);
    }
    invalidNow.push(label + ': ' + fieldProblem(el));
  }, true);
  function pageReady() {
    if (submitting) return;
    setLoading(false);
    if (popup && popup.hasAttribute('data-open')) { popup.removeAttribute('data-open'); showPopup(null); } // only once
  }
  function setLoading(on) {
    if (!loader) return;
    loader.classList.toggle('on', on);
    loader.setAttribute('aria-hidden', on ? 'false' : 'true');
  }
  // Runs after the form's own onsubmit, so a "Cancel" in a confirm box does not show the loader.
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented || e.target.target === '_blank') return;
    submitting = true;
    setLoading(true);
  });
  // The loader is visible while the page itself loads (images, fonts); hide it once everything is ready.
  if (document.readyState === 'complete') pageReady();
  else window.addEventListener('load', pageReady);
  // Safety net: never leave the page covered if something is very slow to load.
  setTimeout(pageReady, 8000);
  // Coming back with the browser Back button must not leave the page covered.
  window.addEventListener('pageshow', function (e) { if (e.persisted) { submitting = false; setLoading(false); } });
})();
</script>
<script>
(function () {
  var hdr = document.querySelector('.site-header');
  function onScroll() { if (hdr) hdr.classList.toggle('scrolled', window.scrollY > 10); }
  onScroll(); window.addEventListener('scroll', onScroll, { passive:true });

  var els = document.querySelectorAll('.reveal');
  if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('in'); }); return; }

  function count(el) {
    var end = parseFloat(el.dataset.count), dur = 1400, t0 = null;
    if (isNaN(end)) return;
    function step(t) {
      if (!t0) t0 = t;
      var p = Math.min((t - t0) / dur, 1), v = Math.round(end * (1 - Math.pow(1 - p, 3)));
      el.textContent = v.toLocaleString() + (el.dataset.suffix || '');
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) {
        en.target.classList.add('in');
        en.target.querySelectorAll('[data-count]').forEach(count);
      } else {
        en.target.classList.remove('in');   // so it animates again when you scroll back
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
  els.forEach(function (e) { io.observe(e); });
  // safety net: if the observer never reports anything, do not leave the page blank
  setTimeout(function () { if (!document.querySelector('.reveal.in')) els.forEach(function (e) { e.classList.add('in'); }); }, 1800);
})();
</script>
@stack('scripts')
</body>
</html>
