@extends('layout')
@section('title', 'Plans - ' . config('gym.name'))
@section('content')
<h1>Choose a plan</h1>
<p class="muted">Pick a plan, create your account, then pay by bank transfer or DuitNow QR.</p>
<div class="grid">
  @forelse($plans as $plan)
    <div class="card plan">
      <strong>{{ $plan->name }}</strong>
      <div class="price">RM {{ number_format($plan->price_sen / 100, 2) }}</div>
      @if($plan->description)<div class="muted">{{ $plan->description }}</div>@endif
      <div>{{ $plan->sessions }} {{ $plan->sessions == 1 ? 'session' : 'sessions' }}
        @if($plan->valid_days) &middot; valid {{ $plan->valid_days }} days @else &middot; no expiry @endif</div>
      @if($plan->max_share > 0)<div class="muted">Can be shared with {{ $plan->max_share }} {{ $plan->max_share == 1 ? 'friend' : 'friends' }}</div>@endif
      <form method="post" action="{{ route('plans.select', $plan->id) }}">@csrf
        <button class="btn" type="submit">Select this plan</button></form>
    </div>
  @empty
    <p>No plans are available yet.</p>
  @endforelse
</div>
@endsection
