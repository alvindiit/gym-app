@extends('layout')
@section('title', __('Verify email'))
@section('content')
<h1>{{ __('Verify your email') }}</h1>
<div class="card" style="max-width:460px;margin-top:16px">
  <p>{{ __('We sent a 6-digit code to') }} <strong>{{ auth()->user()->email }}</strong>{{ __('. Check your spam or junk folder too.') }}</p>
  <form method="post" action="{{ route('verify.submit') }}">@csrf
    <label for="code">{{ __('Code') }}</label>
    <input class="code" id="code" name="code" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
    <p><button class="btn accent" type="submit">{{ __('Verify email') }}</button></p>
  </form>
  <form method="post" action="{{ route('verify.resend') }}">@csrf
    <button class="btn light" type="submit">{{ __('Send a new code') }}</button>
  </form>
  @if(config('gym.contact_phone'))
    <p class="muted">{{ __('No email? Contact the gym: :phone. They can verify you by hand.', ['phone' => config('gym.contact_phone')]) }}</p>
  @endif
</div>
@endsection
