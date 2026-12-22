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
    // Bank transfer view: it is the only way, the customer chose it at checkout, or is already using it.
    // Otherwise the online view, with bank transfer folded away underneath.
    $transfer = !$online || $order->pay_method === 'manual' || $rejected || $errors->has('receipt');
    $deadline = $order->expires_at ? \Illuminate\Support\Carbon::parse($order->expires_at)->format('d M Y, H:i') : null;
  @endphp
  @if(!$transfer)
    <div class="card pay-online">
      <div class="pay-head">
        <h2>{{ __('Pay online') }}</h2>
        <span class="pay-tag">{{ __('Recommended') }}</span>
      </div>
      <ul class="pay-methods">
        <li>FPX</li><li>DuitNow QR</li><li>{{ __('E-wallet') }}</li><li>{{ __('Card') }}</li>
      </ul>
      <div class="pay-amount"><small>RM</small>{{ number_format($order->amount_sen / 100, 2) }}</div>
      <form method="post" action="{{ route('orders.pay', $order->order_no) }}">@csrf
        <button class="btn pay-btn" type="submit">{{ __('Pay now') }}</button>
      </form>
      <p class="muted pay-note">{{ __('Your plan is activated as soon as the payment goes through. Secure payment by Billplz.') }}</p>
      @if($deadline)<p class="muted pay-note">{{ __('Please pay before :time.', ['time' => $deadline]) }}</p>@endif
    </div>
  @endif

  <{{ $transfer ? 'div' : 'details' }} class="alt-pay">
    @if(!$transfer)<summary>{{ __('Pay by bank transfer instead') }}</summary>@endif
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
      @if($transfer && $deadline)<p class="muted">{{ __('Please pay before :time.', ['time' => $deadline]) }}</p>@endif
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
  </{{ $transfer ? 'div' : 'details' }}>
  @if($transfer && $online)
    {{-- changed their mind: Billplz page straight away (the order switches to online) --}}
    <form method="post" action="{{ route('orders.pay', $order->order_no) }}" class="switch-pay">@csrf
      <span class="muted">{{ __('Prefer to pay online with FPX, DuitNow QR, e-wallet or card?') }}</span>
      <button class="btn light sm" type="submit">{{ __('Pay online instead') }}</button>
    </form>
  @endif
  <form method="post" action="{{ route('orders.cancel', $order->order_no) }}" style="margin-top:24px"
        onsubmit="return confirm('{{ __('Cancel this order?') }}');">@csrf
    <button class="btn light sm" type="submit">{{ __('Cancel this order') }}</button>
  </form>
  @push('styles')
  <style>
    .pay-online { position:relative; overflow:hidden; border-color:rgba(255,90,31,.55); padding:28px; margin-bottom:18px;
      background: radial-gradient(520px 260px at 100% 120%, rgba(255,90,31,.28), transparent 65%), var(--surface); }
    .pay-head { display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
    .pay-head h2 { margin:0; }
    .pay-tag { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:#0a0a0a;
      background:linear-gradient(135deg,var(--orange-hi),var(--orange)); padding:4px 10px; border-radius:999px; }
    .pay-methods { list-style:none; display:flex; flex-wrap:wrap; gap:8px; margin:14px 0 6px; padding:0; }
    .pay-methods li { font-size:13px; color:#dcdcd8; border:1px solid #3b3b3b; border-radius:999px; padding:5px 12px; }
    .pay-amount { font:800 48px/1 var(--display); margin:18px 0 16px; }
    .pay-amount small { font-size:20px; font-weight:700; color:var(--orange-hi); margin-right:6px; }
    .pay-btn { width:100%; max-width:360px; padding:16px 24px; font-size:18px; }
    .pay-note { margin:10px 0 0; font-size:14px; }

    .alt-pay > summary { cursor:pointer; list-style:none; display:inline-flex; align-items:center; gap:8px;
      color:var(--muted); font-weight:600; padding:8px 0; margin-bottom:6px; }
    .alt-pay > summary::-webkit-details-marker { display:none; }
    .alt-pay > summary::after { content:""; width:7px; height:7px; border-right:2px solid currentColor; border-bottom:2px solid currentColor;
      transform:rotate(45deg); margin-top:-4px; transition:transform .2s; }
    .alt-pay[open] > summary::after { transform:rotate(-135deg); margin-top:4px; }
    .alt-pay > summary:hover { color:#fff; }
    .alt-pay[open] > summary { margin-bottom:14px; }
    .switch-pay { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-top:18px; }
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
