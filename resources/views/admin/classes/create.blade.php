@extends('admin.layout')
@section('title', __('Admin') . ' - ' . __('Add class'))
@section('admin')
@php
  $oldStart = old('start', ['15:00']);
  $oldEnd = old('end', ['16:00']);
  $chosen = old('class_id', $classes->count() ? (string) $classes->first()->id : 'new');
  $firstCap = $classes->count() ? $classes->first()->default_capacity : 10;
@endphp
<h1>{{ __('Add class') }}</h1>
<p><a href="{{ route('admin.classes.index', ['month' => $date->format('Y-m')]) }}">&larr; {{ __('Back to calendar') }}</a></p>

<form method="post" action="{{ route('admin.classes.store') }}" class="two" style="margin-top:16px" id="class-form">@csrf
  <div class="card">
    <h2 style="margin-top:0">{{ __('When') }}</h2>
    <label for="date">{{ __('Date') }}</label>
    <input id="date" name="date" type="date" required min="{{ now()->format('Y-m-d') }}" value="{{ old('date', $date->format('Y-m-d')) }}">
    <p class="muted" id="date-long" style="margin:6px 0 0"></p>

    <label>{{ __('Times') }}</label>
    <div id="times">
      @foreach($oldStart as $i => $start)
        <div class="time-row">
          <input type="time" name="start[]" required value="{{ $start }}" aria-label="{{ __('Start time') }}">
          <span class="muted">{{ __('to') }}</span>
          <input type="time" name="end[]" required value="{{ $oldEnd[$i] ?? '' }}" aria-label="{{ __('End time') }}">
          <button type="button" class="btn sm light time-del" aria-label="{{ __('Remove this time') }}">&times;</button>
        </div>
      @endforeach
    </div>
    <p><button type="button" class="btn sm light" id="time-add">+ {{ __('Add another time') }}</button></p>
    <p class="muted" style="margin:0">{{ __('Each time is booked on its own, e.g. 3-4pm, 4-5pm and 5-6pm are 3 classes.') }}</p>

    <div class="planned" id="planned" hidden>
      <h3>{{ __('Already on this date') }}</h3>
      <ul id="planned-list"></ul>
    </div>
  </div>

  <div class="card">
    <h2 style="margin-top:0">{{ __('Class') }}</h2>
    <label for="class_id">{{ __('Which class') }}</label>
    <select id="class_id" name="class_id" required>
      @foreach($classes as $c)
        <option value="{{ $c->id }}" data-capacity="{{ $c->default_capacity }}" @selected($chosen === (string) $c->id)>{{ $c->name }}@if($c->coach) ({{ $c->coach }})@endif</option>
      @endforeach
      <option value="new" @selected($chosen === 'new')>+ {{ __('New class...') }}</option>
    </select>

    <div id="new-class" @if($chosen !== 'new') hidden @endif>
      <label for="name">{{ __('Class name') }}</label>
      <input id="name" name="name" type="text" maxlength="120" value="{{ old('name') }}" placeholder="{{ __('e.g. HIIT') }}">
      <label for="coach">{{ __('Coach (optional)') }}</label>
      <input id="coach" name="coach" type="text" maxlength="120" value="{{ old('coach') }}">
      <label for="description">{{ __('Description (optional)') }}</label>
      <textarea id="description" name="description" rows="3" maxlength="1000">{{ old('description') }}</textarea>
    </div>

    <label for="capacity">{{ __('Class size (most people per time)') }}</label>
    <input id="capacity" name="capacity" type="number" min="1" max="500" step="1" required value="{{ old('capacity', $firstCap) }}">
    <p class="muted" style="margin:6px 0 0">{{ __('When this many seats are booked, customers see "Full" until someone cancels.') }}</p>
  </div>

  <div class="form-actions">
    <button class="btn" type="submit">{{ __('Add class') }}</button>
  </div>
</form>

