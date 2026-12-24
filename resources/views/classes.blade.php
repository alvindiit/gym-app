@extends('layout')
@section('title', __('Classes') . ' - ' . config('gym.name'))

@include('partials.motion')

@section('content')
@php
  use Illuminate\Support\Carbon;
  $today = now()->format('Y-m-d');
  $from = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
  $to = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
  $isThisMonth = $month->isSameMonth(now());
  $prev = $month->copy()->subMonth();
  $weekdays = [__('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')];
  $cancelHours = \App\Support\ClassBooking::CANCEL_HOURS;
  $hasHero = file_exists(public_path('hero.jpg'));
@endphp

<section class="hero c-hero" data-hero>
  @if($hasHero)<div class="hero-img" style="background-image:url('{{ asset('hero.jpg') }}')"></div>@endif
  <div class="hero-text">
    <h1>{{ __('Book a class.') }}<br>{{ __('Show up. Sweat.') }}</h1>
    <p data-hero-fade>{{ trans_choice('Pick a day, choose a time and book with your plan\'s sessions: 1 person, 1 session. Cancel up to :count hour before the class to get your sessions back.|Pick a day, choose a time and book with your plan\'s sessions: 1 person, 1 session. Cancel up to :count hours before the class to get your sessions back.', $cancelHours) }}</p>
  </div>
</section>

