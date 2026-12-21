@extends('layout')
@section('title', __('Session history'))
@section('content')
<p><a href="{{ route('account') }}">&larr; {{ __('Back to my account') }}</a></p>
<h1>{{ __('Session history') }}</h1>
<p class="muted">{{ __('Every time a session was used at the gym. Total: :total', ['total' => $total]) }}</p>

<div class="scroll"><table>
  <tr><th>{{ __('Time') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Order') }}</th><th>{{ __('Sessions left') }}</th></tr>
  @forelse($rows as $row)
    <tr>
      <td>{{ \Illuminate\Support\Carbon::parse($row->created_at)->format('d M Y, H:i') }}</td>
      <td>{{ $row->plan_name }}</td>
      <td><a class="order-link" href="{{ route('orders.show', $row->order_no) }}">{{ $row->order_no }}</a></td>
      {{-- saved as "Sessions left: 3" at the moment the gym used the session --}}
      <td>{{ preg_match('/(\d+)/', (string) $row->note, $n) ? $n[1] : '-' }}</td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted">{{ __('No sessions used yet.') }}</td></tr>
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
