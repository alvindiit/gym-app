@extends('layout')
@section('title', __('My profile'))
@section('content')
<h1>{{ __('My profile') }}</h1>
<p><a href="{{ route('account') }}">&larr; {{ __('Back to my account') }}</a></p>

<div class="two" style="margin-top:16px">
  <div class="card">
    <h2 style="margin-top:0">{{ __('My details') }}</h2>
    <form method="post" action="{{ route('profile.update') }}">@csrf
      <label for="name">{{ __('Name') }}</label>
      <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name">
      <label for="phone">{{ __('Phone') }}</label>
      <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" required maxlength="30" autocomplete="tel">
      <label for="email">{{ __('Email') }}</label>
      <input id="email" type="email" value="{{ $user->email }}" disabled>
      <p class="muted" style="margin-top:6px">{{ config('gym.contact_phone') ? __('The email cannot be changed here. Please contact the gym on :phone if you need to change it.', ['phone' => config('gym.contact_phone')]) : __('The email cannot be changed here. Please contact the gym if you need to change it.') }}</p>
      <p><button class="btn" type="submit">{{ __('Save details') }}</button></p>
    </form>
  </div>

  <div class="card">
    <h2 style="margin-top:0">{{ __('Change password') }}</h2>
    <form method="post" action="{{ route('profile.password') }}">@csrf
      <label for="current_password">{{ __('Current password') }}</label>
      <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
      <label for="password">{{ __('New password (at least 6 characters)') }}</label>
      <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password">
      <label for="password_confirmation">{{ __('Repeat new password') }}</label>
      <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password">
      <p><button class="btn" type="submit">{{ __('Change password') }}</button></p>
    </form>
  </div>
</div>
@endsection
