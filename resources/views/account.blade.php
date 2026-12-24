@extends('layout')
@section('title', __('My account'))
@section('content')
@include('partials.qr')
<h1>{{ __('My account') }}</h1>
<p class="muted">{{ $user->name }} &middot; {{ $user->email }}</p>
<p><a class="btn sm light" href="{{ route('profile.show') }}">{{ __('Edit profile') }}</a></p>

@if(!$user->isVerified())
  <div class="alert info">{{ __('Your email is not verified yet.') }} <a href="{{ route('verify.show') }}">{{ __('Enter your code') }}</a>{{ __('.') }}</div>
@endif

@php
  use Illuminate\Support\Carbon;
  $bookingText = ['cancelled' => __('Cancelled by you, sessions returned'), 'slot_cancelled' => __('Cancelled by the gym, sessions returned')];
@endphp
<div class="orders-head">
  <h2>{{ __('My classes') }}</h2>
  <a class="btn sm" href="{{ route('classes') }}">{{ __('Book a class') }}</a>
</div>
@forelse($upcoming as $b)
  @php
    $start = Carbon::parse($b->starts_at);
    $canCancel = \App\Support\ClassBooking::canCancel($b, $b);
  @endphp
  <div class="card booking-row">
    <div class="booking-date"><b>{{ $start->format('d') }}</b><span>{{ $start->translatedFormat('M') }}</span></div>
    <div class="booking-info">
      <strong>{{ $b->class_name }}</strong>@if($b->coach) <span class="muted">&middot; {{ $b->coach }}</span>@endif<br>
      <span>{{ $start->translatedFormat('l') }}, {{ $start->format('g:i A') }} - {{ Carbon::parse($b->ends_at)->format('g:i A') }}</span><br>
      <span class="muted">{{ trans_choice(':count person|:count people', $b->seats) }}@if($b->friend_names) ({{ $b->friend_names }})@endif
        &middot; {{ trans_choice(':count session used|:count sessions used', $b->seats) }}</span>
    </div>
    <div>
      @if($start->isPast())
        <span class="badge paid">{{ __('Now') }}</span>
      @elseif($canCancel)
        <form method="post" action="{{ route('bookings.cancel', $b->id) }}" onsubmit="return confirm('{{ __('Cancel this booking? Your sessions will be returned.') }}');">@csrf
          <button class="btn sm light" type="submit">{{ __('Cancel booking') }}</button>
        </form>
        <span class="muted booking-hint">{{ __('Free to cancel until :time', ['time' => $start->copy()->subHours(\App\Support\ClassBooking::CANCEL_HOURS)->format('d M, g:i A')]) }}</span>
      @else
        <span class="badge pending">{{ __('Booked') }}</span>
        <span class="muted booking-hint">{{ __('Can no longer be cancelled') }}</span>
      @endif
    </div>
  </div>
@empty
  <p class="muted">{{ __('No upcoming classes.') }} <a href="{{ route('classes') }}">{{ __('See the class calendar') }}</a>{{ __('.') }}</p>
@endforelse
@if($pastBookings->count())
  <details class="past-bookings">
    <summary class="muted">{{ __('Past and cancelled classes') }}</summary>
    @foreach($pastBookings as $b)
      @php $start = Carbon::parse($b->starts_at); @endphp
      <p class="muted" style="margin:6px 0">
        {{ $start->format('d M Y, g:i A') }} &middot; {{ $b->class_name }} &middot; {{ trans_choice(':count person|:count people', $b->seats) }}
        &middot; {{ $bookingText[$b->status] ?? __('Done') }}
      </p>
    @endforeach
  </details>
@endif

<div class="orders-head">
  <h2>{{ __('My orders') }}</h2>
  <div>
    <a class="btn sm light" href="{{ route('account.payments') }}">{{ __('Payment history') }}</a>
    <a class="btn sm light" href="{{ route('account.history') }}">{{ __('Session history') }}</a>
  </div>
</div>
@push('styles')
<style>
  .orders-head { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
  .booking-row { display:grid; grid-template-columns:auto 1fr auto; gap:18px; align-items:center; margin-bottom:12px; padding:16px 20px; }
  .booking-row > div:last-child { display:flex; flex-direction:column; align-items:flex-end; gap:6px; text-align:right; }
  .booking-date { width:64px; text-align:center; padding:8px 0; border-radius:12px; background:linear-gradient(150deg,var(--orange-hi),var(--orange)); color:#0a0a0a; }
  .booking-date b { display:block; font:800 30px/1 var(--display); }
  .booking-date span { font-size:13px; font-weight:700; text-transform:uppercase; }
  .booking-hint { font-size:13px; }
  .past-bookings { margin:6px 0 10px; }
  .past-bookings summary { cursor:pointer; }
  @media (max-width:640px) {
    .booking-row { grid-template-columns:auto 1fr; }
    .booking-row > div:last-child { grid-column:1 / -1; align-items:flex-start; text-align:left; }
  }
</style>
@endpush
<div class="scroll"><table>
  <tr><th>{{ __('Order') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th><th></th></tr>
  @forelse($orders->where('status', '!=', 'cancelled') as $o)
    @php
      $hasPlan = (bool) $o->qr_token;
      $left = $hasPlan ? $o->sessions_total - $o->sessions_used : 0;
      $usable = $hasPlan && $left > 0 && (!$o->plan_expires_at || \Illuminate\Support\Carbon::parse($o->plan_expires_at)->isFuture());
    @endphp
    <tr class="row-link" onclick="if(!event.target.closest('a,button,form')) location.href='{{ route('orders.show', $o->order_no) }}'">
      <td><a class="order-link" href="{{ route('orders.show', $o->order_no) }}" title="{{ __('View order details') }}">{{ $o->order_no }}</a></td>
      <td>
        {{ $o->plan_name }}
        @if($hasPlan)<br><span class="muted">{{ __(':left of :total sessions left', ['left' => $left, 'total' => $o->sessions_total]) }}</span>@endif
      </td>
      <td>RM {{ number_format($o->amount_sen / 100, 2) }}</td>
      <td><span class="badge {{ $o->status }}">{{ __($o->status === 'rejected' ? 'Receipt rejected' : ucfirst(str_replace('_', ' ', $o->status))) }}</span></td>
      <td>
        {{-- mini preview only; the full-size code to scan is on the details page --}}
        @if($usable)<div class="qr-box mini" data-qr="{{ url('/admin/scan/' . $o->qr_token) }}"></div>@endif
      </td>
      <td>
        <div class="actions">
          @php $open = in_array($o->status, ['pending', 'rejected'], true); $canCancel = $open || $o->status === 'awaiting_verification'; @endphp
          <a class="btn sm {{ $open ? '' : 'light' }}" href="{{ route('orders.show', $o->order_no) }}">{{ __('View details') }}</a>
          @if($canCancel)
            <form method="post" action="{{ route('orders.cancel', $o->order_no) }}" onsubmit="return confirm('{{ __('Cancel this order?') }}');">@csrf
              <button class="btn sm light" type="submit">{{ __('Cancel order') }}</button>
            </form>
          @endif
        </div>
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">{{ __('No orders yet.') }} <a href="{{ route('plans') }}">{{ __('Choose a plan') }}</a>{{ __('.') }}</td></tr>
  @endforelse
</table></div>
@endsection
