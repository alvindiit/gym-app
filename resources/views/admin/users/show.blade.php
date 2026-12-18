@extends('layout')
@section('title', 'Admin - ' . $user->name)
@section('content')
@php
  $badge = ['active' => ['paid', 'Active'], 'unverified' => ['awaiting_verification', 'Unverified'], 'blocked' => ['cancelled', 'Blocked']];
@endphp
<h1>{{ $user->name }}@if($user->role === 'admin') <span class="badge paid" style="vertical-align:middle">Admin</span>@endif</h1>
@include('admin._nav')
<p><a href="{{ route('admin.users.index') }}">&larr; All customers</a></p>

<div class="card" style="margin:12px 0;max-width:560px">
  <dl>
    <dt>Email</dt><dd>{{ $user->email }}</dd>
    <dt>Phone</dt><dd>{{ $user->phone }}</dd>
    <dt>Status</dt><dd><span class="badge {{ $badge[$user->status][0] ?? '' }}">{{ $badge[$user->status][1] ?? ucfirst($user->status) }}</span></dd>
    <dt>Email verified</dt><dd>{{ $user->email_verified_at ? \Illuminate\Support\Carbon::parse($user->email_verified_at)->format('d M Y, g:i A') : 'No' }}</dd>
    <dt>Joined</dt><dd>{{ \Illuminate\Support\Carbon::parse($user->created_at)->format('d M Y, g:i A') }}</dd>
  </dl>
  <div class="actions" style="margin-top:12px">
    @if(!$user->email_verified_at && $user->status !== 'blocked')
      <form method="post" action="{{ route('admin.users.verify', $user->id) }}" onsubmit="return confirm('Mark this email as verified?');">@csrf
        <button class="btn sm" type="submit">Mark email verified</button></form>
    @endif
    @if($user->role === 'customer' && $user->status === 'blocked')
      <form method="post" action="{{ route('admin.users.unblock', $user->id) }}">@csrf
        <button class="btn sm light" type="submit">Unblock</button></form>
    @elseif($user->role === 'customer')
      <form method="post" action="{{ route('admin.users.block', $user->id) }}" onsubmit="return confirm('Block this customer? They will not be able to log in.');">@csrf
        <button class="btn sm light" type="submit">Block customer</button></form>
    @endif
  </div>
</div>

@php $isOwner = in_array(strtolower($user->email), config('admin.protected_emails'), true); @endphp
@if($user->id !== auth()->id())
<div class="card" style="margin:12px 0;max-width:560px">
  <h2 style="margin-top:0">Admin access</h2>
  @if($user->role === 'admin' && $isOwner)
    <p class="muted" style="margin:0">This is the owner admin account. It is protected and cannot be removed.</p>
  @elseif($user->role === 'admin')
    <p class="muted" style="margin-top:0">This person can see all orders and customers, and confirm payments.</p>
    <form method="post" action="{{ route('admin.users.removeAdmin', $user->id) }}" onsubmit="return confirm('Remove admin access for {{ $user->name }}?');">@csrf
      <label for="pw">Your password (to confirm)</label>
      <input id="pw" name="password" type="password" required autocomplete="current-password">
      <p><button class="btn light" type="submit">Remove admin access</button></p>
    </form>
  @elseif($user->email_verified_at && $user->status === 'active')
    <p class="muted" style="margin-top:0">An admin can see all orders and customers, and confirm payments. Only give this to people you trust.</p>
    <form method="post" action="{{ route('admin.users.makeAdmin', $user->id) }}" onsubmit="return confirm('Make {{ $user->name }} an admin?');">@csrf
      <label for="pw">Your password (to confirm)</label>
      <input id="pw" name="password" type="password" required autocomplete="current-password">
      <p><button class="btn" type="submit">Make admin</button></p>
    </form>
  @else
    <p class="muted" style="margin:0">Only customers with a verified email can become admin.</p>
  @endif
</div>
@endif

<h2>Plans</h2>
@forelse($memberships as $m)
  @php $left = $m->sessions_total - $m->sessions_used; @endphp
  <div class="card" style="margin-bottom:12px;max-width:560px">
    <strong>{{ $m->plan_name }}</strong><br>
    <span>{{ $left }} of {{ $m->sessions_total }} sessions left</span><br>
    <span class="muted">Starts {{ \Illuminate\Support\Carbon::parse($m->starts_at)->format('d M Y') }}
      @if($m->expires_at) &middot; expires {{ \Illuminate\Support\Carbon::parse($m->expires_at)->format('d M Y') }} @else &middot; no expiry @endif</span>
  </div>
@empty
  <p class="muted">No plan yet.</p>
@endforelse

<h2>Orders</h2>
<div class="scroll"><table>
  <tr><th>Order</th><th>Plan</th><th>Amount</th><th>Status</th><th>Created</th><th></th></tr>
  @forelse($orders as $o)
    <tr>
      <td>{{ $o->order_no }}</td>
      <td>{{ $o->plan_name }}</td>
      <td>RM {{ number_format($o->amount_sen / 100, 2) }}</td>
      <td><span class="badge {{ $o->status }}">{{ $o->status === 'rejected' ? 'Receipt rejected' : ucfirst(str_replace('_', ' ', $o->status)) }}</span></td>
      <td>{{ \Illuminate\Support\Carbon::parse($o->created_at)->format('d M Y, g:i A') }}</td>
      <td><a class="btn light" href="{{ route('admin.orders.show', $o->id) }}">Open</a></td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">No orders yet.</td></tr>
  @endforelse
</table></div>
@endsection
