<div class="tabs" style="margin-bottom:6px">
  <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'on' : '' }}">{{ __('Orders') }}</a>
  <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'on' : '' }}">{{ __('Customers') }}</a>
</div>
