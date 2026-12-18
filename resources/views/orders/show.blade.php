@extends('layout')
@section('title', 'Order ' . $order->order_no)
@section('content')
@php
  $expired = $order->status === 'expired' || (in_array($order->status, ['pending', 'rejected'], true) && $order->expires_at && \Illuminate\Support\Carbon::parse($order->expires_at)->isPast());
@endphp
<h1>Order {{ $order->order_no }}</h1>
<p><span class="badge {{ $order->status }}">{{ $order->status === 'rejected' ? 'Receipt rejected' : ucfirst(str_replace('_', ' ', $order->status)) }}</span></p>

<div class="card" style="margin:12px 0">
  <dl>
    <dt>Plan</dt><dd>{{ $order->plan_name }}</dd>
    <dt>Amount</dt><dd><strong>RM {{ number_format($order->amount_sen / 100, 2) }}</strong></dd>
  </dl>
</div>

@if($order->status === 'paid')
  <div class="alert ok">Payment confirmed. Your plan is active. <a href="{{ route('account') }}">Go to my account</a>.</div>

@elseif($order->status === 'awaiting_verification')
  <div class="alert info">We received your receipt. The gym is checking your payment and will confirm your plan.</div>
  <form method="post" action="{{ route('orders.cancel', $order->order_no) }}" style="margin-top:16px"
        onsubmit="return confirm('Cancel this order? The gym will not confirm it after you cancel.');">@csrf
    <button class="btn light" type="submit">Cancel this order</button>
  </form>

@elseif($order->status === 'cancelled')
  <div class="alert err">This order was cancelled. You can <a href="{{ route('plans') }}">choose a plan again</a>.</div>

@elseif($expired || $order->status === 'expired')
  <div class="alert err">This order has expired. Please <a href="{{ route('plans') }}">choose the plan again</a>.</div>

@else
  @if($rejected)
    <div class="alert err">Your last receipt was not accepted: {{ $rejected->reject_reason }}. Please upload a new one.</div>
  @endif
  <div class="two">
    <div class="card">
      <h2 style="margin-top:0">1. Make the transfer</h2>
      <dl>
        @if(config('gym.bank_name'))<dt>Bank</dt><dd>{{ config('gym.bank_name') }}</dd>@endif
        @if(config('gym.bank_account_name'))<dt>Account name</dt><dd>{{ config('gym.bank_account_name') }}</dd>@endif
        @if(config('gym.bank_account_no'))<dt>Account no.</dt><dd>{{ config('gym.bank_account_no') }}</dd>@endif
        <dt>Amount</dt><dd>RM {{ number_format($order->amount_sen / 100, 2) }}</dd>
        <dt>Reference</dt><dd><strong>{{ $order->order_no }}</strong></dd>
      </dl>
      <p class="muted">Please write the reference in the transfer remark.</p>
      @if(file_exists(public_path('duitnow-qr.png')))
        <p><img src="{{ asset('duitnow-qr.png') }}" alt="DuitNow QR code" style="max-width:220px"></p>
      @endif
      @if($order->expires_at)<p class="muted">Please pay before {{ \Illuminate\Support\Carbon::parse($order->expires_at)->format('d M Y, H:i') }}.</p>@endif
    </div>
    <div class="card">
      <h2 style="margin-top:0">2. Upload your receipt</h2>
      <form method="post" action="{{ route('orders.receipt', $order->order_no) }}" enctype="multipart/form-data">@csrf
        <label for="receipt">Receipt (JPG, PNG or PDF, up to 5 MB)</label>
        <input id="receipt" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
        <p><button class="btn accent" type="submit">Send receipt</button></p>
      </form>
      @if(config('gym.contact_phone'))<p class="muted">Need help? {{ config('gym.contact_phone') }}</p>@endif
    </div>
  </div>
  <form method="post" action="{{ route('orders.cancel', $order->order_no) }}" style="margin-top:16px"
        onsubmit="return confirm('Cancel this order?');">@csrf
    <button class="btn light" type="submit">Cancel this order</button>
  </form>
@endif

@if($receipts->isNotEmpty())
  <h2>Your uploaded receipt</h2>
  @foreach($receipts as $p)
    <div class="card receipt" style="margin-bottom:12px">
      <span class="badge {{ $p->status === 'confirmed' ? 'paid' : ($p->status === 'rejected' ? 'cancelled' : 'awaiting_verification') }}">
        {{ ['submitted' => 'Waiting for the gym to check', 'confirmed' => 'Accepted', 'rejected' => 'Not accepted'][$p->status] ?? ucfirst($p->status) }}
      </span>
      <span class="muted">uploaded {{ \Illuminate\Support\Carbon::parse($p->created_at)->format('d M Y, H:i') }}</span>
      @if($p->status === 'rejected' && $p->reject_reason)<div>Reason: {{ $p->reject_reason }}</div>@endif
      @if(str_ends_with(strtolower($p->receipt_path), '.pdf'))
        <p><a class="btn light" target="_blank" rel="noopener" href="{{ route('orders.receipt.view', [$order->order_no, $p->id]) }}">Open PDF receipt</a></p>
      @else
        <p><a target="_blank" rel="noopener" href="{{ route('orders.receipt.view', [$order->order_no, $p->id]) }}"><img src="{{ route('orders.receipt.view', [$order->order_no, $p->id]) }}" alt="Your receipt" style="max-width:320px"></a></p>
      @endif
    </div>
  @endforeach
@endif
@endsection
