@extends('layout')
@section('title', __('Admin') . ' - ' . __('Customers'))
@section('content')
<h1>{{ __('Customers') }}</h1>
@include('admin._nav')
@php
  $tabs = ['all' => 'All', 'with_plan' => 'With active plan', 'unverified' => 'Unverified', 'blocked' => 'Blocked', 'admin' => 'Admins'];
  $badge = ['active' => ['paid', 'Active'], 'unverified' => ['awaiting_verification', 'Unverified'], 'blocked' => ['cancelled', 'Blocked']];
@endphp
<div class="tabs">
  @foreach($tabs as $key => $label)
    <a href="{{ route('admin.users.index', array_filter(['filter' => $key === 'all' ? null : $key, 'q' => $q])) }}" class="{{ $filter === $key ? 'on' : '' }}">{{ __($label) }} ({{ $counts[$key] }})</a>
  @endforeach
</div>

<form method="get" action="{{ route('admin.users.index') }}" style="display:flex;gap:10px;max-width:520px;margin:6px 0 16px">
  @if($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
  <input type="text" name="q" value="{{ $q }}" placeholder="{{ __('Search name, email or phone') }}" style="flex:1">
  <button class="btn" type="submit">{{ __('Search') }}</button>
  @if($q !== '')<a class="btn light" href="{{ route('admin.users.index', array_filter(['filter' => $filter === 'all' ? null : $filter])) }}">{{ __('Clear') }}</a>@endif
</form>

<div class="scroll"><table>
  <tr><th>{{ __('Customer') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Status') }}</th><th>{{ __('Orders') }}</th><th>{{ __('Sessions left') }}</th><th>{{ __('Joined') }}</th><th></th></tr>
  @forelse($users as $u)
    <tr>
      <td><strong>{{ $u->name }}</strong>@if($u->role === 'admin') <span class="badge paid">{{ __('Admin') }}</span>@endif<br><span class="muted">{{ $u->email }}</span></td>
      <td>{{ $u->phone }}</td>
      <td><span class="badge {{ $badge[$u->status][0] ?? '' }}">{{ __($badge[$u->status][1] ?? ucfirst($u->status)) }}</span></td>
      <td>{{ $u->orders_n }}@if($u->to_confirm > 0) <span class="badge awaiting_verification">{{ __(':count to confirm', ['count' => $u->to_confirm]) }}</span>@endif</td>
      <td>{{ $u->sessions_left }}</td>
      <td>{{ \Illuminate\Support\Carbon::parse($u->created_at)->format('d M Y') }}</td>
      <td><a class="btn light" href="{{ route('admin.users.show', $u->id) }}">{{ __('Open') }}</a></td>
    </tr>
  @empty
    <tr><td colspan="7" class="muted">{{ __('No customers found.') }}</td></tr>
  @endforelse
</table></div>

@if($pages > 1)
  <p class="muted" style="margin-top:14px">
    {{ __('Page :page of :pages (:total customers)', ['page' => $page, 'pages' => $pages, 'total' => $total]) }} &nbsp;
    @if($page > 1)<a href="{{ route('admin.users.index', array_merge(request()->query(), ['page' => $page - 1])) }}">&larr; {{ __('Previous') }}</a>@endif
    @if($page > 1 && $page < $pages) &nbsp;|&nbsp; @endif
    @if($page < $pages)<a href="{{ route('admin.users.index', array_merge(request()->query(), ['page' => $page + 1])) }}">{{ __('Next') }} &rarr;</a>@endif
  </p>
@endif
@endsection
