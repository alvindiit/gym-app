@extends('admin.layout')
@section('title', __('Admin') . ' - ' . $m->qr_token)
@section('admin')
@php $left = $m->sessions_total - $m->sessions_used; @endphp
@if($from === 'user')
  <p><a href="{{ route('admin.users.show', [$m->user_id, 'tab' => 'plans']) }}">&larr; {{ __('Back to :name', ['name' => $m->user_name]) }}</a></p>
@else
  <p><a href="{{ route('admin.scan.index') }}">&larr; {{ __('Scan another') }}</a></p>
@endif
<div class="scan-result">
<h1>{{ $m->user_name }}</h1>
<p class="muted">{{ $m->phone }} &middot; <a href="{{ route('admin.users.show', $m->user_id) }}">{{ __('Customer page') }}</a></p>

<div class="card scan-card">
  <dl>
    <dt>{{ __('Code') }}</dt><dd><strong class="scan-token">{{ $m->qr_token }}</strong></dd>
    <dt>{{ __('Plan') }}</dt><dd>{{ $m->plan_name }}</dd>
    <dt>{{ __('Order') }}</dt><dd><a href="{{ route('admin.orders.show', $m->order_id) }}">{{ $m->order_no }}</a></dd>
    <dt>{{ __('Expires') }}</dt><dd>{{ $m->expires_at ? \Illuminate\Support\Carbon::parse($m->expires_at)->format('d M Y') : __('no expiry') }}</dd>
  </dl>

  <div class="scan-left {{ $problem ? 'bad' : '' }}">
    <span class="scan-left-num">{{ $left }}</span>
    <span>{{ __('of :total sessions left', ['total' => $m->sessions_total]) }}</span>
  </div>

  @foreach($bookedToday as $b)
    <div class="alert info booked-today">
      <strong>&#9888; {{ __('Booked today: :class :start - :end', ['class' => $b->class_name,
        'start' => \Illuminate\Support\Carbon::parse($b->starts_at)->format('g:i A'), 'end' => \Illuminate\Support\Carbon::parse($b->ends_at)->format('g:i A')]) }}</strong><br>
      {{ trans_choice(':count person, :count session already used when booking.|:count people, :count sessions already used when booking.', $b->seats) }}
      @if($b->friend_names)<br><span class="muted">{{ __('Friends: :names', ['names' => $b->friend_names]) }}</span>@endif
      <br>{{ __('Do not use another session for this class.') }}
      <a href="{{ route('admin.classes.slot', $b->slot_id) }}">{{ __('See the class') }}</a>
    </div>
  @endforeach

  @if($problem)
    <div class="alert err">{{ $problem }}</div>
  @else
    @php
      // booked a class today: that session is already used, so ask before using another one
      $ask = $bookedToday->isEmpty() ? null : __('This customer already booked :classes today (session already used). Use another session anyway?', [
        'classes' => $bookedToday->map(fn ($b) => $b->class_name . ' ' . \Illuminate\Support\Carbon::parse($b->starts_at)->format('g:i A')
          . ' - ' . \Illuminate\Support\Carbon::parse($b->ends_at)->format('g:i A'))->implode(', '),
      ]);
    @endphp
    <form method="post" action="{{ route('admin.scan.use', $m->qr_token) }}" @if($ask) data-ask="{{ $ask }}" @endif
          onsubmit="if (this.dataset.ask && !confirm(this.dataset.ask)) return false; this.querySelector('button').disabled = true;">@csrf
      @if($from)<input type="hidden" name="from" value="{{ $from }}">@endif
      <button class="btn accent scan-use" type="submit">{{ __('Use 1 session') }}</button>
    </form>
  @endif
