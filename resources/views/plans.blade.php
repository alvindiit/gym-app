@extends('layout')
@section('title', __('Plans') . ' - ' . config('gym.name'))

@include('partials.motion')

@push('styles')
<style>
  .p-hero { min-height:clamp(320px,42vw,440px); display:flex; align-items:center; margin-bottom:0; border-radius:30px; }
  .p-hero h1 { font-size:clamp(48px,8vw,96px); line-height:.9; text-transform:uppercase; }
  .p-hero .sticker { right:6%; bottom:12%; }
  .plans-band { margin-top:6px; margin-bottom:10px; }
  .plans-fan { padding-top:24px; }
  .plans-fan .fan-inner.card { height:100%; }
  @media (max-width:760px) { .p-hero .sticker { right:5%; top:16px; bottom:auto; width:96px; } .p-hero .sticker .core b { font-size:26px; } }
</style>
@endpush

@section('content')
@php
  $hasHero = file_exists(public_path('hero.jpg'));
  $ring = mb_strtoupper(config('gym.name'));
  $chips = ['Personal training','Strength','Group classes','Cardio','Functional workouts'];
@endphp

<section class="hero p-hero" data-hero>
  @if($hasHero)<div class="hero-img" style="background-image:url('{{ asset('hero.jpg') }}')"></div>@endif
  <div class="hero-text">
    <h1>{{ __('Pick your plan.') }}<br>{{ __('Start training.') }}</h1>
    <p data-hero-fade>{{ __('Choose a class pass, pay by bank transfer or DuitNow QR, and your sessions are ready as soon as the gym confirms your payment.') }}</p>
  </div>
  @if($plans->count())
    <div class="sticker" aria-hidden="true">
      <div class="sticker-in">
        <svg class="ring" viewBox="0 0 200 200"><defs><path id="ring-plans" d="M100,100 m-80,0 a80,80 0 1,1 160,0 a80,80 0 1,1 -160,0"/></defs>
          <text><textPath href="#ring-plans" textLength="496" lengthAdjust="spacing">{{ $ring }} &#9733; {{ $ring }} &#9733;</textPath></text></svg>
        <div class="core"><b>{{ $plans->count() }}</b><small>{{ __('Plans') }}</small></div>
      </div>
    </div>
  @endif
</section>

<div class="marquee plans-band" aria-hidden="true">
  @foreach(['a', 'b'] as $row)
    <div class="mq-row {{ $row }}"><div class="mq-track">
      @for($k = 0; $k < 4; $k++)@foreach($chips as $c)<span class="mq-item">{{ __($c) }}</span>@endforeach @endfor
    </div></div>
  @endforeach
</div>

<div class="fan-grid plans-fan" data-fan>
  @forelse($plans as $plan)
    @php $rm = $plan->price_sen / 100; @endphp
    <div class="fan-item">
      <div class="fan-inner card plan">
        <h2 class="plan-name">{{ $plan->name }}</h2>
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
@endsection