<div class="c-wrap">
  <div class="card c-cal-card" data-rise>
    <div class="c-nav">
      @if($prev->copy()->endOfMonth()->gte(now()->startOfMonth()))
        <a class="c-arrow" href="{{ route('classes', ['month' => $prev->format('Y-m')]) }}" aria-label="{{ __('Previous month') }}">&larr;</a>
      @else
        <span class="c-arrow off" aria-hidden="true">&larr;</span>
      @endif
      <h2>{{ $month->translatedFormat('F Y') }}</h2>
      <a class="c-arrow" href="{{ route('classes', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="{{ __('Next month') }}">&rarr;</a>
    </div>

    <div class="c-cal">
      @foreach($weekdays as $w)<div class="c-wd">{{ $w }}</div>@endforeach
      @for($d = $from->copy(); $d->lte($to); $d->addDay())
        @php
          $key = $d->format('Y-m-d');
          $inMonth = $d->month === $month->month;
          $day = $inMonth ? ($byDay[$key] ?? collect()) : collect();
          $open = $day->filter(fn ($s) => !$s->started);
          $state = $day->isEmpty() ? '' : ($open->isEmpty() ? 'over' : ($open->sum('left') === 0 ? 'full' : 'has'));
          $booked = $day->contains(fn ($s) => $s->booking);
        @endphp
        @if(!$inMonth)
          <span class="c-day out" aria-hidden="true">{{ $d->day }}</span>
        @elseif($day->isEmpty())
          <span class="c-day {{ $key < $today ? 'past' : '' }} {{ $key === $today ? 'today' : '' }}">{{ $d->day }}</span>
        @else
          <a class="c-day {{ $state }} {{ $key === $today ? 'today' : '' }} {{ $booked ? 'mine' : '' }} {{ $key === $openDay ? 'on' : '' }}"
             href="#day-{{ $key }}" data-day="{{ $key }}"
             aria-label="{{ $d->translatedFormat('l, d F') }}: {{ trans_choice(':count class|:count classes', $day->count()) }}">
            {{ $d->day }}<i class="c-dot" aria-hidden="true"></i>
          </a>
        @endif
      @endfor
    </div>
    <div class="c-key">
      <span><i class="c-dot has"></i>{{ __('Has classes') }}</span>
      <span><i class="c-dot full"></i>{{ __('Full') }}</span>
      @auth<span><i class="c-dot mine"></i>{{ __('You booked') }}</span>@endauth
    </div>
  </div>

  <div class="c-days">
    @forelse($byDay as $key => $day)
      @php $date = Carbon::parse($key); @endphp
      <section class="c-panel {{ $key === $openDay ? 'on' : '' }}" id="day-{{ $key }}" data-panel="{{ $key }}">
        <h2>{{ $date->translatedFormat('l, d F') }}</h2>
        @foreach($day as $s)
          @php
            $start = Carbon::parse($s->starts_at); $end = Carbon::parse($s->ends_at);
            $full = $s->left <= 0;
          @endphp
          <div class="card c-slot {{ $s->booking ? 'mine' : '' }} {{ $s->started ? 'over' : '' }}">
            <div class="c-slot-head">
              <div>
                <div class="c-time">{{ $start->format('g:i') }}<small>{{ $start->format('A') }}</small> <span class="muted">- {{ $end->format('g:i A') }}</span></div>
                <div class="c-name">{{ $s->class_name }}@if($s->coach) <span class="muted">&middot; {{ $s->coach }}</span>@endif</div>
              </div>
              @if($s->started)<span class="badge">{{ __('Over') }}</span>
              @elseif($full)<span class="badge awaiting_verification">{{ __('Full') }}</span>
              @else<span class="badge paid">{{ trans_choice(':count seat left|:count seats left', $s->left) }}</span>
              @endif
            </div>
            @if($s->description)<p class="muted c-desc">{{ $s->description }}</p>@endif

            @if($s->booking)
              <div class="c-booked">
                <strong>&check; {{ trans_choice('You booked for :count person|You booked for :count people', $s->booking->seats) }}</strong>
                @if($s->booking->friend_names)<span class="muted">({{ $s->booking->friend_names }})</span>@endif
                @if($s->started)
                @elseif($s->can_cancel)
                  <form method="post" action="{{ route('bookings.cancel', $s->booking->id) }}" onsubmit="return confirm('{{ __('Cancel this booking? Your sessions will be returned.') }}');">@csrf
                    <button class="btn sm light" type="submit">{{ __('Cancel booking') }}</button>
                  </form>
                @else
                  <p class="muted" style="margin:6px 0 0">{{ trans_choice('Less than :count hour to go: this booking can no longer be cancelled.|Less than :count hours to go: this booking can no longer be cancelled.', $cancelHours) }}</p>
                @endif
              </div>
            @elseif($s->started || $full)
              {{-- nothing to book --}}
            @elseif(!$user)
              <a class="btn" href="{{ route('classes.login', ['month' => $month->format('Y-m')]) }}">{{ __('Log in to book') }}</a>
            @elseif(!$s->has_plan)
              <p class="muted" style="margin:0 0 10px">{{ __('You need a plan with sessions left (and still valid on the class date) to book.') }}</p>
              <a class="btn light" href="{{ route('plans') }}">{{ __('Choose a plan') }}</a>
            @else
              <details class="c-book" @if(old('slot') == $s->id) open @endif>
                <summary class="btn">{{ __('Book') }}</summary>
                <form method="post" action="{{ route('classes.book', $s->id) }}" class="c-book-form" data-book>@csrf
                  <input type="hidden" name="slot" value="{{ $s->id }}">
                  @if($s->max_seats > 1)
                    <label for="seats-{{ $s->id }}">{{ __('How many people are coming?') }}</label>
                    <div class="c-step">
                      <button type="button" class="c-step-btn" data-step="-1" aria-label="{{ __('Fewer') }}">&minus;</button>
                      <input id="seats-{{ $s->id }}" name="seats" type="number" min="1" max="{{ $s->max_seats }}" step="1" required value="{{ old('slot') == $s->id ? old('seats', 1) : 1 }}" data-seats>
                      <button type="button" class="c-step-btn" data-step="1" aria-label="{{ __('More') }}">+</button>
                      <span class="muted">{{ __('(most :count)', ['count' => $s->max_seats]) }}</span>
                    </div>
                    <div data-friends>
                      <label for="friends-{{ $s->id }}">{{ __("Friends' names (optional)") }}</label>
                      <input id="friends-{{ $s->id }}" name="friend_names" type="text" maxlength="255" value="{{ old('slot') == $s->id ? old('friend_names') : '' }}" placeholder="{{ __('e.g. Ali, Mei') }}">
                    </div>
                  @else
                    <input type="hidden" name="seats" value="1" data-seats>
                  @endif
                  <p class="c-cost" data-cost
                     data-one="{{ __('This will use 1 session.') }}"
                     data-many="{{ __('This will use :count sessions.') }}">{{ __('This will use 1 session.') }}</p>
                  <button class="btn" type="submit">{{ __('Confirm booking') }}</button>
                  <p class="muted c-note">{{ trans_choice('You can cancel up to :count hour before the class to get the sessions back.|You can cancel up to :count hours before the class to get the sessions back.', $cancelHours) }}</p>
                </form>
              </details>
            @endif
          </div>
        @endforeach
      </section>
    @empty
      <div class="card c-empty">
        <h2>{{ __('No classes this month yet') }}</h2>
        <p class="muted">{{ __('Check the next month, or come back soon.') }}</p>
        <a class="btn light" href="{{ route('classes', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}">{{ __('Next month') }} &rarr;</a>
      </div>
    @endforelse
  </div>
