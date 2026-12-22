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
