@extends('layout')
@section('title', __('Order :no', ['no' => $order->order_no]))
@section('content')
@php
  $expired = $order->status === 'expired' || (in_array($order->status, ['pending', 'rejected'], true) && $order->expires_at && \Illuminate\Support\Carbon::parse($order->expires_at)->isPast());
@endphp
<h1>{{ __('Order :no', ['no' => $order->order_no]) }}</h1>
<p><span class="badge {{ $order->status }}">{{ __($order->status === 'rejected' ? 'Receipt rejected' : ucfirst(str_replace('_', ' ', $order->status))) }}</span></p>

<div class="card" style="margin:12px 0">
  <dl>
    <dt>{{ __('Plan') }}</dt><dd>{{ $order->plan_name }}</dd>
    <dt>{{ __('Amount') }}</dt><dd><strong>RM {{ number_format($order->amount_sen / 100, 2) }}</strong></dd>
  </dl>
</div>

@if($order->status === 'paid')
  <div class="alert ok">{{ __('Payment confirmed. Your plan is active.') }}</div>

  @if($membership)
    @include('partials.qr')
    @php
      $left = $membership->sessions_total - $membership->sessions_used;
      $planExpired = $membership->expires_at && \Illuminate\Support\Carbon::parse($membership->expires_at)->isPast();
    @endphp
    <div class="card plan-card" style="margin:12px 0">
      <div>
        <h2 style="margin-top:0">{{ __('My plan') }}</h2>
        <dl>
          <dt>{{ __('Sessions left') }}</dt><dd><strong>{{ __(':left of :total sessions left', ['left' => $left, 'total' => $membership->sessions_total]) }}</strong></dd>
          <dt>{{ __('Starts') }}</dt><dd>{{ \Illuminate\Support\Carbon::parse($membership->starts_at)->format('d M Y') }}</dd>
          <dt>{{ __('Expires') }}</dt><dd>{{ $membership->expires_at ? \Illuminate\Support\Carbon::parse($membership->expires_at)->format('d M Y') : __('no expiry') }}</dd>
        </dl>
      </div>
      <div class="plan-qr">
        @if($left <= 0)
          <p class="muted">{{ __('All sessions used.') }}</p>
        @elseif($planExpired)
          <p class="muted">{{ __('This plan has expired.') }}</p>
        @elseif($membership->qr_token)
          {{-- the QR holds the admin scan link; staff can also type the 6 characters --}}
          <div class="qr-box" data-qr="{{ url('/admin/scan/' . $membership->qr_token) }}"></div>
          <div class="qr-code">{{ $membership->qr_token }}</div>
          <div class="muted">{{ __('Show this at the counter') }}</div>
        @endif
      </div>
    </div>
    @push('styles')
    <style>
      .plan-card { display:flex; justify-content:space-between; align-items:center; gap:24px; flex-wrap:wrap; }
      .plan-qr { text-align:center; flex:0 0 auto; margin:0 auto; }
    </style>
    @endpush
  @endif

@elseif($order->status === 'awaiting_verification')
  <div class="alert info">{{ __('We received your receipt. The gym is checking your payment and will confirm your plan.') }}</div>
  <form method="post" action="{{ route('orders.cancel', $order->order_no) }}" style="margin-top:16px"
        onsubmit="return confirm('{{ __('Cancel this order? The gym will not confirm it after you cancel.') }}');">@csrf
    <button class="btn light" type="submit">{{ __('Cancel this order') }}</button>
  </form>

@elseif($order->status === 'cancelled')
  <div class="alert err">{{ __('This order was cancelled. You can') }} <a href="{{ route('plans') }}">{{ __('choose a plan again') }}</a>{{ __('.') }}</div>

@elseif($expired || $order->status === 'expired')
  <div class="alert err">{{ __('This order has expired. Please') }} <a href="{{ route('plans') }}">{{ __('choose the plan again') }}</a>{{ __('.') }}</div>

