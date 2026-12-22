@extends('layout')
@section('title', __('Payment history'))
@section('content')
<p><a href="{{ route('account') }}">&larr; {{ __('Back to my account') }}</a></p>
<h1>{{ __('Payment history') }}</h1>
<p class="muted">{{ __('All your payments to the gym. Total paid: RM :amount', ['amount' => number_format($paidSen / 100, 2)]) }}</p>

@php
  $statusText = [
    'confirmed' => ['Paid', 'paid'],
    'submitted' => ['Waiting for the gym to check', 'awaiting_verification'],
    'rejected'  => ['Not accepted', 'cancelled'],
  ];
@endphp

<div class="scroll"><table>
  <tr><th>{{ __('Date') }}</th><th>{{ __('Order') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Method') }}</th><th>{{ __('Status') }}</th></tr>
  @forelse($rows as $row)
    @php [$label, $badge] = $statusText[$row->status] ?? [ucfirst($row->status), '']; @endphp
    <tr>
      {{-- paid date when there is one, otherwise when the receipt was uploaded --}}
      <td>{{ \Illuminate\Support\Carbon::parse($row->confirmed_at ?? $row->created_at)->format('d M Y, H:i') }}</td>
      <td><a class="order-link" href="{{ route('orders.show', $row->order_no) }}">{{ $row->order_no }}</a></td>
      <td>{{ $row->plan_name }}</td>
      <td>RM {{ number_format($row->amount_sen / 100, 2) }}</td>
      <td>
        {{ $row->method === 'billplz' ? __('Online') : __('Bank transfer') }}
        @if($row->gateway_ref)<div class="muted">{{ __('Ref:') }} {{ $row->gateway_ref }}</div>@endif
      </td>
      <td>
        <span class="badge {{ $badge }}">{{ __($label) }}</span>
        @if($row->status === 'rejected' && $row->reject_reason)<div class="muted">{{ $row->reject_reason }}</div>@endif
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">{{ __('No payments yet.') }}</td></tr>
  @endforelse
</table></div>

@if($pages > 1)
  <p class="muted" style="margin-top:14px">
    {{ __('Page :page of :pages', ['page' => $page, 'pages' => $pages]) }} &nbsp;
    @if($page > 1)<a href="{{ route('account.payments', ['page' => $page - 1]) }}">&larr; {{ __('Previous') }}</a>@endif
    @if($page > 1 && $page < $pages) &nbsp;|&nbsp; @endif
    @if($page < $pages)<a href="{{ route('account.payments', ['page' => $page + 1]) }}">{{ __('Next') }} &rarr;</a>@endif
  </p>
@endif
@endsection