<details class="adjust-card" id="adjust" @if($errors->hasAny(['remark', 'amount']) || session('adjust_error')) open @endif>
  <summary>{{ __('Adjust sessions by hand') }}</summary>
  {{-- One positive number + a Deduct or Return button: no minus sign to forget. --}}
  <form method="post" action="{{ route('admin.memberships.adjust', $m->id) }}" style="text-align:left" id="adjust-form"
        data-left="{{ $left }}" data-used="{{ $m->sessions_used }}"
        data-deduct-one="{{ __('Deduct 1 session') }}" data-deduct-many="{{ __('Deduct :count sessions') }}"
        data-return-one="{{ __('Return 1 session') }}" data-return-many="{{ __('Return :count sessions') }}"
        data-preview="{{ __('Now: :now left → after deduct: :minus left / after return: :plus left') }}"
        data-ask-deduct="{{ __('Deduct :count from :name? :now → :after sessions left.', ['name' => $m->user_name]) }}"
        data-ask-return="{{ __('Return :count to :name? :now → :after sessions left.', ['name' => $m->user_name]) }}">@csrf
    @if($from)<input type="hidden" name="from" value="{{ $from }}">@endif
    <p class="muted" style="margin-top:4px">{{ __('For special cases, e.g. a friend joined without booking, a session was used by mistake, or the gym gives some back. Every change is saved with your name and the remark.') }}</p>
    <label for="amount">{{ __('How many sessions?') }}</label>
    <input id="amount" name="amount" type="number" required min="1" max="50" step="1" value="{{ old('amount', 1) }}" style="max-width:140px">
    <label for="remark">{{ __('Remark (required)') }}</label>
    <input id="remark" name="remark" type="text" required minlength="3" maxlength="200" value="{{ old('remark') }}" placeholder="{{ __('e.g. Came late, joined the 4pm class') }}">
    <p class="adjust-preview" id="adjust-preview"></p>
    <div class="actions" style="justify-content:center">
      <button class="btn light" type="submit" name="direction" value="deduct" id="adjust-deduct" @disabled($left <= 0)>&minus; <span>{{ __('Deduct 1 session') }}</span></button>
      <button class="btn light" type="submit" name="direction" value="return" id="adjust-return" @disabled($m->sessions_used <= 0)>+ <span>{{ __('Return 1 session') }}</span></button>
    </div>
  </form>
</details>
</div>

{{-- classes booked and not over yet; sessions for these were already used when booking --}}
<div class="card pending-card">
  <h2>{{ __('Pending classes') }} <span class="muted">({{ $pending->count() }})</span></h2>
  @forelse($pending as $b)
    @php
      $ps = \Illuminate\Support\Carbon::parse($b->starts_at);
      $isToday = $ps->isToday();
      $now = $ps->isPast();   // started, not over yet
    @endphp
    <a class="pending-row {{ $isToday ? 'today' : '' }}" href="{{ route('admin.classes.slot', $b->slot_id) }}">
      <span class="pending-date"><b>{{ $ps->format('d') }}</b>{{ $ps->translatedFormat('M') }}</span>
      <span class="pending-info">
        <strong>{{ $b->class_name }}</strong>
        @if($now)<span class="badge paid">{{ __('Now') }}</span>@elseif($isToday)<span class="badge awaiting_verification">{{ __('Today') }}</span>@endif
        <br>{{ $ps->translatedFormat('l') }}, {{ $ps->format('g:i A') }} - {{ \Illuminate\Support\Carbon::parse($b->ends_at)->format('g:i A') }}
        @if($b->coach) &middot; {{ $b->coach }}@endif
        <br><span class="muted">{{ trans_choice(':count person|:count people', $b->seats) }}@if($b->friend_names) ({{ $b->friend_names }})@endif
          &middot; {{ $b->membership_id == $m->id ? __('this plan') : $b->plan_name }}</span>
      </span>
      <span class="pending-go" aria-hidden="true">&rarr;</span>
    </a>
  @empty
    <p class="muted" style="margin:0">{{ __('No pending classes.') }}</p>
  @endforelse
</div>

<script>
(function () {
  var f = document.getElementById('adjust-form');
  if (!f) return;
  // "± Adjust" on the customer page links here with #adjust: open the section and jump to it
  if (location.hash === '#adjust') { var box = document.getElementById('adjust'); box.open = true; box.scrollIntoView({ block:'center' }); document.getElementById('amount').focus(); }
  var amount = document.getElementById('amount'), preview = document.getElementById('adjust-preview');
  var left = +f.dataset.left, used = +f.dataset.used;
  var deduct = document.getElementById('adjust-deduct'), ret = document.getElementById('adjust-return');
  function n() { var v = parseInt(amount.value, 10); return v > 0 ? v : 1; }
  function word(kind, k) { return k === 1 ? f.dataset[kind + 'One'] : f.dataset[kind + 'Many'].replace(':count', k); }
  function update() {
    var k = n();
    deduct.querySelector('span').textContent = word('deduct', k);
    ret.querySelector('span').textContent = word('return', k);
    preview.textContent = f.dataset.preview.replace(':now', left).replace(':minus', Math.max(left - k, 0)).replace(':plus', left + Math.min(k, used));
  }
  amount.addEventListener('input', update);
  update();
  // ask before saving, with the exact result (runs only after the browser accepted the fields)
  f.addEventListener('submit', function (e) {
    var b = e.submitter, k = n();
    if (!b) return;
    var isDeduct = b.value === 'deduct', after = isDeduct ? left - k : left + k;
    var msg = f.dataset[isDeduct ? 'askDeduct' : 'askReturn'].replace(':count', k).replace(':now', left).replace(':after', after);
    if (!confirm(msg)) e.preventDefault();
  });
})();
</script>

