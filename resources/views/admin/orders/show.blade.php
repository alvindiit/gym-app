@extends('layout')
@section('title', 'Admin - ' . $order->order_no)
@section('content')
<p><a href="{{ route('admin.orders.index') }}">&larr; All orders</a></p>
<h1>Order {{ $order->order_no }}</h1>
<p><span class="badge {{ $order->status }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span></p>

<div class="two" style="margin-top:12px">
  <div class="card">
    <h2 style="margin-top:0">Customer</h2>
    <dl>
      <dt>Name</dt><dd>{{ $order->user_name }}</dd>
      <dt>Phone</dt><dd>{{ $order->phone }}</dd>
      <dt>Email</dt><dd>{{ $order->email }}</dd>
      <dt>Email verified</dt><dd>{{ $order->email_verified_at ? 'Yes' : 'No' }}</dd>
    </dl>
    @unless($order->email_verified_at)
      <form method="post" action="{{ route('admin.users.verify', $order->uid) }}" style="margin-top:12px"
            onsubmit="return confirm('Mark this customer as verified?');">@csrf
        <button class="btn light" type="submit">Mark email as verified</button>
      </form>
    @endunless
  </div>
  <div class="card">
    <h2 style="margin-top:0">Order</h2>
    <dl>
      <dt>Plan</dt><dd>{{ $order->plan_name }}</dd>
      <dt>Sessions</dt><dd>{{ $order->sessions }}</dd>
      <dt>Validity</dt><dd>{{ $order->valid_days ? $order->valid_days . ' days' : 'No expiry' }}</dd>
      <dt>Amount</dt><dd><strong>RM {{ number_format($order->amount_sen / 100, 2) }}</strong></dd>
      <dt>Reference</dt><dd>{{ $order->order_no }}</dd>
    </dl>
  </div>
</div>

<h2>Receipts</h2>
@forelse($payments as $p)
  <div class="card receipt" style="margin-bottom:12px">
    <span class="badge {{ $p->status }}">{{ ucfirst($p->status) }}</span>
    <span class="muted">uploaded {{ \Illuminate\Support\Carbon::parse($p->created_at)->format('d M Y, H:i') }}</span>
    @if($p->reject_reason)<div>Reason: {{ $p->reject_reason }}</div>@endif
    @if($p->receipt_path)
      @if(str_ends_with(strtolower($p->receipt_path), '.pdf'))
        <p><a class="btn light" target="_blank" rel="noopener" href="{{ route('admin.payments.receipt', $p->id) }}">Open PDF receipt</a></p>
      @else
        <p><a target="_blank" rel="noopener" href="{{ route('admin.payments.receipt', $p->id) }}"><img src="{{ route('admin.payments.receipt', $p->id) }}" alt="Receipt image"></a></p>
      @endif
    @endif
  </div>
@empty
  <p class="muted">No receipt uploaded.</p>
@endforelse

@if($order->status === 'awaiting_verification')
  <div class="alert info"><strong>Before you confirm:</strong> check your bank or wallet and make sure the money of RM {{ number_format($order->amount_sen / 100, 2) }} really arrived. A receipt image can be edited.</div>
  <div class="two">
    <form method="post" action="{{ route('admin.orders.confirm', $order->id) }}"
          onsubmit="return confirm('Money received? Confirm and activate this plan.');">@csrf
      <button class="btn accent" type="submit">Confirm payment</button>
    </form>
    <form method="post" action="{{ route('admin.orders.reject', $order->id) }}">@csrf
      <label for="reason" style="margin-top:0">Reject reason (the customer will see this)</label>
      <input id="reason" name="reason" type="text" maxlength="255" required placeholder="e.g. Amount does not match">
      <p><button class="btn bad" type="submit">Reject receipt</button></p>
    </form>
  </div>
@endif
@endsection
