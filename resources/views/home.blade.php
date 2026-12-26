@extends('layout')
@section('title', config('gym.name') . ' - ' . __('Book your gym plan online'))

@include('partials.motion')

@push('styles')
<style>
  main { max-width:1100px; }
  .sec { margin:110px 0; }
  .eyebrow { font:600 13px/1 var(--body); letter-spacing:.18em; text-transform:uppercase; color:var(--pink-hi); margin:0 0 14px; }
  .sec h2 { font:800 clamp(34px,5.2vw,58px)/1 var(--display); text-transform:uppercase; margin:0 0 16px; }
  .sec h2 em, .m-hero h1 em { font-style:normal; color:var(--pink); }
  .lead { color:#cfcfcb; max-width:58ch; margin:0 0 30px; font-size:18px; }
  .btns { display:flex; flex-wrap:wrap; gap:14px; }
  .btn.big { padding:17px 32px; font-size:17px; }
  .center { text-align:center; margin-top:34px; }

  /* ===== hero: text on the left, fanned cards + sticker on the right ===== */
  .m-hero { display:grid; grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr); gap:40px; align-items:center; min-height:calc(100vh - 150px); padding:10px 0 20px; }
  .m-hero h1 { font-size:clamp(52px,8.4vw,108px); line-height:.9; text-transform:uppercase; margin:0 0 24px; }
  .m-hero-lead { max-width:44ch; font-size:19px; color:#d6d6d2; margin:0 0 32px; }
  .chips { display:flex; flex-wrap:wrap; gap:10px; margin-top:40px; }
  .chip { border:1px solid rgba(255,255,255,.18); border-radius:999px; padding:9px 18px; font-size:14px; color:#ddd; background:rgba(0,0,0,.35); transition:border-color .25s,color .25s,transform .4s cubic-bezier(.34,1.56,.64,1); }
  .chip:hover { border-color:var(--pink); color:#fff; transform:translateY(-3px) rotate(-2deg); }

  .m-hero-fan { position:relative; height:clamp(380px,44vw,520px); isolation:isolate; }
  .m-hero-fan::before { content:""; position:absolute; inset:5% -12% -6% -4%; z-index:-1; border-radius:50%; background:radial-gradient(closest-side, rgba(255,31,122,.42), transparent); filter:blur(10px); }
  .m-hero-fan .fan-item { position:absolute; top:8%; width:44%; height:82%; }
  .m-hero-fan .fan-item:nth-child(1) { left:0; }
  .m-hero-fan .fan-item:nth-child(2) { left:28%; z-index:2; }
  .m-hero-fan .fan-item:nth-child(3) { left:56%; }
  /* the outer cards show their title on the side that is not covered by the middle card */
  .m-hero-fan .fan-item:nth-child(1) .hcard { padding-right:34%; }
  .m-hero-fan .fan-item:nth-child(3) .hcard { padding-left:34%; align-items:flex-end; text-align:right; }
  .m-hero-fan .fan-item:nth-child(3) .hcard .no { left:auto; right:22px; }
  .m-hero-fan .fan-item:hover { z-index:5; }
  .m-hero-fan .sticker { right:-2%; bottom:-2%; }

  .hcard { position:relative; height:100%; overflow:hidden; border-radius:26px; padding:24px; display:flex; flex-direction:column; justify-content:flex-end; gap:12px;
    border:1px solid var(--line); background:radial-gradient(260px 220px at 100% 0%, rgba(255,31,122,.25), transparent 70%), var(--surface); box-shadow:0 30px 60px rgba(0,0,0,.55); }
  .hcard.orange { color:#0a0a0a; border-color:transparent; background:linear-gradient(160deg,var(--pink-hi),var(--pink-lo)); }
  .hcard .img { position:absolute; inset:0; background-size:cover; background-position:center; transition:transform .9s cubic-bezier(.2,.7,.2,1); }
  .hcard .img::after { content:""; position:absolute; inset:0; background:linear-gradient(0deg, rgba(10,10,10,.92) 8%, rgba(10,10,10,.1) 60%), linear-gradient(0deg, rgba(255,31,122,.3), transparent 50%); }
  .fan-item:hover .hcard .img { transform:scale(1.07); }
  .hcard > :not(.img) { position:relative; }
  .hcard .no { position:absolute; top:20px; left:22px; font:800 64px/1 var(--display); opacity:.2; }
  .hcard h3 { margin:0; font:800 clamp(18px,1.9vw,28px)/.95 var(--display); text-transform:uppercase; }
  .hcard .mark { width:12px; height:22px; border-radius:2px; transform:skewX(-14deg); background:linear-gradient(160deg,var(--pink-hi),var(--pink-lo)); }
  .hcard.orange .mark { background:#0a0a0a; }

  /* ===== about + stats ===== */
  .about { display:grid; grid-template-columns:1.1fr .9fr; gap:56px; align-items:center; }
  .stats { display:grid; grid-template-columns:repeat(2,1fr); gap:26px 24px; margin-top:8px; max-width:420px; }
  .stat b { display:block; font:800 clamp(40px,5vw,58px)/1 var(--display); color:#fff; }
  .stat > span { color:var(--muted); font-size:15px; }
  .about-visual { position:relative; aspect-ratio:4/3; border-radius:26px; border:1px solid var(--line); overflow:hidden; box-shadow:0 30px 70px rgba(0,0,0,.5);
    background:radial-gradient(420px 300px at 85% 100%, rgba(255,31,122,.6), transparent 65%), linear-gradient(135deg,#1a1a1a,#0c0c0c); }
  .about-visual::before { content:""; position:absolute; left:50%; top:50%; width:34%; height:56%; transform:translate(-50%,-50%) skewX(-14deg); border-radius:10px;
    background:linear-gradient(160deg,var(--pink-hi),var(--pink-lo)); opacity:.9; box-shadow:0 0 80px rgba(255,31,122,.45); }
  .about-visual img { position:absolute; inset:-8% 0; width:100%; height:116%; object-fit:cover; }

  /* ===== services: cards stacked, thrown away as you scroll (wide screens) or a grid (phones) ===== */
  .stack-cards { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:18px; margin-top:30px; }
  .stack-card { position:relative; overflow:hidden; min-height:260px; border-radius:28px; padding:32px 32px 34px; display:flex; flex-direction:column; justify-content:space-between; gap:24px;
    border:1px solid var(--line); background:radial-gradient(400px 260px at 100% 0%, rgba(255,31,122,.22), transparent 70%), var(--surface); }
  .stack-card .no { font:800 clamp(64px,7vw,104px)/.85 var(--display); opacity:.22; }
  .stack-card h3 { margin:0 0 10px; font:800 clamp(30px,3.4vw,48px)/.95 var(--display); text-transform:uppercase; }
  .stack-card p { margin:0; max-width:36ch; font-size:17px; color:var(--muted); }
  /* cards 01, 03, 05: dark grey card, pink number, title and text (pink only as the accent) */
  .stack-card.s-orange { color:var(--pink); border-color:rgba(255,31,122,.45); background:var(--surface); }
  .stack-card.s-orange p { color:var(--pink-hi); }
  .stack-card.s-orange .no { color:var(--pink); opacity:1; }
  .stack-card.s-light { color:#0a0a0a; border-color:transparent; background:var(--text); }
  .stack-card.s-light p { color:#4a4a47; }
  .stack-card.s-light .no { color:var(--pink); opacity:1; }
  .stack-final { justify-content:center; align-items:flex-start; background:var(--black); border:2px dashed rgba(255,31,122,.55); }
  .stack-final h3 em { font-style:normal; color:var(--pink); }
  .stack-progress, .stack-bar { display:none; }
  .is-stacked .stack-pin { height:100vh; display:grid; grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr); gap:64px; align-items:center; padding:90px 0 40px; }
  .is-stacked .stack-cards { display:block; position:relative; height:min(440px,60vh); margin:0; }
  .is-stacked .stack-card { position:absolute; inset:0; box-shadow:0 30px 70px rgba(0,0,0,.55); will-change:transform; }
  .is-stacked .stack-progress { display:flex; align-items:baseline; gap:8px; margin-top:26px; font:800 22px/1 var(--display); color:var(--muted); }
  .is-stacked .stack-progress b { font-size:60px; color:var(--pink); }
  .is-stacked .stack-bar { display:block; max-width:260px; height:4px; margin-top:14px; border-radius:99px; overflow:hidden; background:var(--line); }
  .stack-bar i { display:block; height:100%; background:var(--pink); transform-origin:left; transform:scaleX(0); }

  /* ===== why: fanned cards ===== */
  .why-card { height:100%; border-radius:22px; padding:26px 24px 28px; border:1px solid var(--line); background:var(--surface); box-shadow:0 22px 50px rgba(0,0,0,.4); }
  .why-card .dot { display:block; width:12px; height:22px; margin-bottom:18px; transform:skewX(-14deg); border-radius:2px; background:linear-gradient(160deg,var(--pink-hi),var(--pink-lo)); }
  .why-card h3 { margin:0 0 8px; font:800 26px/1 var(--display); text-transform:uppercase; color:var(--pink-hi); }
  .why-card p { margin:0; color:var(--muted); font-size:15.5px; }
  .fan-item:nth-child(2) .why-card { color:#0a0a0a; border-color:transparent; background:linear-gradient(150deg,var(--pink-hi),var(--pink-lo)); }
  .fan-item:nth-child(2) .why-card h3 { color:#0a0a0a; }
  .fan-item:nth-child(2) .why-card p { color:rgba(10,10,10,.78); }
  .fan-item:nth-child(2) .why-card .dot { background:#0a0a0a; }

  /* ===== how it works ===== */
  .steps { counter-reset:s; }
  .step { position:relative; height:100%; border:1px solid var(--line); border-radius:22px; padding:30px 26px; background:var(--surface); counter-increment:s; box-shadow:0 22px 50px rgba(0,0,0,.4); }
  .step::before { content:counter(s); display:flex; align-items:center; justify-content:center; width:54px; height:54px; border-radius:50%; margin-bottom:20px; transform:rotate(-8deg);
    font:800 28px/1 var(--display); color:#0a0a0a; background:linear-gradient(135deg,var(--pink-hi),var(--pink)); }
  .step h3 { margin:0 0 8px; font:800 26px/1 var(--display); text-transform:uppercase; }
  .step p { margin:0; color:var(--muted); font-size:15.5px; }

  /* ===== plans ===== */
  .fan-inner.card { height:100%; }
  .plan.hot { border-color:var(--pink); background:radial-gradient(300px 220px at 100% 0%, rgba(255,31,122,.22), transparent 70%), var(--surface); }

  /* ===== faq ===== */
  .faq { max-width:820px; }
  .faq details { border:1px solid var(--line); border-radius:16px; background:var(--surface); margin-bottom:12px; transition:border-color .25s, transform .5s cubic-bezier(.34,1.56,.64,1); }
  .faq details:hover { transform:translateX(6px); }
  .faq details[open] { border-color:var(--pink); }
  .faq summary { cursor:pointer; list-style:none; padding:19px 54px 19px 22px; font-weight:600; font-size:17px; position:relative; }
  .faq summary::-webkit-details-marker { display:none; }
  .faq summary::after { content:"+"; position:absolute; right:22px; top:50%; transform:translateY(-50%); font:400 28px/1 var(--body); color:var(--pink); transition:transform .45s cubic-bezier(.34,1.56,.64,1); }
  .faq details[open] summary::after { transform:translateY(-50%) rotate(135deg); }
  .faq details p { margin:0; padding:0 22px 20px; color:var(--muted); }

  /* ===== closing banner ===== */
  .cta-band { position:relative; text-align:center; border:1px solid var(--line); border-radius:30px; padding:clamp(56px,8vw,100px) 24px;
    background:radial-gradient(700px 360px at 50% 130%, rgba(255,31,122,.5), transparent 65%), linear-gradient(180deg,#121212,#0a0a0a); }
  .cta-band h2 { font-size:clamp(44px,7vw,84px) !important; margin-bottom:14px !important; }
  .cta-band p { color:#cfcfcb; max-width:50ch; margin:0 auto 30px; }
  .cta-band .sticker { top:-46px; right:6%; }

  @media (max-width:900px) {
    .m-hero { grid-template-columns:1fr; min-height:0; gap:18px; padding-top:20px; }
    .m-hero-fan { height:clamp(300px,80vw,420px); margin:0 4%; }
    .about { grid-template-columns:1fr; gap:30px; }
    .sec { margin:76px 0; }
  }
</style>
@endpush

@section('content')
@php
  $hasHero = file_exists(public_path('hero.jpg'));
  $aboutImg = file_exists(public_path('about.jpg'));

  // ===== EDIT THESE numbers to your real ones (or delete the whole $stats block + the stats section) =====
  $stats = [
    ['n' => 5,   's' => '+',  'label' => 'Years of experience'],
    ['n' => 500, 's' => '+',  'label' => 'Happy members'],
    ['n' => 30,  's' => '+',  'label' => 'Classes every week'],
    ['n' => 8,   's' => '',   'label' => 'Certified trainers'],
  ];
  $chips = ['Personal training','Strength','Group classes','Cardio','Functional workouts'];
  $services = [
    ['Personal training','One-to-one coaching built around your goal, pace and schedule.'],
    ['Group classes','High-energy classes that keep you motivated, with a trainer leading every session.'],
    ['Strength training','Free weights and machines, with guidance on safe and effective form.'],
    ['Cardio zone','Build stamina and burn calories with treadmills, bikes and rowers.'],
    ['Functional workouts','Move better in daily life with balance, core and mobility work.'],
    ['Recovery and stretching','Cool down, release tension and get ready for your next session.'],
  ];
  $ring = mb_strtoupper(config('gym.name'));
@endphp

{{-- ===== HERO ===== --}}
<section class="m-hero" data-hero>
  <div>
    <h1>{!! __('Push your <em>limits</em> with us') !!}</h1>
    <p class="m-hero-lead" data-hero-fade>{{ __('From beginner to advanced, pick a plan online, pay by bank transfer or DuitNow QR, and start training as soon as it is confirmed.') }}</p>
    <div class="btns">
      <a class="btn big" data-hero-pop href="{{ route('plans') }}">{{ __('View plans') }}</a>
      <a class="btn big light" data-hero-pop href="#how">{{ __('How it works') }}</a>
    </div>
    <div class="chips">
      @foreach($chips as $c)<span class="chip" data-hero-fade>{{ __($c) }}</span>@endforeach
    </div>
  </div>

  <div class="m-hero-fan" data-fan>
    <div class="fan-item" style="--r:-8deg;--y:26px">
      <div class="fan-inner hcard"><span class="no">01</span><span class="mark"></span><h3>{{ __('Personal training') }}</h3></div>
    </div>
    <div class="fan-item" style="--r:2deg;--y:-14px">
      <div class="fan-inner hcard @unless($hasHero) orange @endunless">
        @if($hasHero)<div class="img" style="background-image:url('{{ asset('hero.jpg') }}')"></div>@endif
        <span class="no">02</span><span class="mark"></span><h3>{{ __('Strength') }}</h3>
      </div>
    </div>
    <div class="fan-item" style="--r:9deg;--y:34px">
      <div class="fan-inner hcard"><span class="no">03</span><span class="mark"></span><h3>{{ __('Group classes') }}</h3></div>
    </div>
    <div class="sticker" aria-hidden="true">
      <div class="sticker-in">
        <svg class="ring" viewBox="0 0 200 200"><defs><path id="ring-hero" d="M100,100 m-80,0 a80,80 0 1,1 160,0 a80,80 0 1,1 -160,0"/></defs>
          <text><textPath href="#ring-hero" textLength="496" lengthAdjust="spacing">{{ $ring }} &#9733; {{ $ring }} &#9733;</textPath></text></svg>
        <div class="core"><b>{{ $stats[1]['n'] }}{{ $stats[1]['s'] }}</b><small>{{ __($stats[1]['label']) }}</small></div>
      </div>
    </div>
  </div>
</section>

{{-- ===== SCROLLING TEXT BANDS ===== --}}
<div class="marquee" aria-hidden="true">
  @foreach(['a', 'b'] as $row)
    <div class="mq-row {{ $row }}"><div class="mq-track">
      @for($k = 0; $k < 4; $k++)@foreach($chips as $c)<span class="mq-item">{{ __($c) }}</span>@endforeach @endfor
    </div></div>
  @endforeach
</div>

{{-- ===== ABOUT + STATS ===== --}}
<section class="sec" id="about">
  <div class="about">
    <div>
      <p class="eyebrow" data-rise>{{ __('About us') }}</p>
      <h2 data-split>{!! __('Your fitness journey <em>starts here</em>') !!}</h2>
      <p class="lead" data-rise>{{ __('At :name we help you unlock your full potential. Good equipment, caring trainers and a friendly community, all in one place. Replace this paragraph with your own story.', ['name' => config('gym.name')]) }}</p>
      <div class="stats">
        @foreach($stats as $st)
          <div class="stat" data-rise><b><span data-count="{{ $st['n'] }}" data-suffix="{{ $st['s'] }}">{{ $st['n'] }}{{ $st['s'] }}</span></b><span>{{ __($st['label']) }}</span></div>
        @endforeach
      </div>
    </div>
    <div class="fan-item" style="--r:3deg" data-fan>
      <div class="fan-inner about-visual">
        @if($aboutImg)<img src="{{ asset('about.jpg') }}" alt="" data-parallax>@endif
      </div>
    </div>
  </div>
</section>

{{-- ===== SERVICES (stacked cards) ===== --}}
<section class="sec" id="services" data-stack>
  <div class="stack-pin">
    <div>
      <p class="eyebrow" data-rise>{{ __('Our services') }}</p>
      <h2 data-split>{!! __('Training <em>tailored</em> for you') !!}</h2>
      <p class="lead" data-rise>{{ __('Whatever your goal, there is a session that fits. Edit these cards to match what you really offer.') }}</p>
      <div class="stack-progress" aria-hidden="true"><b data-stack-count>01</b><span>/ {{ sprintf('%02d', count($services)) }}</span></div>
      <div class="stack-bar" aria-hidden="true"><i></i></div>
    </div>
    <div class="stack-cards">
      @foreach($services as $i => $svc)
        <article class="stack-card {{ $i % 2 ? 's-light' : 's-orange' }}" data-stack-card>
          <span class="no">{{ sprintf('%02d', $i + 1) }}</span>
          <div><h3>{{ __($svc[0]) }}</h3><p>{{ __($svc[1]) }}</p></div>
        </article>
      @endforeach
      <article class="stack-card stack-final" data-stack-final>
        <h3>{!! __('Flexible plans <em>for every goal</em>') !!}</h3>
        <a class="btn big" href="{{ route('plans') }}">{{ __('View plans') }}</a>
      </article>
    </div>
  </div>
</section>

{{-- ===== WHY CHOOSE US ===== --}}
<section class="sec" id="why">
  <p class="eyebrow" data-rise>{{ __('Why choose us') }}</p>
  <h2 data-split>{!! __('Why train <em>with us</em>?') !!}</h2>
  <div class="fan-grid" data-fan>
    @foreach([
      ['Quality equipment','Well-maintained machines and free weights for every level.'],
      ['Expert trainers','Friendly, qualified coaches who guide you step by step.'],
      ['A wide range of classes','Something for every goal, from strength to cardio to stretching.'],
      ['A welcoming community','Train alongside people who cheer you on.'],
    ] as $w)
      <div class="fan-item"><div class="fan-inner why-card"><span class="dot"></span><h3>{{ __($w[0]) }}</h3><p>{{ __($w[1]) }}</p></div></div>
    @endforeach
  </div>
</section>

{{-- ===== HOW IT WORKS ===== --}}
<section class="sec" id="how">
  <p class="eyebrow" data-rise>{{ __('How it works') }}</p>
  <h2 data-split>{!! __('Book in <em>3 easy steps</em>') !!}</h2>
  <div class="fan-grid steps" data-fan>
    <div class="fan-item"><div class="fan-inner step"><h3>{{ __('Pick a plan') }}</h3><p>{{ __('Choose the pass that suits you and create your account in a minute.') }}</p></div></div>
    <div class="fan-item"><div class="fan-inner step"><h3>{{ __('Pay online or upload') }}</h3><p>{{ __('Pay online by FPX through Billplz, or transfer by bank or DuitNow QR and upload your receipt.') }}</p></div></div>
    <div class="fan-item"><div class="fan-inner step"><h3>{{ __('Start training') }}</h3><p>{{ __('Once the gym confirms your payment, your sessions are ready in My account.') }}</p></div></div>
  </div>
</section>

{{-- ===== PLANS ===== --}}
<section class="sec" id="plans">
  <p class="eyebrow" data-rise>{{ __('Plans') }}</p>
  <h2 data-split>{!! __('Flexible plans <em>for every goal</em>') !!}</h2>
  <div class="fan-grid" data-fan>
    @forelse($plans->take(3) as $plan)
      @php $rm = $plan->price_sen / 100; @endphp
      <div class="fan-item">
        <div class="fan-inner card plan {{ $loop->iteration === 2 ? 'hot' : '' }}">
          <h3 class="plan-name">{{ $plan->name }}</h3>
          <div class="price"><small>RM</small>{{ fmod($rm, 1) == 0 ? number_format($rm, 0) : number_format($rm, 2) }}</div>
          @if($plan->description)<div class="muted">{{ $plan->description }}</div>@endif
          <ul class="feat">
            <li>{{ trans_choice(':count session|:count sessions', $plan->sessions) }}</li>
            <li>{{ $plan->valid_days ? __('Valid for :days days', ['days' => $plan->valid_days]) : __('No expiry') }}</li>
            @if($plan->max_share > 0)<li>{{ trans_choice('Share with :count friend|Share with :count friends', $plan->max_share) }}</li>@endif
          </ul>
          <form method="post" action="{{ route('plans.select', $plan->id) }}">@csrf
            <button class="btn" type="submit">{{ __('Select this plan') }}</button></form>
        </div>
      </div>
    @empty
      <p class="muted">{{ __('No plans are available yet.') }}</p>
    @endforelse
  </div>
  @if($plans->count() > 3)
    <div class="center"><a class="btn light" data-pop href="{{ route('plans') }}">{{ __('See all plans') }}</a></div>
  @endif
</section>

{{-- ===== FAQ ===== --}}
<section class="sec" id="faq">
  <p class="eyebrow" data-rise>{{ __('FAQ') }}</p>
  <h2 data-split>{!! __('Questions? <em>Answered</em>') !!}</h2>
  <div class="faq">
    <details data-rise><summary>{{ __('How do I pay?') }}</summary><p>{{ __('Two ways. Pay online by FPX through Billplz and your plan is activated straight away. Or transfer by bank or DuitNow QR, then upload your receipt on the order page and we activate your plan after checking it.') }}</p></details>
    <details data-rise><summary>{{ __('When does my plan start?') }}</summary><p>{{ __('As soon as the gym checks your receipt and confirms the payment. You will see your sessions in My account.') }}</p></details>
    <details data-rise><summary>{{ __('How long do I have to pay after ordering?') }}</summary><p>{{ __('Orders wait for payment for :hours hours. After that the order expires and you can simply choose the plan again.', ['hours' => config('gym.order_expiry_hours')]) }}</p></details>
    <details data-rise><summary>{{ __('My receipt was rejected. What now?') }}</summary><p>{{ __('Open the order from My account, read the reason, and upload a new receipt. You can also cancel the order.') }}</p></details>
    <details data-rise><summary>{{ __('Can I cancel an order?') }}</summary><p>{{ config('gym.contact_phone') ? __('Yes. You can cancel any order that is waiting for payment or waiting for the gym to verify it. Paid orders cannot be cancelled online, please contact the gym on :phone.', ['phone' => config('gym.contact_phone')]) : __('Yes. You can cancel any order that is waiting for payment or waiting for the gym to verify it. Paid orders cannot be cancelled online, please contact the gym.') }}</p></details>
  </div>
</section>

{{-- ===== CLOSING BANNER ===== --}}
<section class="sec cta-band">
  <div class="sticker" aria-hidden="true">
    <div class="sticker-in">
      <svg class="ring" viewBox="0 0 200 200"><defs><path id="ring-cta" d="M100,100 m-80,0 a80,80 0 1,1 160,0 a80,80 0 1,1 -160,0"/></defs>
        <text><textPath href="#ring-cta" textLength="496" lengthAdjust="spacing">{{ $ring }} &#9733; {{ $ring }} &#9733;</textPath></text></svg>
      <div class="core"><span class="bars"><i></i><i></i><i></i></span></div>
    </div>
  </div>
  <h2 data-split>{!! __('Ready to <em>grow?</em>') !!}</h2>
  <p data-rise>{{ __('Take the first step toward a stronger, healthier you. Pick a plan and we will see you at the gym.') }}</p>
  <a class="btn big" data-pop href="{{ route('plans') }}">{{ __('Choose my plan') }}</a>
</section>
@endsection
