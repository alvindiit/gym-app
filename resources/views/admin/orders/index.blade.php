@extends('layout')
@section('title', __('Admin') . ' - ' . __('Orders'))
@section('content')
<h1>{{ __('Orders') }}</h1>
@include('admin._nav')
@php
  $tabs = ['awaiting_verification' => 'To confirm', 'pending' => 'Waiting for payment', 'rejected' => 'Rejected', 'paid' => 'Paid', 'expired' => 'Expired', 'cancelled' => 'Cancelled'];
@endphp
<div class="tabs">
  @foreach($tabs as $key => $label)
    <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="{{ $status === $key ? 'on' : '' }}">{{ __($label) }} ({{ $counts[$key] ?? 0 }})</a>
  @endforeach
</div>
<div class="scroll"><table>
  <tr><th>{{ __('Order') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Created') }}</th><th></th></tr>
  @forelse($orders as $o)
    <tr>
      <td>{{ $o->order_no }}</td>
      <td>{{ $o->user_name }}<br><span class="muted">{{ $o->phone }}</span></td>
      <td>{{ $o->plan_name }}</td>
      <td>RM {{ number_format($o->amount_sen / 100, 2) }}</td>
      <td>{{ \Illuminate\Support\Carbon::parse($o->created_at)->format('d M, H:i') }}</td>
      <td><a class="btn light" href="{{ route('admin.orders.show', $o->id) }}">{{ __('Open') }}</a></td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">{{ __('Nothing here.') }}</td></tr>
  @endforelse
</table></div>
@endsection
