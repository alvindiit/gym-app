@extends('layout')
@section('title', 'Admin - Orders')
@section('content')
<h1>Orders</h1>
@include('admin._nav')
@php
  $tabs = ['awaiting_verification' => 'To confirm', 'pending' => 'Waiting for payment', 'rejected' => 'Rejected', 'paid' => 'Paid', 'expired' => 'Expired', 'cancelled' => 'Cancelled'];
@endphp
<div class="tabs">
  @foreach($tabs as $key => $label)
    <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="{{ $status === $key ? 'on' : '' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
  @endforeach
</div>
<div class="scroll"><table>
  <tr><th>Order</th><th>Customer</th><th>Plan</th><th>Amount</th><th>Created</th><th></th></tr>
  @forelse($orders as $o)
    <tr>
      <td>{{ $o->order_no }}</td>
      <td>{{ $o->user_name }}<br><span class="muted">{{ $o->phone }}</span></td>
      <td>{{ $o->plan_name }}</td>
      <td>RM {{ number_format($o->amount_sen / 100, 2) }}</td>
      <td>{{ \Illuminate\Support\Carbon::parse($o->created_at)->format('d M, H:i') }}</td>
      <td><a class="btn light" href="{{ route('admin.orders.show', $o->id) }}">Open</a></td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">Nothing here.</td></tr>
  @endforelse
</table></div>
@endsection
