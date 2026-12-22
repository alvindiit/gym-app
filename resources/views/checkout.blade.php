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
      @include('partials.pay-options', ['name' => 'pay_method', 'selected' => 'billplz'])
      <button class="btn accent pay-submit" type="submit">{{ __('Place order and pay') }}</button>
      @push('styles')<style>.pay-submit { min-width:260px; }</style>@endpush
    @else
      <p>{{ __('Payment: bank transfer or DuitNow QR. You will see the details on the next page and upload your receipt.') }}</p>
      <button class="btn accent" type="submit">{{ __('Place order and pay') }}</button>
    @endif
  </form>
@endguest
@endsection
