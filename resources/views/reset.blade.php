@extends('layout')
@section('title', __('Choose a new password'))
@section('content')
<h1>{{ __('Choose a new password') }}</h1>
<div class="card" style="max-width:420px;margin-top:16px">
  @if(!$valid)
    <div class="alert err">{{ __('This link has expired or was already used.') }}</div>
    <p><a class="btn" href="{{ route('password.request') }}">{{ __('Request a new link') }}</a></p>
  @else
    <form method="post" action="{{ route('password.update', $token) }}">@csrf
      <label for="password">{{ __('New password (at least 6 characters)') }}</label>
      <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password">
      <label for="password_confirmation">{{ __('Repeat new password') }}</label>
      <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password">
      <p><button class="btn" type="submit">{{ __('Change password') }}</button></p>
    </form>
  @endif
</div>
@endsection
