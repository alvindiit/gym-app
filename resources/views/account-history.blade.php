@extends('layout')
@section('title', __('Session history'))
@section('content')
<p><a href="{{ route('account') }}">&larr; {{ __('Back to my account') }}</a></p>
<h1>{{ __('Session history') }}</h1>
<p class="muted">{{ __('Every change to your sessions: used at the gym, class bookings and cancellations. Total: :total', ['total' => $total]) }}</p>

@php
  $actionText = ['session_used' => __('Used at the gym'), 'session_adjusted' => __('Changed by the gym'),
    'class_booked' => __('Class booked'), 'class_cancelled' => __('Class cancelled, sessions returned')];
@endphp
<div class="scroll"><table>
  <tr><th>{{ __('Time') }}</th><th>{{ __('What') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Order') }}</th><th>{{ __('Sessions left') }}</th></tr>
  @forelse($rows as $row)
    <tr>
      <td>{{ \Illuminate\Support\Carbon::parse($row->created_at)->format('d M Y, H:i') }}</td>
      <td>
        {{ $actionText[$row->action] ?? $row->action }}
        {{-- class: "HIIT, 30 Dec 2026 3:00 PM"; by hand: the remark --}}
        @if($row->action === 'session_adjusted' && preg_match('/Remark: (.*)$/', (string) $row->note, $rm))<br><span class="muted">{{ $rm[1] }}</span>
        @elseif(str_starts_with($row->action, 'class_') && preg_match('/^(.*), (\d+) seat/', (string) $row->note, $cl))<br><span class="muted">{{ $cl[1] }} &middot; {{ trans_choice(':count person|:count people', (int) $cl[2]) }}</span>
        @endif
      </td>
      <td>{{ $row->plan_name }}</td>
      <td><a class="order-link" href="{{ route('orders.show', $row->order_no) }}">{{ $row->order_no }}</a></td>
      {{-- saved as "Sessions left: 3" at the moment it happened (not saved for cancellations) --}}
      <td>{{ preg_match('/Sessions left: (\d+)/', (string) $row->note, $n) ? $n[1] : '-' }}</td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">{{ __('No sessions used yet.') }}</td></tr>
  @endforelse
</table></div>

@if($pages > 1)
  <p class="muted" style="margin-top:14px">
    {{ __('Page :page of :pages', ['page' => $page, 'pages' => $pages]) }} &nbsp;
    @if($page > 1)<a href="{{ route('account.history', ['page' => $page - 1]) }}">&larr; {{ __('Previous') }}</a>@endif
    @if($page > 1 && $page < $pages) &nbsp;|&nbsp; @endif
    @if($page < $pages)<a href="{{ route('account.history', ['page' => $page + 1]) }}">{{ __('Next') }} &rarr;</a>@endif
  </p>
@endif
@endsection
