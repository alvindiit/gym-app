@extends('layout')
@section('title', 'Verify email')
@section('content')
<h1>Verify your email</h1>
<div class="card" style="max-width:460px;margin-top:16px">
  <p>We sent a 6-digit code to <strong>{{ auth()->user()->email }}</strong>. Check your spam or junk folder too.</p>
  <form method="post" action="{{ route('verify.submit') }}">@csrf
    <label for="code">Code</label>
    <input class="code" id="code" name="code" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
    <p><button class="btn accent" type="submit">Verify email</button></p>
  </form>
  <form method="post" action="{{ route('verify.resend') }}">@csrf
    <button class="btn light" type="submit">Send a new code</button>
  </form>
  @if(config('gym.contact_phone'))
    <p class="muted">No email? Contact the gym: {{ config('gym.contact_phone') }}. They can verify you by hand.</p>
  @endif
</div>
@endsection
