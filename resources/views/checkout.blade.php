@extends('layout')
@section('title', 'Checkout')
@section('content')
<h1>Checkout</h1>
<div class="card" style="margin:16px 0">
  <strong>{{ $plan->name }}</strong> &mdash; RM {{ number_format($plan->price_sen / 100, 2) }}<br>
  <span class="muted">{{ $plan->sessions }} {{ $plan->sessions == 1 ? 'session' : 'sessions' }}
    @if($plan->valid_days), valid {{ $plan->valid_days }} days @endif</span>
  &nbsp;<a href="{{ route('plans') }}">Change plan</a>
</div>

@guest
  <div class="card">
    <h2 style="margin-top:0">Create your account</h2>
    <p class="muted">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    <form method="post" action="{{ route('checkout.register') }}">@csrf
      <label for="name">Full name</label>
      <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name">
      <label for="phone">Phone number</label>
      <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
      <label for="email_confirmation">Type your email again</label>
      <input id="email_confirmation" name="email_confirmation" type="email" value="{{ old('email_confirmation') }}" required>
      <label for="password">Password (at least 6 characters)</label>
      <input id="password" name="password" type="password" required autocomplete="new-password">
      <label for="password_confirmation">Type your password again</label>
      <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
      <p class="muted">We will email you a 6-digit code to verify your email address.</p>
      <button class="btn accent" type="submit">Create account and continue</button>
    </form>
  </div>
@else
  @if(!auth()->user()->isVerified())
    <div class="alert info">Your email is not verified yet. You can still place your order. <a href="{{ route('verify.show') }}">Enter your code</a> to unlock your account page.</div>
  @endif
  <form method="post" action="{{ route('checkout.order') }}">@csrf
    <p>Payment: bank transfer or DuitNow QR. You will see the details on the next page and upload your receipt.</p>
    <button class="btn accent" type="submit">Place order and pay</button>
  </form>
@endguest
@endsection
