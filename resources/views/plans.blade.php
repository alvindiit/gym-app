@extends('layout')
@section('title', 'Plans - ' . config('gym.name'))
@section('content')
@php $hasHero = file_exists(public_path('hero.jpg')); @endphp
<section class="hero reveal zoom">
  @if($hasHero)<div class="hero-img" style="background-image:url('{{ asset('hero.jpg') }}')"></div>@endif
  <div class="hero-text">
    <h1>Pick your plan.<br>Start training.</h1>
    <p>Choose a class pass, pay by bank transfer or DuitNow QR, and your sessions are ready as soon as the gym confirms your payment.</p>
  </div>
</section>

<div class="grid">
  @forelse($plans as $plan)
    @php $rm = $plan->price_sen / 100; @endphp
    <div class="card plan reveal" style="--d:{{ $loop->index * 0.08 }}s">
      <h2 class="plan-name">{{ $plan->name }}</h2>
      <div class="price"><small>RM</small>{{ fmod($rm, 1) == 0 ? number_format($rm, 0) : number_format($rm, 2) }}</div>
      @if($plan->description)<div class="muted">{{ $plan->description }}</div>@endif
      <ul class="feat">
        <li>{{ $plan->sessions }} {{ $plan->sessions == 1 ? 'session' : 'sessions' }}</li>
        <li>{{ $plan->valid_days ? 'Valid for ' . $plan->valid_days . ' days' : 'No expiry' }}</li>
        @if($plan->max_share > 0)<li>Share with {{ $plan->max_share }} {{ $plan->max_share == 1 ? 'friend' : 'friends' }}</li>@endif
      </ul>
      <form method="post" action="{{ route('plans.select', $plan->id) }}">@csrf
        <button class="btn" type="submit">Select this plan</button></form>
    </div>
  @empty
    <p class="muted">No plans are available yet.</p>
  @endforelse
</div>
@endsection
