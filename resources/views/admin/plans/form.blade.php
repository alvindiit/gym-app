@extends('admin.layout')
@section('title', __('Admin') . ' - ' . ($plan ? $plan->name : __('Add a plan')))
@section('admin')
@php
  $money = fn ($sen) => $sen === null ? '' : rtrim(rtrim(number_format($sen / 100, 2, '.', ''), '0'), '.');
@endphp
<h1>{{ $plan ? __('Edit plan') : __('Add a plan') }}</h1>
<p><a href="{{ route('admin.plans.index') }}">&larr; {{ __('All plans') }}</a></p>

@if($openOrders > 0)
  <div class="alert info">{{ trans_choice(':count order for this plan is still open (waiting for payment, waiting for you to check the receipt, or receipt rejected and the customer can upload a new one). If it is confirmed later, the customer gets the sessions and validity saved here.|:count orders for this plan are still open (waiting for payment, waiting for you to check the receipt, or receipt rejected and the customer can upload a new one). If they are confirmed later, customers get the sessions and validity saved here.', $openOrders) }}</div>
@endif

<form method="post" action="{{ $plan ? route('admin.plans.update', $plan->id) : route('admin.plans.store') }}" class="two" style="margin-top:16px">@csrf
  <div class="card">
    {{-- After a refused save, keep what the admin chose (an unticked box sends nothing, so check another field to know the form was sent). --}}
    @php $shown = old('name') !== null ? (bool) old('is_active') : (bool) ($plan->is_active ?? 1); @endphp
    <div class="card-head">
      <h2>{{ __('Plan details') }}</h2>
      <label class="switch" title="{{ __('Show on website') }}">
        <input type="checkbox" name="is_active" value="1" @checked($shown)>
        <span class="switch-track" aria-hidden="true"></span>
        <span class="switch-text"><span class="on-text">{{ __('Shown on website') }}</span><span class="off-text">{{ __('Hidden from website') }}</span></span>
      </label>
    </div>
    <label for="name">{{ __('Name') }}</label>
    <input id="name" name="name" type="text" maxlength="120" required value="{{ old('name', $plan->name ?? '') }}" placeholder="{{ __('e.g. Early Bird Package') }}">

    <label for="description">{{ __('Description (optional)') }}</label>
    <textarea id="description" name="description" rows="3" maxlength="1000">{{ old('description', $plan->description ?? '') }}</textarea>

    <label for="sessions">{{ __('Sessions') }}</label>
    <input id="sessions" name="sessions" type="number" min="1" max="1000" step="1" required value="{{ old('sessions', $plan->sessions ?? '') }}">

    <label for="valid_days">{{ __('Valid for (days after payment is confirmed)') }}</label>
    <input id="valid_days" name="valid_days" type="number" min="1" max="3650" step="1" value="{{ old('valid_days', $plan->valid_days ?? '') }}" placeholder="{{ __('Leave empty for no expiry') }}">

    {{-- Sharing: off = only the owner; on = up to "total person" people, the owner included (each person uses 1 session).
         The database keeps the number of friends (max_share = total person - 1). --}}
    @php
      $shareNow = (int) ($plan->max_share ?? 0);
      $shareOn = old('name') !== null ? (bool) old('can_share') : $shareNow > 0;
      $shareCount = old('total_person', $shareNow > 0 ? $shareNow + 1 : 2);
    @endphp
    <div class="share-box">
      <label class="switch" style="margin-top:18px">
        <input type="checkbox" name="can_share" value="1" id="can_share" @checked($shareOn)>
        <span class="switch-track" aria-hidden="true"></span>
        <span class="switch-text" style="font-size:16px;font-weight:600"><span class="on-text">{{ __('Can bring friends') }}</span><span class="off-text">{{ __('Only the owner (no friends)') }}</span></span>
      </label>
      <div id="share-more" @unless($shareOn) hidden @endunless>
        <label for="total_person">{{ __('Total person') }}</label>
        <input id="total_person" name="total_person" type="number" min="2" max="21" step="1" value="{{ $shareCount }}">
        <p class="muted" style="margin:6px 0 0">{{ __('When booking a class, the customer chooses how many people are coming (themselves + friends). Each person uses 1 session.') }}</p>
      </div>
    </div>
    <script>
      (function () {
        var on = document.getElementById('can_share'), more = document.getElementById('share-more'), n = document.getElementById('total_person');
        function sync() { more.hidden = !on.checked; n.required = on.checked; }
        on.addEventListener('change', sync); sync();
      })();
    </script>

    <label for="sort_order">{{ __('Position on the website (smaller number shows first)') }}</label>
    <input id="sort_order" name="sort_order" type="number" min="-1000" max="1000" step="1" value="{{ old('sort_order', $plan->sort_order ?? 0) }}">
  </div>

  <div class="card">
    <h2 style="margin-top:0">{{ __('Price') }}</h2>
    <label for="price">{{ __('Price (RM)') }}</label>
    <input id="price" name="price" type="number" min="0" max="100000" step="0.01" required value="{{ old('price', $money($plan->price_sen ?? null)) }}" placeholder="50">
    <p class="muted">{{ __('For a promotion, add a new plan (e.g. "Early Bird Package") with its own price, instead of changing this one.') }}</p>

    <h2>{{ __('Selling period (optional)') }}</h2>
    @if($saleReady)
      <p class="muted" style="margin-top:0">{{ __('The plan only shows on the website, and can only be bought, from the start date to the stop date (both days included). Leave empty for no limit.') }}</p>
      <label for="sell_from">{{ __('Start selling on') }}</label>
      <input id="sell_from" name="sell_from" type="date" value="{{ old('sell_from', $plan->sell_from ?? '') }}">
      <label for="sell_until">{{ __('Stop selling after') }}</label>
      <input id="sell_until" name="sell_until" type="date" value="{{ old('sell_until', $plan->sell_until ?? '') }}">
      <p><button class="btn sm light" type="button" id="clear-dates">{{ __('Clear dates') }}</button></p>
      <script>
        document.getElementById('clear-dates').addEventListener('click', function () {
          // A half-cleared date (e.g. only the day deleted) is not reset by value = '', so rebuild each field.
          ['sell_from', 'sell_until'].forEach(function (id) { var d = document.getElementById(id); d.type = 'text'; d.value = ''; d.type = 'date'; });
        });
      </script>
    @else
      <p class="muted" style="margin-top:0">{{ __('Selling dates are switched off until the database update database/sql/006_plan_selling_period.sql has been run.') }}</p>
    @endif
  </div>

  <div class="form-actions">
    <button class="btn" type="submit">{{ $plan ? __('Save plan') : __('Add plan') }}</button>
    <p class="muted">{{ \App\Support\OrderTerms::ready()
        ? __('Changes apply to new orders only. Orders already placed keep their price, sessions and validity.')
        : __('Orders already placed keep the price they were placed at.') }}</p>
  </div>
</form>
@endsection
