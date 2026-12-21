@extends('admin.layout')
@section('title', __('Admin') . ' - ' . $m->qr_token)
@section('admin')
@php $left = $m->sessions_total - $m->sessions_used; @endphp
@if($from === 'user')
  <p><a href="{{ route('admin.users.show', $m->user_id) }}">&larr; {{ __('Back to :name', ['name' => $m->user_name]) }}</a></p>
@else
  <p><a href="{{ route('admin.scan.index') }}">&larr; {{ __('Scan another') }}</a></p>
@endif
<div class="scan-result">
<h1>{{ $m->user_name }}</h1>
<p class="muted">{{ $m->phone }} &middot; <a href="{{ route('admin.users.show', $m->user_id) }}">{{ __('Customer page') }}</a></p>

<div class="card scan-card">
  <dl>
    <dt>{{ __('Code') }}</dt><dd><strong class="scan-token">{{ $m->qr_token }}</strong></dd>
    <dt>{{ __('Plan') }}</dt><dd>{{ $m->plan_name }}</dd>
    <dt>{{ __('Order') }}</dt><dd><a href="{{ route('admin.orders.show', $m->order_id) }}">{{ $m->order_no }}</a></dd>
    <dt>{{ __('Expires') }}</dt><dd>{{ $m->expires_at ? \Illuminate\Support\Carbon::parse($m->expires_at)->format('d M Y') : __('no expiry') }}</dd>
  </dl>

  <div class="scan-left {{ $problem ? 'bad' : '' }}">
    <span class="scan-left-num">{{ $left }}</span>
    <span>{{ __('of :total sessions left', ['total' => $m->sessions_total]) }}</span>
  </div>

  @if($problem)
    <div class="alert err">{{ $problem }}</div>
  @else
    <form method="post" action="{{ route('admin.scan.use', $m->qr_token) }}" onsubmit="this.querySelector('button').disabled = true;">@csrf
      @if($from)<input type="hidden" name="from" value="{{ $from }}">@endif
      <button class="btn accent scan-use" type="submit">{{ __('Use 1 session') }}</button>
    </form>
  @endif
</div>

<h2>{{ __('Recently used') }}</h2>
@forelse($recent as $a)
  <p class="muted" style="margin:4px 0">
    {{ \Illuminate\Support\Carbon::parse($a->created_at)->format('d M Y, H:i') }}
    &middot; {{ __('by :name', ['name' => $a->admin_name ?? '-']) }}
  </p>
@empty
  <p class="muted">{{ __('No sessions used yet.') }}</p>
@endforelse
</div>
@endsection

@push('styles')
<style>
  /* everything except the back link sits in the middle of the page */
  .scan-result { text-align:center; }
  .scan-card { max-width:520px; margin:12px auto 0; }
  /* the label/value list stays left-aligned, but the list itself is centred */
  .scan-card dl { width:max-content; max-width:100%; margin:0 auto; text-align:left; }
  .scan-token { font-family:ui-monospace, Consolas, monospace; letter-spacing:.2em; }
  .scan-left { display:flex; justify-content:center; align-items:baseline; gap:10px; margin:18px 0; }
  .scan-left-num { font-size:3rem; font-weight:700; line-height:1; color:#4ade80; }
  .scan-left.bad .scan-left-num { color:#f87171; }
  .scan-use { width:100%; font-size:1.15rem; padding:16px; }
</style>
@endpush
