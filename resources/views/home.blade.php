@extends('layout')
@section('title', config('gym.name') . ' - ' . __('Book your gym plan online'))

@push('styles')
<style>
  main { max-width:1100px; }
  .sec { margin:96px 0; }
  .eyebrow { font:600 13px/1 var(--body); letter-spacing:.18em; text-transform:uppercase; color:var(--orange-hi); margin:0 0 14px; }
  .sec h2 { font:800 clamp(30px,4.6vw,48px)/1.04 var(--display); text-transform:uppercase; margin:0 0 16px; }
  .sec h2 em { font-style:normal; color:var(--orange); }
  .lead { color:#cfcfcb; max-width:58ch; margin:0 0 30px; font-size:18px; }

  /* hero */
  .home-hero { position:relative; overflow:hidden; border:1px solid var(--line); border-radius:24px; padding:clamp(48px,9vw,110px) clamp(24px,5vw,64px);
    background: radial-gradient(900px 520px at 100% 120%, rgba(255,90,31,.55), transparent 62%), radial-gradient(500px 300px at 0% 0%, rgba(255,90,31,.10), transparent 70%), linear-gradient(180deg,#111,#0a0a0a); }
  .home-hero { animation:heroIn .9s cubic-bezier(.2,.7,.2,1) both; }
  @keyframes heroIn { from { opacity:0; transform:scale(.96) translateY(20px); } to { opacity:1; transform:none; } }
  .home-hero h1 { font-size:clamp(46px,8.5vw,96px); line-height:.95; text-transform:uppercase; margin:0 0 20px; }
  .home-hero h1 em { font-style:normal; color:var(--orange); }
  .home-hero p { max-width:46ch; font-size:19px; color:#d6d6d2; margin:0 0 30px; }
  .home-hero .hero-text { max-width:720px; }
  .btns { display:flex; flex-wrap:wrap; gap:14px; }
  .btn.big { padding:16px 30px; font-size:17px; }
  .chips { display:flex; flex-wrap:wrap; gap:10px; margin-top:44px; position:relative; z-index:2; }
  .chip { border:1px solid rgba(255,255,255,.18); border-radius:999px; padding:9px 18px; font-size:14px; color:#ddd; background:rgba(0,0,0,.35); transition:border-color .25s,color .25s,transform .25s; }
  .chip:hover { border-color:var(--orange); color:#fff; transform:translateY(-2px); }

  /* stats */
  .stats { display:grid; grid-template-columns:repeat(2,1fr); gap:26px 24px; margin-top:8px; max-width:420px; }
  .stat b { display:block; font:800 clamp(38px,5vw,54px)/1 var(--display); color:#fff; }
  .stat b i { font-style:normal; color:var(--orange); }
  .stat > span { color:var(--muted); font-size:15px; }

  /* about */
  .about { display:grid; grid-template-columns:1.1fr .9fr; gap:48px; align-items:center; }
  .about-visual { position:relative; aspect-ratio:4/3; border-radius:20px; border:1px solid var(--line); overflow:hidden;
    background: radial-gradient(420px 300px at 85% 100%, rgba(255,90,31,.6), transparent 65%), linear-gradient(135deg,#1a1a1a,#0c0c0c); }
  .about-visual::before { content:""; position:absolute; left:50%; top:50%; width:34%; height:56%; transform:translate(-50%,-50%) skewX(-14deg); border-radius:10px;
    background:linear-gradient(160deg,var(--orange-hi),var(--orange-lo)); opacity:.9; box-shadow:0 0 80px rgba(255,90,31,.45); }
  .about-visual img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }

  /* services */
  .services { display:grid; grid-template-columns:repeat(auto-fill,minmax(290px,1fr)); gap:18px; }
  .svc { position:relative; overflow:hidden; border:1px solid var(--line); border-radius:18px; padding:28px 24px 26px; min-height:210px; display:flex; flex-direction:column; justify-content:flex-end;
    background: radial-gradient(260px 200px at 100% 0%, rgba(255,90,31,.20), transparent 70%), var(--surface); transition:transform .35s, border-color .35s; }
  .svc:hover { transform:translateY(-6px); border-color:var(--orange); }
  .svc .no { position:absolute; top:18px; right:22px; font:800 54px/1 var(--display); color:rgba(255,255,255,.07); }
  .svc h3 { font:700 26px/1.1 var(--display); margin:0 0 8px; text-transform:uppercase; }
  .svc p { margin:0; color:var(--muted); font-size:15.5px; }

  /* why */
  .why { display:grid; gap:14px; }
  .why-item { border:1px solid var(--line); border-radius:16px; padding:22px 26px; background:var(--surface); display:flex; gap:20px; align-items:flex-start; transition:border-color .3s, transform .3s; }
  .why-item:hover { border-color:var(--orange); transform:translateX(6px); }
  .why-item .dot { flex:none; width:12px; height:22px; margin-top:4px; transform:skewX(-14deg); border-radius:2px; background:linear-gradient(160deg,var(--orange-hi),var(--orange-lo)); }
  .why-item h3 { font:700 22px/1.1 var(--display); margin:0 0 6px; color:var(--orange-hi); }
  .why-item p { margin:0; color:var(--muted); font-size:15.5px; }

  /* steps */
  .steps { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:18px; counter-reset:s; }
  .step { position:relative; border:1px solid var(--line); border-radius:18px; padding:30px 26px; background:var(--surface); counter-increment:s; }
  .step::before { content:counter(s); display:flex; align-items:center; justify-content:center; width:46px; height:46px; border-radius:50%; margin-bottom:18px; font:800 24px/1 var(--display); color:#0a0a0a; background:linear-gradient(135deg,var(--orange-hi),var(--orange)); }
  .step h3 { font:700 24px/1.1 var(--display); margin:0 0 8px; text-transform:uppercase; }
  .step p { margin:0; color:var(--muted); font-size:15.5px; }

  /* plans on home */
  .plan.hot { border-color:var(--orange); background:radial-gradient(300px 220px at 100% 0%, rgba(255,90,31,.22), transparent 70%), var(--surface); }
  .center { text-align:center; margin-top:30px; }

  /* faq */
  .faq { max-width:820px; }
  .faq details { border:1px solid var(--line); border-radius:14px; background:var(--surface); margin-bottom:12px; transition:border-color .25s; }
  .faq details[open] { border-color:var(--orange); }
  .faq summary { cursor:pointer; list-style:none; padding:18px 54px 18px 22px; font-weight:600; font-size:17px; position:relative; }
  .faq summary::-webkit-details-marker { display:none; }
  .faq summary::after { content:"+"; position:absolute; right:22px; top:50%; transform:translateY(-50%); font:400 28px/1 var(--body); color:var(--orange); transition:transform .3s; }
  .faq details[open] summary::after { transform:translateY(-50%) rotate(45deg); }
  .faq details p { margin:0; padding:0 22px 20px; color:var(--muted); }

  /* closing banner */
  .cta-band { text-align:center; border:1px solid var(--line); border-radius:24px; padding:clamp(44px,7vw,84px) 24px;
    background: radial-gradient(700px 360px at 50% 130%, rgba(255,90,31,.5), transparent 65%), linear-gradient(180deg,#121212,#0a0a0a); }
  .cta-band h2 { margin-bottom:12px; }
  .cta-band p { color:#cfcfcb; max-width:50ch; margin:0 auto 28px; }

  @media (max-width:820px) { .about { grid-template-columns:1fr; gap:28px; } .sec { margin:68px 0; } }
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
@endphp

{{-- ===== HERO ===== --}}
<section class="home-hero">
  @if($hasHero)<div class="hero-img" style="background-image:url('{{ asset('hero.jpg') }}')"></div>@endif
  <div class="hero-text">
    <h1>{!! __('Push your <em>limits</em> with us') !!}</h1>
    <p>{{ __('From beginner to advanced, pick a plan online, pay by bank transfer or DuitNow QR, and start training as soon as it is confirmed.') }}</p>
    <div class="btns">
      <a class="btn big" href="{{ route('plans') }}">{{ __('View plans') }}</a>
      <a class="btn big light" href="#how">{{ __('How it works') }}</a>
    </div>
  </div>
  <div class="chips">
    @foreach(['Personal training','Strength','Group classes','Cardio','Functional workouts'] as $c)<span class="chip">{{ __($c) }}</span>@endforeach
  </div>
</section>

{{-- ===== ABOUT + STATS ===== --}}
<section class="sec" id="about">
  <div class="about">
    <div class="reveal from-left">
      <p class="eyebrow">{{ __('About us') }}</p>
      <h2>{!! __('Your fitness journey <em>starts here</em>') !!}</h2>
      <p class="lead">{{ __('At :name we help you unlock your full potential. Good equipment, caring trainers and a friendly community, all in one place. Replace this paragraph with your own story.', ['name' => config('gym.name')]) }}</p>
      <div class="stats">
        @foreach($stats as $st)
          <div class="stat"><b><span data-count="{{ $st['n'] }}" data-suffix="{{ $st['s'] }}">{{ $st['n'] }}{{ $st['s'] }}</span></b><span>{{ __($st['label']) }}</span></div>
        @endforeach
      </div>
    </div>
    <div class="about-visual reveal from-right">
      @if($aboutImg)<img src="{{ asset('about.jpg') }}" alt="">@endif
    </div>
  </div>
</section>

{{-- ===== SERVICES ===== --}}
<section class="sec" id="services">
  <div class="reveal">
    <p class="eyebrow">{{ __('Our services') }}</p>
    <h2>{!! __('Training <em>tailored</em> for you') !!}</h2>
    <p class="lead">{{ __('Whatever your goal, there is a session that fits. Edit these cards to match what you really offer.') }}</p>
  </div>
  <div class="services">
    @foreach([
      ['Personal training','One-to-one coaching built around your goal, pace and schedule.'],
      ['Group classes','High-energy classes that keep you motivated, with a trainer leading every session.'],
      ['Strength training','Free weights and machines, with guidance on safe and effective form.'],
      ['Cardio zone','Build stamina and burn calories with treadmills, bikes and rowers.'],
      ['Functional workouts','Move better in daily life with balance, core and mobility work.'],
      ['Recovery and stretching','Cool down, release tension and get ready for your next session.'],
    ] as $i => $svc)
      <div class="svc reveal" style="--d:{{ ($i % 3) * 0.1 }}s">
        <span class="no">{{ sprintf('%02d', $i + 1) }}</span>
        <h3>{{ __($svc[0]) }}</h3>
        <p>{{ __($svc[1]) }}</p>
      </div>
    @endforeach
  </div>
</section>

{{-- ===== WHY CHOOSE US ===== --}}
<section class="sec" id="why">
  <div class="reveal">
    <p class="eyebrow">{{ __('Why choose us') }}</p>
    <h2>{!! __('Why train <em>with us</em>?') !!}</h2>
  </div>
  <div class="why">
    @foreach([
      ['Quality equipment','Well-maintained machines and free weights for every level.'],
      ['Expert trainers','Friendly, qualified coaches who guide you step by step.'],
      ['A wide range of classes','Something for every goal, from strength to cardio to stretching.'],
      ['A welcoming community','Train alongside people who cheer you on.'],
    ] as $i => $w)
      <div class="why-item reveal {{ $i % 2 ? 'from-right' : 'from-left' }}">
        <span class="dot"></span>
        <div><h3>{{ __($w[0]) }}</h3><p>{{ __($w[1]) }}</p></div>
      </div>
    @endforeach
  </div>
</section>

{{-- ===== HOW IT WORKS ===== --}}
<section class="sec" id="how">
  <div class="reveal">
    <p class="eyebrow">{{ __('How it works') }}</p>
    <h2>{!! __('Book in <em>3 easy steps</em>') !!}</h2>
  </div>
  <div class="steps">
    <div class="step reveal" style="--d:0s"><h3>{{ __('Pick a plan') }}</h3><p>{{ __('Choose the pass that suits you and create your account in a minute.') }}</p></div>
    <div class="step reveal" style="--d:.12s"><h3>{{ __('Pay and upload') }}</h3><p>{{ __('Transfer by bank or scan the DuitNow QR, then upload your receipt.') }}</p></div>
    <div class="step reveal" style="--d:.24s"><h3>{{ __('Start training') }}</h3><p>{{ __('Once the gym confirms your payment, your sessions are ready in My account.') }}</p></div>
  </div>
</section>

{{-- ===== PLANS ===== --}}
<section class="sec" id="plans">
  <div class="reveal">
    <p class="eyebrow">{{ __('Plans') }}</p>
    <h2>{!! __('Flexible plans <em>for every goal</em>') !!}</h2>
  </div>
  <div class="grid">
    @forelse($plans->take(3) as $plan)
      @php $rm = $plan->price_sen / 100; @endphp
      <div class="card plan reveal {{ $loop->iteration === 2 ? 'hot' : '' }}" style="--d:{{ $loop->index * 0.1 }}s">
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
    @empty
      <p class="muted">{{ __('No plans are available yet.') }}</p>
    @endforelse
  </div>
  @if($plans->count() > 3)
    <div class="center reveal"><a class="btn light" href="{{ route('plans') }}">{{ __('See all plans') }}</a></div>
  @endif
</section>

{{-- ===== FAQ ===== --}}
<section class="sec" id="faq">
  <div class="reveal">
    <p class="eyebrow">{{ __('FAQ') }}</p>
    <h2>{!! __('Questions? <em>Answered</em>') !!}</h2>
  </div>
  <div class="faq">
    <details class="reveal"><summary>{{ __('How do I pay?') }}</summary><p>{{ __('By bank transfer or DuitNow QR. After you place an order, you will see the payment details. Transfer, then upload your receipt on the order page.') }}</p></details>
    <details class="reveal"><summary>{{ __('When does my plan start?') }}</summary><p>{{ __('As soon as the gym checks your receipt and confirms the payment. You will see your sessions in My account.') }}</p></details>
    <details class="reveal"><summary>{{ __('How long do I have to pay after ordering?') }}</summary><p>{{ __('Orders wait for payment for :hours hours. After that the order expires and you can simply choose the plan again.', ['hours' => config('gym.order_expiry_hours')]) }}</p></details>
    <details class="reveal"><summary>{{ __('My receipt was rejected. What now?') }}</summary><p>{{ __('Open the order from My account, read the reason, and upload a new receipt. You can also cancel the order.') }}</p></details>
    <details class="reveal"><summary>{{ __('Can I cancel an order?') }}</summary><p>{{ config('gym.contact_phone') ? __('Yes. You can cancel any order that is waiting for payment or waiting for the gym to verify it. Paid orders cannot be cancelled online, please contact the gym on :phone.', ['phone' => config('gym.contact_phone')]) : __('Yes. You can cancel any order that is waiting for payment or waiting for the gym to verify it. Paid orders cannot be cancelled online, please contact the gym.') }}</p></details>
  </div>
</section>

{{-- ===== CLOSING BANNER ===== --}}
<section class="sec cta-band reveal zoom">
  <h2>{!! __('Ready to <em>grow?</em>') !!}</h2>
  <p>{{ __('Take the first step toward a stronger, healthier you. Pick a plan and we will see you at the gym.') }}</p>
  <a class="btn big" href="{{ route('plans') }}">{{ __('Choose my plan') }}</a>
</section>
@endsection