<template id="time-tpl">
  <div class="time-row">
    <input type="time" name="start[]" required aria-label="{{ __('Start time') }}">
    <span class="muted">{{ __('to') }}</span>
    <input type="time" name="end[]" required aria-label="{{ __('End time') }}">
    <button type="button" class="btn sm light time-del" aria-label="{{ __('Remove this time') }}">&times;</button>
  </div>
</template>
@endsection

@push('styles')
<style>
  select, input[type=time] { width:100%; padding:12px 14px; border:1px solid #333; border-radius:10px; font:inherit; color:var(--text); background:#0e0e0e; color-scheme:dark; }
  select:focus, input[type=time]:focus { outline:none; border-color:var(--orange); box-shadow:0 0 0 3px rgba(255,90,31,.25); }
  .time-row { display:grid; grid-template-columns:1fr auto 1fr auto; gap:10px; align-items:center; margin-bottom:10px; }
  .time-row .time-del { padding:9px 13px; }
  .time-row:only-child .time-del { visibility:hidden; }
  .planned { margin-top:18px; padding:14px 16px; border:1px dashed #3b3b3b; border-radius:10px; }
  .planned h3 { margin:0 0 6px; font:700 18px/1.2 var(--display); }
  .planned ul { margin:0; padding-left:18px; color:#dcdcd8; }
</style>
@endpush

@push('scripts')
<script>
(function () {
  var planned = {!! json_encode($plannedByDay, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
  var dateEl = document.getElementById('date'), longEl = document.getElementById('date-long');
  var box = document.getElementById('planned'), list = document.getElementById('planned-list');
  var locale = document.documentElement.lang || 'en';

  // the chosen date in words, and the classes already on that date
  function showDate() {
    var v = dateEl.value;
    longEl.textContent = v ? new Date(v + 'T00:00:00').toLocaleDateString(locale, { weekday:'long', day:'numeric', month:'long', year:'numeric' }) : '';
    var day = planned[v] || [];
    list.innerHTML = '';
    day.forEach(function (s) { var li = document.createElement('li'); li.textContent = s.time + ' · ' + s.name; list.appendChild(li); });
    box.hidden = !day.length;
  }
  dateEl.addEventListener('change', showDate);
  dateEl.addEventListener('input', showDate);
  showDate();

  // new class: show its name/coach fields; existing class: fill in its usual size
  var sel = document.getElementById('class_id'), fresh = document.getElementById('new-class'), cap = document.getElementById('capacity');
  var nameEl = document.getElementById('name');
  function onClass() {
    var isNew = sel.value === 'new';
    fresh.hidden = !isNew;
    nameEl.required = isNew;
    var opt = sel.options[sel.selectedIndex];
    if (!isNew && opt.dataset.capacity) cap.value = opt.dataset.capacity;
  }
  sel.addEventListener('change', onClass);
  nameEl.required = sel.value === 'new';

  // times: "+ Add another time" starts where the last one ends, and lasts as long
  var times = document.getElementById('times'), tpl = document.getElementById('time-tpl');
  function mins(t) { var p = (t || '').split(':'); return p.length === 2 ? (+p[0]) * 60 + (+p[1]) : null; }
  function hhmm(m) { m = Math.min(Math.max(m, 0), 23 * 60 + 59); return String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0'); }
  document.getElementById('time-add').addEventListener('click', function () {
    var rows = times.querySelectorAll('.time-row'), last = rows[rows.length - 1];
    var row = tpl.content.firstElementChild.cloneNode(true);
    if (last) {
      var s = mins(last.querySelector('[name="start[]"]').value), e = mins(last.querySelector('[name="end[]"]').value);
      if (s !== null && e !== null && e > s) {
        row.querySelector('[name="start[]"]').value = hhmm(e);
        row.querySelector('[name="end[]"]').value = hhmm(e + (e - s));
      }
    }
    times.appendChild(row);
    row.querySelector('input').focus();
  });
  times.addEventListener('click', function (ev) {
    var del = ev.target.closest('.time-del');
    if (del && times.querySelectorAll('.time-row').length > 1) del.closest('.time-row').remove();
  });
})();
</script>
@endpush
