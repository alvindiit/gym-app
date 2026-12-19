@extends('layout')
@section('title', __('My account'))
@section('content')
<h1>{{ __('My account') }}</h1>
<p class="muted">{{ $user->name }} &middot; {{ $user->email }}</p>
<p><a class="btn sm light" href="{{ route('profile.show') }}">{{ __('Edit profile') }}</a></p>

@if(!$user->isVerified())
  <div class="alert info">{{ __('Verify your email to see your plans.') }} <a href="{{ route('verify.show') }}">{{ __('Enter your code') }}</a>{{ __('.') }}</div>
@else
  <h2>{{ __('My plans') }}</h2>
  @forelse($memberships as $m)
    @php $left = $m->sessions_total - $m->sessions_used; @endphp
    <div class="card" style="margin-bottom:12px">
      <strong>{{ $m->plan_name }}</strong><br>
      <span>{{ __(':left of :total sessions left', ['left' => $left, 'total' => $m->sessions_total]) }}</span><br>
      <span class="muted">{{ __('Starts :date', ['date' => \Illuminate\Support\Carbon::parse($m->starts_at)->format('d M Y')]) }}
        @if($m->expires_at) &middot; {{ __('expires :date', ['date' => \Illuminate\Support\Carbon::parse($m->expires_at)->format('d M Y')]) }} @else &middot; {{ __('no expiry') }} @endif</span>
    </div>
  @empty
    <p class="muted">{{ __('No active plan yet.') }} <a href="{{ route('plans') }}">{{ __('Choose a plan') }}</a>{{ __('.') }}</p>
  @endforelse
@endif

<h2>{{ __('My orders') }}</h2>
<div class="scroll"><table>
  <tr><th>{{ __('Order') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr>
  @forelse($orders->where('status', '!=', 'cancelled') as $o)
    <tr class="row-link" onclick="if(!event.target.closest('a,button,form')) location.href='{{ route('orders.show', $o->order_no) }}'">
      <td><a class="order-link" href="{{ route('orders.show', $o->order_no) }}" title="{{ __('View order details') }}">{{ $o->order_no }}</a></td>
      <td>{{ $o->plan_name }}</td>
      <td>RM {{ number_format($o->amount_sen / 100, 2) }}</td>
      <td><span class="badge {{ $o->status }}">{{ __($o->status === 'rejected' ? 'Receipt rejected' : ucfirst(str_replace('_', ' ', $o->status))) }}</span></td>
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
    <tr><td colspan="5" class="muted">{{ __('No orders yet.') }}</td></tr>
  @endforelse
</table></div>
@endsection
