@extends('layout')
@section('title', __('Log in'))
@section('content')
<h1>{{ __('Log in') }}</h1>
<div class="card" style="max-width:420px;margin-top:16px">
  <form method="post" action="{{ route('login.submit') }}">@csrf
    <label for="email">{{ __('Email') }}</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
    <label for="password">{{ __('Password') }}</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <p><button class="btn" type="submit">{{ __('Log in') }}</button> &nbsp; <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a></p>
  </form>
  <p class="muted">{{ __('New here?') }} <a href="{{ route('plans') }}">{{ __('Choose a plan') }}</a> {{ __('to create your account.') }}</p>
</div>
@endsection
