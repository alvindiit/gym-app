@extends('layout')
@section('title', 'Log in')
@section('content')
<h1>Log in</h1>
<div class="card" style="max-width:420px;margin-top:16px">
  <form method="post" action="{{ route('login.submit') }}">@csrf
    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <p><button class="btn" type="submit">Log in</button> &nbsp; <a href="{{ route('password.request') }}">Forgot password?</a></p>
  </form>
  <p class="muted">New here? <a href="{{ route('plans') }}">Choose a plan</a> to create your account.</p>
</div>
@endsection