<h2>{{ __('Recent changes') }}</h2>
@php
  $actionText = ['session_used' => __('1 session used'), 'session_adjusted' => __('Adjusted by hand'),
    'class_booked' => __('Class booked'), 'class_cancelled' => __('Class cancelled')];
@endphp
@forelse($recent as $a)
  <p class="muted" style="margin:4px 0">
    {{ \Illuminate\Support\Carbon::parse($a->created_at)->format('d M Y, H:i') }}
    &middot; <strong style="color:var(--text)">{{ $actionText[$a->action] ?? $a->action }}</strong>
    @if($a->action !== 'session_used') &middot; {{ $a->note }} @endif
    &middot; {{ __('by :name', ['name' => $a->admin_name ?? '-']) }}
  </p>
@empty
  <p class="muted">{{ __('No sessions used yet.') }}</p>
@endforelse
</div>
@endsection

@push('styles')
<style>
  /* everything except the back link sits in the middle of the page */
  .scan-result { text-align:center; }
  .scan-card { max-width:520px; margin:12px auto 0; }
  /* the label/value list stays left-aligned, but the list itself is centred */
  .scan-card dl { width:max-content; max-width:100%; margin:0 auto; text-align:left; }
  .scan-token { font-family:ui-monospace, Consolas, monospace; letter-spacing:.2em; }
  .scan-left { display:flex; justify-content:center; align-items:baseline; gap:10px; margin:18px 0; }
  .scan-left-num { font-size:3rem; font-weight:700; line-height:1; color:#4ade80; }
  .scan-left.bad .scan-left-num { color:#f87171; }
  .scan-use { width:100%; font-size:1.15rem; padding:16px; }
  .booked-today { text-align:left; border-color:var(--warn); background:rgba(255,176,32,.1); color:#ffe6b8; }
  .pending-card { max-width:520px; margin:16px auto 0; text-align:left; }
  .pending-card h2 { margin:0 0 12px; font-size:24px; }
  .pending-card h2 .muted { font:500 16px var(--body); }
  .pending-row { display:grid; grid-template-columns:auto 1fr auto; gap:14px; align-items:center; padding:10px 12px; margin-bottom:8px;
    border:1px solid var(--line); border-radius:10px; color:inherit; text-decoration:none; transition:border-color .2s; }
  .pending-row:hover { border-color:var(--orange); }
  .pending-row.today { border-color:rgba(255,176,32,.55); background:rgba(255,176,32,.06); }
  .pending-row .badge { margin-left:6px; font-size:12px; padding:2px 9px; }
  .pending-date { width:52px; text-align:center; padding:6px 0; border-radius:10px; background:#1d1d1d; font-size:12px; font-weight:700; text-transform:uppercase; color:var(--muted); }
  .pending-date b { display:block; font:800 24px/1 var(--display); color:var(--text); }
  .pending-row.today .pending-date { background:linear-gradient(150deg,var(--orange-hi),var(--orange)); color:#0a0a0a; }
  .pending-row.today .pending-date b { color:#0a0a0a; }
  .pending-go { color:var(--muted); }
  /* inside the session card, under "Use 1 session", split off by a thin line */
  .adjust-card { margin-top:18px; padding-top:14px; border-top:1px solid var(--line); text-align:left; }
  .adjust-card summary { cursor:pointer; font-weight:600; text-align:center; color:var(--muted); }
  .adjust-card summary:hover, .adjust-card[open] summary { color:var(--text); }
  .adjust-card[open] summary { margin-bottom:6px; }
  .adjust-preview { margin:14px 0 12px; text-align:center; font-weight:600; color:#ffdcca; }
</style>
@endpush