</div>
@endsection

@push('styles')
<style>
  .c-hero { min-height:clamp(280px,34vw,380px); display:flex; align-items:center; border-radius:30px; }
  .c-hero h1 { font-size:clamp(46px,7.4vw,90px); line-height:.9; text-transform:uppercase; }
  .c-wrap { display:grid; grid-template-columns:minmax(0, 1.05fr) minmax(0, 1fr); gap:24px; align-items:start; }
  @media (max-width:900px) { .c-wrap { grid-template-columns:minmax(0, 1fr); } }

  .c-cal-card { position:sticky; top:90px; padding:24px; }
  @media (max-width:900px) { .c-cal-card { position:static; } }
  .c-nav { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
  .c-nav h2 { margin:0; font-size:34px; text-transform:uppercase; }
  .c-arrow { width:44px; height:44px; display:grid; place-items:center; border-radius:50%; border:1px solid #3b3b3b; color:var(--text); text-decoration:none; font-size:20px; transition:border-color .2s, background .2s; }
  .c-arrow:hover { border-color:var(--orange); background:rgba(255,90,31,.12); color:#fff; }
  .c-arrow.off { opacity:.25; }
  .c-cal { display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); gap:6px; }
  .c-wd { text-align:center; font-size:12px; font-weight:600; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); padding:4px 0 8px; }
  .c-day { position:relative; aspect-ratio:1; display:grid; place-items:center; border-radius:12px; font:700 20px/1 var(--display); color:#6f6f6c; text-decoration:none; }
  .c-day.out { opacity:.25; }
  .c-day.past { opacity:.45; }
  .c-day.today { box-shadow:inset 0 0 0 1px #555; color:var(--text); }
  a.c-day { color:var(--text); background:#1a1a1a; border:1px solid var(--line); transition:border-color .2s, background .2s, transform .35s cubic-bezier(.34,1.56,.64,1); }
  a.c-day:hover { border-color:var(--orange); transform:translateY(-2px); color:#fff; }
  a.c-day.over { color:#7a7a76; background:#141414; }
  a.c-day.on { background:linear-gradient(135deg,var(--orange-hi),var(--orange)); border-color:var(--orange); color:#0a0a0a; box-shadow:0 10px 28px rgba(255,90,31,.35); }
  .c-dot { position:absolute; bottom:12%; left:50%; width:6px; height:6px; margin-left:-3px; border-radius:50%; background:var(--orange); }
  a.c-day.full .c-dot, .c-dot.full { background:var(--warn); }
  a.c-day.over .c-dot { background:#555; }
  a.c-day.mine .c-dot, .c-dot.mine { background:var(--ok); }
  a.c-day.on .c-dot { background:#0a0a0a; }
  .c-key { display:flex; gap:18px; flex-wrap:wrap; margin-top:16px; font-size:14px; color:var(--muted); }
  .c-key span { display:flex; align-items:center; gap:8px; }
  .c-key .c-dot { position:static; margin:0; }
  .c-dot.has { background:var(--orange); }

  .c-panel h2 { margin:4px 0 14px; font-size:30px; }
  .js .c-panel { display:none; }
  .js .c-panel.on { display:block; animation:cIn .45s cubic-bezier(.2,.7,.2,1); }
  .c-panel + .c-panel { margin-top:28px; }
  .js .c-panel + .c-panel { margin-top:0; }
  @keyframes cIn { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:none; } }
  .c-slot { margin-bottom:14px; transition:border-color .25s; }
  .c-slot:hover { border-color:rgba(255,90,31,.55); }
  .c-slot.mine { border-color:rgba(74,222,128,.45); background:linear-gradient(180deg,rgba(74,222,128,.06),transparent 70%), var(--surface); }
  .c-slot.over { opacity:.55; }
  .c-slot-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; }
  .c-time { font:800 34px/1 var(--display); }
  .c-time small { font-size:16px; margin-left:3px; color:var(--orange-hi); }
  .c-time .muted { font:500 15px/1 var(--body); }
  .c-name { margin-top:6px; font-weight:600; font-size:18px; }
  .c-desc { margin:8px 0 0; }
  .c-slot > .btn, .c-slot > details { margin-top:14px; }
  .c-booked { margin-top:14px; padding-top:12px; border-top:1px solid var(--line); }
  .c-booked form { margin-top:10px; }
  .c-book summary { list-style:none; }
  .c-book summary::-webkit-details-marker { display:none; }
  .c-book[open] summary { display:none; }
  .c-book-form { padding-top:4px; }
  .c-book-form label { margin-top:4px; }
  .c-step { display:flex; align-items:center; gap:10px; }
  .c-step input { width:76px; text-align:center; font:700 22px/1 var(--display); padding:10px 6px; }
  .c-step-btn { width:46px; height:46px; border-radius:50%; border:1px solid #3b3b3b; background:#151515; color:var(--text); font:600 22px/1 var(--body); cursor:pointer; transition:border-color .2s; }
  .c-step-btn:hover:not(:disabled) { border-color:var(--orange); }
  .c-step-btn:disabled { opacity:.3; cursor:default; }
  .c-cost { margin:16px 0 12px; font-weight:600; color:#ffdcca; }
  .c-note { margin:10px 0 0; font-size:14px; }
  .c-empty { text-align:center; padding:40px 24px; }
  .c-empty h2 { margin-top:0; }
</style>
@endpush

@push('scripts')
<script>
(function () {
  // pick a day in the calendar: show only that day's times
  var days = document.querySelectorAll('a.c-day[data-day]');
  function openDay(key, scroll) {
    days.forEach(function (d) { d.classList.toggle('on', d.dataset.day === key); });
    document.querySelectorAll('.c-panel').forEach(function (p) { p.classList.toggle('on', p.dataset.panel === key); });
    var panel = document.getElementById('day-' + key);
    if (scroll && panel && window.innerWidth <= 900) panel.scrollIntoView({ behavior:'smooth', block:'start' });
  }
  days.forEach(function (d) {
    d.addEventListener('click', function (e) { e.preventDefault(); openDay(d.dataset.day, true); history.replaceState(null, '', '#day-' + d.dataset.day); });
  });
  var hash = location.hash.replace('#day-', '');
  if (hash && document.getElementById('day-' + hash)) openDay(hash, false);

  // booking form: - / + buttons, friends' names only when bringing friends, and the sessions it will use
  document.querySelectorAll('[data-book]').forEach(function (form) {
    var seats = form.querySelector('[data-seats]'), cost = form.querySelector('[data-cost]'), friends = form.querySelector('[data-friends]');
    var minus = form.querySelector('[data-step="-1"]'), plus = form.querySelector('[data-step="1"]');
    function update() {
      var n = parseInt(seats.value, 10) || 1, max = parseInt(seats.max, 10) || 1;
      if (minus) minus.disabled = n <= 1;
      if (plus) plus.disabled = n >= max;
      if (friends) friends.hidden = n <= 1;
      cost.textContent = n === 1 ? cost.dataset.one : cost.dataset.many.replace(':count', n);
    }
    form.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () {
        var n = (parseInt(seats.value, 10) || 1) + parseInt(b.dataset.step, 10);
        seats.value = Math.min(Math.max(n, 1), parseInt(seats.max, 10) || 1);
        update();
      });
    });
    seats.addEventListener('input', update);
    update();
  });
})();
</script>
@endpush
