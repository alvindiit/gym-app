@extends('admin.layout')
@section('title', __('Admin') . ' - ' . $class->name)
@section('admin')
<h1>{{ __('Edit class') }}</h1>
<p><a href="{{ route('admin.classes.index') }}">&larr; {{ __('Back to calendar') }}</a></p>

<form method="post" action="{{ route('admin.classes.class.update', $class->id) }}" class="card" style="max-width:640px;margin-top:16px">@csrf
  @php $shown = old('name') !== null ? (bool) old('is_active') : (bool) $class->is_active; @endphp
  <div class="card-head">
    <h2>{{ $class->name }}</h2>
    <label class="switch" title="{{ __('Can add new times') }}">
      <input type="checkbox" name="is_active" value="1" @checked($shown)>
      <span class="switch-track" aria-hidden="true"></span>
      <span class="switch-text"><span class="on-text">{{ __('Shown') }}</span><span class="off-text">{{ __('Hidden') }}</span></span>
    </label>
  </div>
  <label for="name">{{ __('Class name') }}</label>
  <input id="name" name="name" type="text" maxlength="120" required value="{{ old('name', $class->name) }}">
  <label for="coach">{{ __('Coach (optional)') }}</label>
  <input id="coach" name="coach" type="text" maxlength="120" value="{{ old('coach', $class->coach) }}">
  <label for="description">{{ __('Description (optional)') }}</label>
  <textarea id="description" name="description" rows="3" maxlength="1000">{{ old('description', $class->description) }}</textarea>
  <label for="default_capacity">{{ __('Usual class size (filled in when you add new times)') }}</label>
  <input id="default_capacity" name="default_capacity" type="number" min="1" max="500" step="1" required value="{{ old('default_capacity', $class->default_capacity) }}">
  <p class="muted">{{ __('Hidden: the class and all its times disappear from the customer calendar and cannot be booked. Bookings already made stay.') }}
    @if($upcoming) {{ trans_choice('It has :count upcoming time.|It has :count upcoming times.', $upcoming) }} @endif</p>
  <p style="margin-bottom:0"><button class="btn" type="submit">{{ __('Save class') }}</button></p>
</form>
@endsection
