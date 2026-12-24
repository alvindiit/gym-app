@extends('admin.layout')
@section('title', __('Admin') . ' - ' . $slot->class_name)
@section('admin')
@php
  use Illuminate\Support\Carbon;
  $start = Carbon::parse($slot->starts_at);
  $end = Carbon::parse($slot->ends_at);
  $cancelled = $slot->status === 'cancelled';
  $started = $start->isPast();
  $left = max(0, $slot->capacity - $taken);
  $statusText = ['booked' => __('Booked'), 'cancelled' => __('Cancelled by customer'), 'slot_cancelled' => __('Cancelled by the gym')];
  $statusBadge = ['booked' => 'paid', 'cancelled' => 'cancelled', 'slot_cancelled' => 'cancelled'];
@endphp
<p><a href="{{ route('admin.classes.index', ['month' => $start->format('Y-m')]) }}">&larr; {{ __('Back to calendar') }}</a></p>
<h1>{{ $slot->class_name }}
  @if($cancelled)<span class="badge cancelled" style="vertical-align:middle">{{ __('Cancelled') }}</span>
  @elseif($taken >= $slot->capacity)<span class="badge awaiting_verification" style="vertical-align:middle">{{ __('Full') }}</span>@endif
</h1>
<p class="muted" style="font-size:19px;margin-top:0">{{ $start->translatedFormat('l, d M Y') }} &middot; {{ $start->format('g:i A') }} - {{ $end->format('g:i A') }}@if($slot->coach) &middot; {{ $slot->coach }}@endif</p>

<div class="two" style="margin-top:16px">
  <div class="card">
    <div class="seat-big">
      <span class="seat-num">{{ $taken }}</span><span class="muted">/ {{ $slot->capacity }} {{ __('seats booked') }}</span>
    </div>
    <div class="seat-bar" aria-hidden="true"><span style="width:{{ $slot->capacity ? min(100, round($taken / $slot->capacity * 100)) : 0 }}%"></span></div>
    <p class="muted" style="margin-bottom:0">
      @if($cancelled) {{ __('This class is cancelled. Everyone who booked got their sessions back.') }}
      @elseif($started) {{ __('This class has started or is over. It can no longer be booked.') }}
      @else {{ trans_choice(':count seat left for customers to book.|:count seats left for customers to book.', $left) }}
      @endif
    </p>
    @unless($cancelled)
      <form method="post" action="{{ route('admin.classes.slot.cancel', $slot->id) }}" style="margin-top:18px"
            onsubmit="return confirm('{{ __('Cancel this class? Every booking is cancelled and the sessions are returned to the customers.') }}');">@csrf
        <button class="btn bad" type="submit">{{ __('Cancel this class') }}</button>
      </form>
    @endunless
  </div>

  <div class="card">
    <h2 style="margin-top:0">{{ __('Change this time') }}</h2>
    @if($cancelled)
      <p class="muted">{{ __('This class is cancelled and cannot be changed.') }}</p>
    @else
      <form method="post" action="{{ route('admin.classes.slot.update', $slot->id) }}">@csrf
        <label for="date">{{ __('Date') }}</label>
        <input id="date" name="date" type="date" required value="{{ old('date', $start->format('Y-m-d')) }}">
        <div class="time-pair">
          <div><label for="start">{{ __('Start time') }}</label>
            <input id="start" name="start" type="time" required value="{{ old('start', $start->format('H:i')) }}"></div>
          <div><label for="end">{{ __('End time') }}</label>
            <input id="end" name="end" type="time" required value="{{ old('end', $end->format('H:i')) }}"></div>
        </div>
        <label for="capacity">{{ __('Class size') }}</label>
        <input id="capacity" name="capacity" type="number" min="{{ max(1, $taken) }}" max="500" step="1" required value="{{ old('capacity', $slot->capacity) }}">
        @if($taken)<p class="muted" style="margin:6px 0 0">{{ trans_choice('Cannot be smaller than the :count seat already booked.|Cannot be smaller than the :count seats already booked.', $taken) }}</p>@endif
        <p style="margin-bottom:0"><button class="btn" type="submit">{{ __('Save') }}</button></p>
        @if($taken)<p class="muted" style="margin-bottom:0">{{ __('Customers who booked keep their seats. Please tell them if you change the date or time.') }}</p>@endif
      </form>
    @endif
  </div>
</div>

<h2>{{ __('Bookings') }}</h2>
<div class="scroll"><table>
  <tr><th>{{ __('Customer') }}</th><th>{{ __('People') }}</th><th>{{ __('Friends') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Booked') }}</th><th>{{ __('Status') }}</th></tr>
  @forelse($bookings as $b)
    <tr>
      <td><a href="{{ route('admin.users.show', $b->user_id) }}">{{ $b->user_name }}</a><br><span class="muted" style="font-size:.85em">{{ $b->phone }}</span></td>
      <td><strong>{{ $b->seats }}</strong></td>
      <td>{{ $b->friend_names ?? '-' }}</td>
      <td>{{ $b->plan_name }}@if($b->qr_token)<br><a class="muted" style="font-size:.85em" href="{{ route('admin.scan.show', $b->qr_token) }}">{{ $b->qr_token }}</a>@endif</td>
      <td>{{ Carbon::parse($b->created_at)->format('d M Y, g:i A') }}</td>
      <td>
        <span class="badge {{ $statusBadge[$b->status] ?? '' }}">{{ $statusText[$b->status] ?? $b->status }}</span>
        @if($b->cancelled_at)<br><span class="muted" style="font-size:.85em">{{ Carbon::parse($b->cancelled_at)->format('d M Y, g:i A') }}</span>@endif
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">{{ __('Nobody has booked this class yet.') }}</td></tr>
  @endforelse
</table></div>
@endsection

@push('styles')
<style>
  input[type=time] { width:100%; padding:12px 14px; border:1px solid #333; border-radius:10px; font:inherit; color:var(--text); background:#0e0e0e; color-scheme:dark; }
  input[type=time]:focus { outline:none; border-color:var(--orange); box-shadow:0 0 0 3px rgba(255,90,31,.25); }
  .time-pair { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  .seat-big { display:flex; align-items:baseline; gap:10px; }
  .seat-num { font:800 64px/1 var(--display); color:var(--orange-hi); }
  .seat-bar { height:10px; margin-top:12px; border-radius:999px; background:#262626; overflow:hidden; }
  .seat-bar span { display:block; height:100%; border-radius:999px; background:linear-gradient(90deg,var(--orange-lo),var(--orange-hi)); }
</style>
@endpush
