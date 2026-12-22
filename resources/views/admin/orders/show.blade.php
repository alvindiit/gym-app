@extends('admin.layout')
@section('title', __('Admin') . ' - ' . $order->order_no)
@section('admin')
<p><a href="{{ route('admin.orders.index') }}">&larr; {{ __('All orders') }}</a></p>
<h1>{{ __('Order :no', ['no' => $order->order_no]) }}</h1>
<p><span class="badge {{ $order->status }}">{{ __(ucfirst(str_replace('_', ' ', $order->status))) }}</span></p>

<div class="two" style="margin-top:12px">
  <div class="card">
    <h2 style="margin-top:0">{{ __('Customer') }}</h2>
    <dl>
      <dt>{{ __('Name') }}</dt><dd>{{ $order->user_name }}</dd>
      <dt>{{ __('Phone') }}</dt><dd>{{ $order->phone }}</dd>
      <dt>{{ __('Email') }}</dt><dd>{{ $order->email }}</dd>
      <dt>{{ __('Email verified') }}</dt><dd>{{ $order->email_verified_at ? __('Yes') : __('No') }}</dd>
    </dl>
    @unless($order->email_verified_at)
      <form method="post" action="{{ route('admin.users.verify', $order->uid) }}" style="margin-top:12px"
            onsubmit="return confirm('{{ __('Mark this customer as verified?') }}');">@csrf
        <button class="btn light" type="submit">{{ __('Mark email as verified') }}</button>
      </form>
    @endunless
  </div>
  <div class="card">
    <h2 style="margin-top:0">{{ __('Order') }}</h2>
    <dl>
      <dt>{{ __('Plan') }}</dt><dd>{{ $order->plan_name }}</dd>
      <dt>{{ __('Sessions') }}</dt><dd>{{ $order->sessions }}</dd>
      <dt>{{ __('Validity') }}</dt><dd>{{ $order->valid_days ? __(':days days', ['days' => $order->valid_days]) : __('No expiry') }}</dd>
      <dt>{{ __('Amount') }}</dt><dd><strong>RM {{ number_format($order->amount_sen / 100, 2) }}</strong></dd>
      <dt>{{ __('Reference') }}</dt><dd>{{ $order->order_no }}</dd>
    </dl>
  </div>
</div>

<h2>{{ __('Receipts') }}</h2>
@forelse($payments as $p)
  <div class="card receipt" style="margin-bottom:12px">
    <span class="badge {{ $p->status }}">{{ __(ucfirst($p->status)) }}</span>
    @if($p->method === 'billplz')<span class="muted">{{ __('Online (Billplz)') }} {{ $p->gateway_ref }}</span>@endif
    <span class="muted">{{ __('uploaded :time', ['time' => \Illuminate\Support\Carbon::parse($p->created_at)->format('d M Y, H:i')]) }}</span>
    @if($p->reject_reason)<div>{{ __('Reason:') }} {{ $p->reject_reason }}</div>@endif
    @if($p->receipt_path)
      @if(str_ends_with(strtolower($p->receipt_path), '.pdf'))
        <p><a class="btn light" target="_blank" rel="noopener" href="{{ route('admin.payments.receipt', $p->id) }}">{{ __('Open PDF receipt') }}</a></p>
      @else
        <p><a target="_blank" rel="noopener" href="{{ route('admin.payments.receipt', $p->id) }}"><img src="{{ route('admin.payments.receipt', $p->id) }}" alt="{{ __('Receipt image') }}"></a></p>
      @endif
    @endif
  </div>
@empty
  <p class="muted">{{ __('No receipt uploaded.') }}</p>
@endforelse

@if($order->status === 'awaiting_verification')
  <div class="alert info"><strong>{{ __('Before you confirm:') }}</strong> {{ __('check your bank or wallet and make sure the money of RM :amount really arrived. A receipt image can be edited.', ['amount' => number_format($order->amount_sen / 100, 2)]) }}</div>
  <div class="two">
    <form method="post" action="{{ route('admin.orders.confirm', $order->id) }}"
          onsubmit="return confirm('{{ __('Money received? Confirm and activate this plan.') }}');">@csrf
      <button class="btn accent" type="submit">{{ __('Confirm payment') }}</button>
    </form>
    <form method="post" action="{{ route('admin.orders.reject', $order->id) }}">@csrf
      <label for="reason" style="margin-top:0">{{ __('Reject reason (the customer will see this)') }}</label>
      <input id="reason" name="reason" type="text" maxlength="255" required placeholder="{{ __('e.g. Amount does not match') }}">
      <p><button class="btn bad" type="submit">{{ __('Reject receipt') }}</button></p>
    </form>
  </div>
@endif
@endsection