@else
  @if($rejected)
    <div class="alert err">{{ __('Your last receipt was not accepted: :reason. Please upload a new one.', ['reason' => $rejected->reject_reason]) }}</div>
  @endif
  @php
    $online = (bool) config('services.billplz.api_key');
    // Pay online is preselected. Bank transfer only when it is the only way, the customer just picked it
    // at checkout, or is in the middle of it (receipt rejected / upload error). They can switch any time.
    $choice = (!$online || session('pay_choice') === 'manual' || $rejected || $errors->has('receipt')) ? 'manual' : 'billplz';
    $deadline = $order->expires_at ? \Illuminate\Support\Carbon::parse($order->expires_at)->format('d M Y, H:i') : null;
  @endphp

  <div class="pay-switch">
  @if($online)
    <h2>{{ __('How do you want to pay?') }}</h2>
    @include('partials.pay-options', ['name' => 'order_pay', 'selected' => $choice])
  @endif
  @if($deadline)<p class="muted">{{ __('Please pay before :time.', ['time' => $deadline]) }}</p>@endif

  @if($online)
    <div class="pay-panel panel-billplz card pay-online">
      <div class="pay-amount"><small>RM</small>{{ number_format($order->amount_sen / 100, 2) }}</div>
      <form method="post" action="{{ route('orders.pay', $order->order_no) }}">@csrf
        {{-- an unpaid Billplz bill already exists: the same bill is reopened --}}
        <button class="btn pay-btn" type="submit">{{ $openBill ? __('Continue payment') : __('Pay now') }}</button>
      </form>
      <p class="muted pay-note">{{ __('Your plan is activated as soon as the payment goes through. Secure payment by Billplz.') }}</p>
    </div>
  @endif

  <div class="pay-panel panel-manual">
  <div class="two">
    <div class="card">
      <h2 style="margin-top:0">{{ __('1. Make the transfer') }}</h2>
      <dl>
        @if(config('gym.bank_name'))<dt>{{ __('Bank') }}</dt><dd>{{ config('gym.bank_name') }}</dd>@endif
        @if(config('gym.bank_account_name'))<dt>{{ __('Account name') }}</dt><dd>{{ config('gym.bank_account_name') }}</dd>@endif
        @if(config('gym.bank_account_no'))<dt>{{ __('Account no.') }}</dt><dd>{{ config('gym.bank_account_no') }}</dd>@endif
        <dt>{{ __('Amount') }}</dt><dd>RM {{ number_format($order->amount_sen / 100, 2) }}</dd>
        <dt>{{ __('Reference') }}</dt><dd><strong>{{ $order->order_no }}</strong></dd>
      </dl>
      <p class="muted">{{ __('Please write the reference in the transfer remark.') }}</p>
      @if(file_exists(public_path('duitnow-qr.png')))
        <p><img src="{{ asset('duitnow-qr.png') }}" alt="{{ __('DuitNow QR code') }}" style="max-width:220px"></p>
      @endif
    </div>
    <div class="card">
      <h2 style="margin-top:0">{{ __('2. Upload your receipt') }}</h2>
      <form method="post" action="{{ route('orders.receipt', $order->order_no) }}" enctype="multipart/form-data">@csrf
        <label for="receipt">{{ __('Receipt (JPG, PNG or PDF, up to 5 MB)') }}</label>
        <input id="receipt" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
        <p><button class="btn accent" type="submit">{{ __('Send receipt') }}</button></p>
      </form>
      @if(config('gym.contact_phone'))<p class="muted">{{ __('Need help?') }} {{ config('gym.contact_phone') }}</p>@endif
    </div>
  </div>
  </div>
  </div>

  <form method="post" action="{{ route('orders.cancel', $order->order_no) }}" style="margin-top:24px"
        onsubmit="return confirm('{{ __('Cancel this order?') }}');">@csrf
    <button class="btn light sm" type="submit">{{ __('Cancel this order') }}</button>
  </form>
  @push('styles')
  <style>
    /* only the chosen method's panel shows (browsers without :has() simply show both) */
    .pay-switch:has(input[value="billplz"]:checked) .panel-manual,
    .pay-switch:has(input[value="manual"]:checked) .panel-billplz { display:none; }

    .pay-online { position:relative; overflow:hidden; border-color:rgba(255,90,31,.55); padding:28px; margin-bottom:18px;
      background: radial-gradient(520px 260px at 100% 120%, rgba(255,90,31,.28), transparent 65%), var(--surface); }
    .pay-amount { font:800 48px/1 var(--display); margin:0 0 16px; }
    .pay-amount small { font-size:20px; font-weight:700; color:var(--orange-hi); margin-right:6px; }
    .pay-btn { width:100%; max-width:360px; padding:16px 24px; font-size:18px; }
    .pay-note { margin:10px 0 0; font-size:14px; }
  </style>
  @endpush
@endif

@if($receipts->isNotEmpty())
  <h2>{{ __('Your uploaded receipt') }}</h2>
  @foreach($receipts as $p)
    <div class="card receipt" style="margin-bottom:12px">
      <span class="badge {{ $p->status === 'confirmed' ? 'paid' : ($p->status === 'rejected' ? 'cancelled' : 'awaiting_verification') }}">
        {{ __(['submitted' => 'Waiting for the gym to check', 'confirmed' => 'Accepted', 'rejected' => 'Not accepted'][$p->status] ?? ucfirst($p->status)) }}
      </span>
      <span class="muted">{{ __('uploaded :time', ['time' => \Illuminate\Support\Carbon::parse($p->created_at)->format('d M Y, H:i')]) }}</span>
      @if($p->status === 'rejected' && $p->reject_reason)<div>{{ __('Reason:') }} {{ $p->reject_reason }}</div>@endif
      @if(str_ends_with(strtolower($p->receipt_path), '.pdf'))
        <p><a class="btn light" target="_blank" rel="noopener" href="{{ route('orders.receipt.view', [$order->order_no, $p->id]) }}">{{ __('Open PDF receipt') }}</a></p>
      @else
        <p><a target="_blank" rel="noopener" href="{{ route('orders.receipt.view', [$order->order_no, $p->id]) }}"><img src="{{ route('orders.receipt.view', [$order->order_no, $p->id]) }}" alt="{{ __('Your receipt') }}" style="max-width:320px"></a></p>
      @endif
    </div>
  @endforeach
@endif
@endsection
