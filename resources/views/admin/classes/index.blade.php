@extends('admin.layout')
@section('title', __('Admin') . ' - ' . __('Classes'))
@section('admin')
@php
  use Illuminate\Support\Carbon;
  $today = now()->format('Y-m-d');
  $prev = $month->copy()->subMonth()->format('Y-m');
  $next = $month->copy()->addMonth()->format('Y-m');
  $weekdays = [__('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')];
@endphp
<div class="cal-top">
  <h1>{{ __('Classes') }}</h1>
  <a class="btn" href="{{ route('admin.classes.create', ['date' => $month->isSameMonth(now()) ? $today : $month->format('Y-m-d')]) }}">+ {{ __('Add class') }}</a>
</div>
<p class="muted" style="margin-top:0">{{ __('Click a day to add classes on that date. Click a class to see who booked, change it, or cancel it.') }}</p>

<div class="cal-nav">
  <a class="btn sm light" href="{{ route('admin.classes.index', ['month' => $prev]) }}" aria-label="{{ __('Previous month') }}">&larr;</a>
  <h2>{{ $month->translatedFormat('F Y') }}</h2>
  <a class="btn sm light" href="{{ route('admin.classes.index', ['month' => $next]) }}" aria-label="{{ __('Next month') }}">&rarr;</a>
  @unless($month->isSameMonth(now()))<a class="btn sm light" href="{{ route('admin.classes.index') }}">{{ __('Today') }}</a>@endunless
</div>

<div class="cal" role="grid">
  @foreach($weekdays as $w)<div class="cal-wd" role="columnheader">{{ $w }}</div>@endforeach
  @for($d = $from->copy(); $d->lte($to); $d->addDay())
    @php
      $key = $d->format('Y-m-d');
      $inMonth = $d->month === $month->month;
      $past = $key < $today;
      $daySlots = $byDay[$key] ?? collect();
    @endphp
    <div class="cal-day {{ $inMonth ? '' : 'out' }} {{ $past ? 'past' : '' }} {{ $key === $today ? 'today' : '' }}" role="gridcell">
      <div class="cal-day-head">
        <span class="cal-num">{{ $d->day }}</span>
        @unless($past)
          <a class="cal-add" href="{{ route('admin.classes.create', ['date' => $key]) }}" title="{{ __('Add class on :date', ['date' => $d->format('d M Y')]) }}">+</a>
        @endunless
      </div>
      @foreach($daySlots as $s)
        @php $t = $taken[$s->id] ?? 0; $full = $t >= $s->capacity; @endphp
        <a class="cal-slot {{ $s->status === 'cancelled' ? 'cancelled' : ($full ? 'full' : '') }}" href="{{ route('admin.classes.slot', $s->id) }}">
          <span class="cal-slot-time">{{ Carbon::parse($s->starts_at)->format('g:ia') }}</span>
          <span class="cal-slot-name">{{ $s->class_name }}</span>
          <span class="cal-slot-seats">{{ $s->status === 'cancelled' ? __('Cancelled') : $t . '/' . $s->capacity }}</span>
        </a>
      @endforeach
      {{-- the empty part of a day opens "add class" for that date --}}
      @unless($past)<a class="cal-fill" href="{{ route('admin.classes.create', ['date' => $key]) }}" tabindex="-1" aria-hidden="true"></a>@endunless
    </div>
  @endfor
</div>

