@extends('admin.layout')
@section('title', __('Admin') . ' - ' . __('Scan history'))
@section('admin')
@php $keep = $customer ? ['user' => $customer->id] : []; @endphp
@if($customer)
  <p><a href="{{ route('admin.users.show', [$customer->id, 'tab' => 'plans']) }}">&larr; {{ __('Back to :name', ['name' => $customer->name]) }}</a></p>
  <h1>{{ __('Scan history') }}: {{ $customer->name }}</h1>
  <p class="muted">
    {{ __('Today: :today sessions used · All time: :total', ['today' => $today, 'total' => $total]) }}
    &middot; <a href="{{ route('admin.scan.history') }}">{{ __('Show all customers') }}</a>
  </p>
@else
  <p><a href="{{ route('admin.scan.index') }}">&larr; {{ __('Back to scan') }}</a></p>
  <h1>{{ __('Scan history') }}</h1>
  <p class="muted">{{ __('Today: :today sessions used · All time: :total', ['today' => $today, 'total' => $total]) }}</p>
@endif

<form method="get" action="{{ route('admin.scan.history') }}" style="display:flex;gap:10px;max-width:520px;margin:6px 0 16px">
  @if($customer)<input type="hidden" name="user" value="{{ $customer->id }}">@endif
  <input type="text" name="q" value="{{ $q }}" placeholder="{{ __('Search name, email, phone or code') }}" style="flex:1">
  <button class="btn" type="submit">{{ __('Search') }}</button>
  @if($q !== '')<a class="btn light" href="{{ route('admin.scan.history', $keep) }}">{{ __('Clear') }}</a>@endif
</form>
@if($q !== '')
  <p class="muted">{{ __(':count results for ":q"', ['count' => $found, 'q' => $q]) }}</p>
@endif

@php
  $actionText = ['session_used' => __('1 session used'), 'session_adjusted' => __('Adjusted by hand'),
    'class_booked' => __('Class booked'), 'class_cancelled' => __('Class cancelled')];
@endphp
<div class="scroll"><table>
  <tr><th>{{ __('Time') }}</th><th>{{ __('What') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Code') }}</th><th>{{ __('Order') }}</th><th>{{ __('Sessions left') }}</th><th>{{ __('By') }}</th></tr>
  @forelse($rows as $row)
    <tr>
      <td>{{ \Illuminate\Support\Carbon::parse($row->created_at)->format('d M Y, H:i') }}</td>
      <td>{{ $actionText[$row->action] ?? $row->action }}@if($row->action !== 'session_used')<br><span class="muted" style="font-size:.85em">{{ preg_replace('/\.? ?Sessions left: \d+\.?/', '', (string) $row->note) }}</span>@endif</td>
      <td>
        <a href="{{ route('admin.users.show', $row->customer_id) }}">{{ $row->customer_name }}</a><br>
        <span class="muted" style="font-size:.85em">{{ $row->phone }} &middot; {{ $row->email }}</span>
      </td>
      <td>{{ $row->plan_name }}</td>
      <td>
        @if($row->qr_token)<a class="scan-token" href="{{ route('admin.scan.show', $row->qr_token) }}">{{ $row->qr_token }}</a>@else - @endif
      </td>
      <td><a href="{{ route('admin.orders.show', $row->order_id) }}">{{ $row->order_no }}</a></td>
      {{-- the note was saved as "Sessions left: 3" at the moment the button was pressed --}}
      <td>{{ preg_match('/Sessions left: (\d+)/', (string) $row->note, $n) ? $n[1] : '-' }}</td>
      <td>{{ $row->staff_name ?? '-' }}</td>
    </tr>
  @empty
    <tr><td colspan="8" class="muted">{{ $q !== '' ? __('Nothing found.') : __('No sessions used yet.') }}</td></tr>
  @endforelse
</table></div>

@if($pages > 1)
  <p class="muted" style="margin-top:14px">
    {{ __('Page :page of :pages', ['page' => $page, 'pages' => $pages]) }} &nbsp;
    @if($page > 1)<a href="{{ route('admin.scan.history', array_filter($keep + ['q' => $q, 'page' => $page - 1])) }}">&larr; {{ __('Previous') }}</a>@endif
    @if($page > 1 && $page < $pages) &nbsp;|&nbsp; @endif
    @if($page < $pages)<a href="{{ route('admin.scan.history', array_filter($keep + ['q' => $q, 'page' => $page + 1])) }}">{{ __('Next') }} &rarr;</a>@endif
  </p>
@endif
@endsection

@push('styles')
<style>
  .scan-token { font-family:ui-monospace, Consolas, monospace; letter-spacing:.15em; }
</style>
@endpush
