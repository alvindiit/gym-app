{{-- Admin pages: menu in a column on the left, the page on the right (menu goes on top on phones). --}}
@extends('layout')
@section('content')
<div class="admin">
  <nav class="admin-side" aria-label="{{ __('Admin') }}">
    <p class="admin-side-title">{{ __('Admin') }}</p>
    <a href="{{ route('admin.scan.index') }}" class="{{ request()->routeIs('admin.scan.*') ? 'on' : '' }}">{{ __('Scan') }}</a>
    <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'on' : '' }}">{{ __('Orders') }}</a>
    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'on' : '' }}">{{ __('Customers') }}</a>
    <a href="{{ route('admin.plans.index') }}" class="{{ request()->routeIs('admin.plans.*') ? 'on' : '' }}">{{ __('Plans') }}</a>
    <a href="{{ route('admin.classes.index') }}" class="{{ request()->routeIs('admin.classes.*') ? 'on' : '' }}">{{ __('Classes') }}</a>
  </nav>
  <div class="admin-main">
    @yield('admin')
  </div>
</div>
@endsection