<h2>{{ __('Kinds of class') }}</h2>
<p class="muted" style="margin-top:0">{{ __('Made when you add a class with a new name. Edit one to change its coach or usual size, or hide it.') }}</p>
<div class="scroll"><table>
  <tr><th>{{ __('Class') }}</th><th>{{ __('Coach') }}</th><th>{{ __('Usual size') }}</th><th>{{ __('Status') }}</th><th></th></tr>
  @forelse($classes as $c)
    <tr>
      <td><strong>{{ $c->name }}</strong>@if($c->description)<br><span class="muted">{{ \Illuminate\Support\Str::limit($c->description, 70) }}</span>@endif</td>
      <td>{{ $c->coach ?? '-' }}</td>
      <td>{{ $c->default_capacity }}</td>
      <td>@if($c->is_active)<span class="badge paid">{{ __('Shown') }}</span>@else<span class="badge">{{ __('Hidden') }}</span>@endif</td>
      <td><a class="btn sm light" href="{{ route('admin.classes.class.edit', $c->id) }}">{{ __('Edit') }}</a></td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">{{ __('No classes yet. Click a day in the calendar to add the first one.') }}</td></tr>
  @endforelse
</table></div>
@endsection

@push('styles')
<style>
  .cal-top { display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; }
  .cal-top h1 { margin:0; }
  .cal-nav { display:flex; align-items:center; gap:12px; margin:18px 0 12px; }
  .cal-nav h2 { margin:0; min-width:220px; text-align:center; font-size:32px; }
  .cal { display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); gap:6px; }
  .cal-wd { padding:6px 10px; font-size:13px; font-weight:600; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); }
  .cal-day { position:relative; min-height:128px; padding:8px; border:1px solid var(--line); border-radius:12px; background:var(--surface);
    display:flex; flex-direction:column; gap:5px; transition:border-color .2s; }
  .cal-day:not(.past):hover { border-color:rgba(255,90,31,.6); }
  .cal-day.out { opacity:.45; }
  .cal-day.past { background:#0f0f0f; }
  .cal-day.today { border-color:var(--orange); box-shadow:inset 0 0 0 1px var(--orange); }
  .cal-day-head { position:relative; z-index:2; display:flex; justify-content:space-between; align-items:center; }
  .cal-num { font:700 20px/1 var(--display); }
  .cal-day.today .cal-num { color:var(--orange-hi); }
  .cal-add { width:26px; height:26px; display:grid; place-items:center; border-radius:50%; text-decoration:none; font-weight:700; color:var(--muted);
    border:1px solid #3b3b3b; opacity:0; transition:opacity .2s, color .2s, border-color .2s; }
  .cal-day:hover .cal-add, .cal-add:focus-visible { opacity:1; }
  .cal-add:hover { color:#fff; border-color:var(--orange); }
  .cal-fill { position:absolute; inset:0; z-index:1; border-radius:12px; }
  .cal-slot { position:relative; z-index:2; display:grid; grid-template-columns:auto 1fr auto; gap:6px; align-items:baseline; padding:5px 8px;
    border-radius:8px; font-size:13px; line-height:1.25; text-decoration:none; color:#ffdcca; background:rgba(255,90,31,.14); border-left:3px solid var(--orange); }
  .cal-slot:hover { background:rgba(255,90,31,.26); color:#fff; }
  .cal-slot-time { font-weight:700; }
  .cal-slot-name { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .cal-slot-seats { color:var(--muted); font-size:12px; }
  .cal-slot.full { background:rgba(255,176,32,.14); border-left-color:var(--warn); }
  .cal-slot.full .cal-slot-seats { color:var(--warn); font-weight:600; }
  .cal-slot.cancelled { background:#1b1b1b; border-left-color:#444; color:var(--muted); text-decoration:line-through; }
  .cal-slot.cancelled .cal-slot-seats { text-decoration:none; }
  @media (max-width:1000px) {
    .cal-slot { grid-template-columns:1fr; gap:0; }
    .cal-slot-name { white-space:normal; }
  }
  @media (max-width:640px) {
    .cal { gap:3px; }
    .cal-wd { padding:4px 2px; font-size:11px; letter-spacing:0; text-align:center; }
    .cal-day { min-height:80px; padding:5px; border-radius:8px; }
    .cal-add { display:none; }
    .cal-slot { padding:3px 4px; font-size:11px; }
    .cal-slot-name, .cal-slot-seats { display:none; }
    .cal-nav h2 { min-width:0; font-size:24px; }
  }
</style>
@endpush
