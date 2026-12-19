@extends('layout')
@section('title', __('Forgot password'))
@section('content')
<h1>{{ __('Forgot password') }}</h1>
<div class="card" style="max-width:420px;margin-top:16px">
  <p class="muted" style="margin-top:0">{{ __('Enter your account email. We will send you a link to choose a new password.') }}</p>
  <form method="post" action="{{ route('password.email') }}">@csrf
    <label for="email">{{ __('Email') }}</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
    <p><button class="btn" type="submit">{{ __('Send reset link') }}</button></p>
  </form>
  <p class="muted"><a href="{{ route('login') }}">{{ __('Back to log in') }}</a></p>
</div>
@endsection
