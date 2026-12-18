@extends('layout')
@section('title', 'My account')
@section('content')
<h1>My account</h1>
<p class="muted">{{ $user->name }} &middot; {{ $user->email }}</p>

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
  <tr><th>Order</th><th>Plan</th><th>Amount</th><th>Status</th></tr>
  @forelse($orders as $o)
    <tr>
      <td><a href="{{ route('orders.show', $o->order_no) }}">{{ $o->order_no }}</a></td>
      <td>{{ $o->plan_name }}</td>
      <td>RM {{ number_format($o->amount_sen / 100, 2) }}</td>
      <td><span class="badge {{ $o->status }}">{{ ucfirst(str_replace('_', ' ', $o->status)) }}</span></td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted">No orders yet.</td></tr>
  @endforelse
</table></div>
@endsection
