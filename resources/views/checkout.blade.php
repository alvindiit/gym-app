@extends('layout')
@section('title', __('Checkout'))
@section('content')
<h1>{{ __('Checkout') }}</h1>
<div class="card" style="margin:16px 0">
  <strong>{{ $plan->name }}</strong> &mdash; RM {{ number_format($plan->price_sen / 100, 2) }}<br>
  <span class="muted">{{ trans_choice(':count session|:count sessions', $plan->sessions) }}@if($plan->valid_days){{ __(', valid :days days', ['days' => $plan->valid_days]) }}@endif</span>
  &nbsp;<a href="{{ route('plans') }}">{{ __('Change plan') }}</a>
</div>

@guest
  <div class="card">
    <h2 style="margin-top:0">{{ __('Create your account') }}</h2>
    <p class="muted">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
    <form method="post" action="{{ route('checkout.register') }}">@csrf
      <label for="name">{{ __('Full name') }}</label>
      <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name">
      <label for="phone">{{ __('Phone number') }}</label>
      <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel">
      <label for="email">{{ __('Email') }}</label>
      <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
      <label for="password">{{ __('Password (at least 6 characters)') }}</label>
      <input id="password" name="password" type="password" required autocomplete="new-password">
      <label for="password_confirmation">{{ __('Type your password again') }}</label>
      <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
      <p class="muted">{{ __('We will email you a 6-digit code to verify your email address.') }}</p>
      <button class="btn accent" type="submit">{{ __('Create account and continue') }}</button>
    </form>
  </div>
@else
  @if(!auth()->user()->isVerified())
    <div class="alert info">{{ __('Your email is not verified yet. You can still place your order.') }} <a href="{{ route('verify.show') }}">{{ __('Enter your code') }}</a> {{ __('to unlock your account page.') }}</div>
  @endif
  <form method="post" action="{{ route('checkout.order') }}">@csrf
    <input type="hidden" name="plan_id" value="{{ $plan->id }}">
    @if(config('services.billplz.api_key'))
      <h2>{{ __('How do you want to pay?') }}</h2>
      <div class="pay-choice">
        <label class="pay-opt">
          <input type="radio" name="pay_method" value="billplz" checked>
          <span class="pay-opt-box">
            <span class="pay-opt-title">{{ __('Pay online') }} <span class="pay-tag">{{ __('Recommended') }}</span></span>
            <span class="muted">{{ __('FPX, DuitNow QR, e-wallet or card. Your plan is activated straight away.') }}</span>
          </span>
        </label>
        <label class="pay-opt">
          <input type="radio" name="pay_method" value="manual">
          <span class="pay-opt-box">
            <span class="pay-opt-title">{{ __('Bank transfer') }}</span>
            <span class="muted">{{ __('Transfer yourself and upload the receipt. The gym checks it before your plan starts.') }}</span>
          </span>
        </label>
      </div>
      <button class="btn accent pay-submit" type="submit">{{ __('Place order and pay') }}</button>
      @push('styles')
      <style>
        .pay-choice { display:grid; gap:12px; margin:12px 0 20px; max-width:640px; }
        .pay-opt { display:block; position:relative; cursor:pointer; margin:0; font-weight:400; }
        .pay-opt input { position:absolute; opacity:0; pointer-events:none; }
        .pay-opt-box { display:grid; gap:6px; background:var(--surface); border:1px solid var(--line); border-radius:14px;
          padding:16px 18px 16px 50px; position:relative; transition:border-color .2s, background .2s; }
        .pay-opt-box::before { content:""; position:absolute; left:18px; top:19px; width:18px; height:18px; border-radius:50%;
          border:2px solid #555; box-sizing:border-box; transition:border .15s; }
        .pay-opt:hover .pay-opt-box { border-color:#555; }
        .pay-opt input:checked + .pay-opt-box { border-color:var(--orange);
          background: radial-gradient(420px 180px at 100% 120%, rgba(255,90,31,.18), transparent 65%), var(--surface); }
        .pay-opt input:checked + .pay-opt-box::before { border:6px solid var(--orange); }
        .pay-opt input:focus-visible + .pay-opt-box { outline:2px solid var(--orange-hi); outline-offset:2px; }
        .pay-opt-title { font-weight:700; font-size:17px; display:flex; align-items:center; gap:10px; flex-wrap:wrap; color:var(--text); }
        .pay-tag { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:#0a0a0a;
          background:linear-gradient(135deg,var(--orange-hi),var(--orange)); padding:3px 9px; border-radius:999px; }
        .pay-submit { min-width:260px; }
      </style>
      @endpush
    @else
      <p>{{ __('Payment: bank transfer or DuitNow QR. You will see the details on the next page and upload your receipt.') }}</p>
      <button class="btn accent" type="submit">{{ __('Place order and pay') }}</button>
    @endif
  </form>
@endguest
@endsection
