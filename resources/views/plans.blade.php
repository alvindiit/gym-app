@extends('layout')
@section('title', __('Plans') . ' - ' . config('gym.name'))
@section('content')
@php $hasHero = file_exists(public_path('hero.jpg')); @endphp
<section class="hero reveal zoom">
  @if($hasHero)<div class="hero-img" style="background-image:url('{{ asset('hero.jpg') }}')"></div>@endif
  <div class="hero-text">
    <h1>{{ __('Pick your plan.') }}<br>{{ __('Start training.') }}</h1>
    <p>{{ __('Choose a class pass, pay by bank transfer or DuitNow QR, and your sessions are ready as soon as the gym confirms your payment.') }}</p>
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
@endsection
