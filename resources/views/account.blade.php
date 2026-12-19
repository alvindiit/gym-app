@extends('layout')
@section('title', 'My account')
@section('content')
<h1>My account</h1>
<p class="muted">{{ $user->name }} &middot; {{ $user->email }}</p>
<p><a class="btn sm light" href="{{ route('profile.show') }}">Edit profile</a></p>

@if(!$user->isVerified())
  <div class="alert info">Verify your email to see your plans. <a href="{{ route('verify.show') }}">Enter your code</a>.</div>
@else
  <h2>My plans</h2>
  @forelse($memberships as $m)
    @php $left = $m->sessions_total - $m->sessions_used; @endphp
    <div class="card" style="margin-bottom:12px">
      <strong>{{ $m->plan_name }}</strong><br>
      <span>{{ $left }} of {{ $m->sessions_total }} sessions left</span><br>
      <span class="muted">Starts {{ \Illuminate\Support\Carbon::parse($m->starts_at)->format('d M Y') }}
        @if($m->expires_at) &middot; expires {{ \Illuminate\Support\Carbon::parse($m->expires_at)->format('d M Y') }} @else &middot; no expiry @endif</span>
    </div>
  @empty
    <p class="muted">No active plan yet. <a href="{{ route('plans') }}">Choose a plan</a>.</p>
  @endforelse
@endif

<h2>My orders</h2>
<div class="scroll"><table>
  <tr><th>Order</th><th>Plan</th><th>Amount</th><th>Status</th><th></th></tr>
  @forelse($orders->where('status', '!=', 'cancelled') as $o)
    <tr class="row-link" onclick="if(!event.target.closest('a,button,form')) location.href='{{ route('orders.show', $o->order_no) }}'">
      <td><a class="order-link" href="{{ route('orders.show', $o->order_no) }}" title="View order details">{{ $o->order_no }}</a></td>
      <td>{{ $o->plan_name }}</td>
      <td>RM {{ number_format($o->amount_sen / 100, 2) }}</td>
      <td><span class="badge {{ $o->status }}">{{ $o->status === 'rejected' ? 'Receipt rejected' : ucfirst(str_replace('_', ' ', $o->status)) }}</span></td>
      <td>
        <div class="actions">
          @php $open = in_array($o->status, ['pending', 'rejected'], true); $canCancel = $open || $o->status === 'awaiting_verification'; @endphp
          <a class="btn sm {{ $open ? '' : 'light' }}" href="{{ route('orders.show', $o->order_no) }}">View details</a>
          @if($canCancel)
            <form method="post" action="{{ route('orders.cancel', $o->order_no) }}" onsubmit="return confirm('Cancel this order?');">@csrf
              <button class="btn sm light" type="submit">Cancel order</button>
            </form>
          @endif
        </div>
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">No orders yet.</td></tr>
  @endforelse
</table></div>
@endsection
