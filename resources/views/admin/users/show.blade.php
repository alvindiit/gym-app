@extends('admin.layout')
@section('title', __('Admin') . ' - ' . $user->name)
@section('admin')
{{--
  One customer: a summary card at the top (always shown), then tabs, one at a time (?tab=...).
  Overview = details and what needs doing · Plans & sessions · Classes · Orders · Settings (verify, block, admin access).
--}}
@php
  use Illuminate\Support\Carbon;
  $badge = ['active' => ['paid', 'Active'], 'unverified' => ['awaiting_verification', 'Unverified'], 'blocked' => ['cancelled', 'Blocked']];
  $tabUrl = fn ($t) => route('admin.users.show', $t === 'overview' ? [$user->id] : [$user->id, 'tab' => $t]);
  $tabs = ['overview' => __('Overview'), 'plans' => __('Plans & sessions'), 'classes' => __('Classes'), 'orders' => __('Orders'), 'settings' => __('Settings')];
  $orderStatus = fn ($o) => __($o->status === 'rejected' ? 'Receipt rejected' : ucfirst(str_replace('_', ' ', $o->status)));
  $actionText = ['session_used' => __('1 session used'), 'session_adjusted' => __('Adjusted by hand'),
    'class_booked' => __('Class booked'), 'class_cancelled' => __('Class cancelled')];
  $bookingText = ['cancelled' => __('Cancelled by customer'), 'slot_cancelled' => __('Cancelled by the gym')];
  $activePlans = $memberships->where('usable', true);
@endphp
<p><a href="{{ route('admin.users.index') }}">&larr; {{ __('All customers') }}</a></p>
@include('partials.qr')

{{-- ===== summary: always visible ===== --}}
<div class="card cu-head">
  <div class="cu-who">
    <h1>{{ $user->name }}
      <span class="badge {{ $badge[$user->status][0] ?? '' }}">{{ __($badge[$user->status][1] ?? ucfirst($user->status)) }}</span>
      @if($user->role === 'admin')<span class="badge paid">{{ __('Admin') }}</span>@endif
    </h1>
    <p class="muted">
      <a href="tel:{{ preg_replace('/[^0-9+]/', '', $user->phone) }}">{{ $user->phone }}</a> &middot;
      <a href="mailto:{{ $user->email }}">{{ $user->email }}</a>
      @if($user->email_verified_at) <span class="cu-ok" title="{{ __('Email verified') }}">&check;</span>@endif
      &middot; {{ __('Joined :date', ['date' => Carbon::parse($user->created_at)->format('d M Y')]) }}
    </p>
  </div>
  <div class="cu-stats">
    <a class="cu-stat" href="{{ $tabUrl('plans') }}"><b>{{ $summary['sessions_left'] }}</b><span>{{ __('sessions left') }}</span></a>
    <a class="cu-stat" href="{{ $tabUrl('classes') }}"><b>{{ $summary['upcoming'] }}</b><span>{{ __('upcoming classes') }}</span></a>
    <a class="cu-stat {{ $summary['to_confirm'] ? 'hot' : '' }}" href="{{ $tabUrl('orders') }}"><b>{{ $summary['to_confirm'] }}</b><span>{{ __('orders to confirm') }}</span></a>
  </div>
</div>

<nav class="tabs cu-tabs" aria-label="{{ __('Customer sections') }}">
  @foreach($tabs as $key => $label)
    <a href="{{ $tabUrl($key) }}" class="{{ $tab === $key ? 'on' : '' }}" @if($tab === $key) aria-current="page" @endif>
      {{ $label }}
      @if($key === 'orders' && $summary['to_confirm'])<span class="cu-dot" aria-label="{{ __('needs action') }}"></span>@endif
    </a>
  @endforeach
</nav>

{{-- ===== Overview ===== --}}
@if($tab === 'overview')
  @php $waiting = $orders->where('status', 'awaiting_verification'); @endphp
  @if($waiting->count() || $user->status === 'unverified')
    <div class="card cu-todo">
      <h2>{{ __('Needs your attention') }}</h2>
      @foreach($waiting as $o)
        <p>&#9679; {{ __('Order :no (:plan) is waiting for you to check the receipt.', ['no' => $o->order_no, 'plan' => $o->plan_name]) }}
          <a class="btn sm" href="{{ route('admin.orders.show', $o->id) }}">{{ __('Check receipt') }}</a></p>
      @endforeach
      @if($user->status === 'unverified')
        <p>&#9679; {{ __('Email not verified yet.') }} <a href="{{ $tabUrl('settings') }}">{{ __('Settings') }}</a></p>
      @endif
    </div>
  @endif

  <div class="cu-grid">
    <div class="card">
      <h2>{{ __('Details') }}</h2>
      <dl>
        <dt>{{ __('Phone') }}</dt><dd>{{ $user->phone }}</dd>
        <dt>{{ __('Email') }}</dt><dd>{{ $user->email }}</dd>
        <dt>{{ __('Email verified') }}</dt><dd>{{ $user->email_verified_at ? Carbon::parse($user->email_verified_at)->format('d M Y, g:i A') : __('No') }}</dd>
        <dt>{{ __('Status') }}</dt><dd>{{ __($badge[$user->status][1] ?? ucfirst($user->status)) }}</dd>
        <dt>{{ __('Joined') }}</dt><dd>{{ Carbon::parse($user->created_at)->format('d M Y, g:i A') }}</dd>
      </dl>
    </div>

    <div class="card">
      <h2>{{ __('Active plans') }}</h2>
      @forelse($activePlans as $m)
        <a class="cu-mini" href="{{ $tabUrl('plans') }}">
          <strong>{{ $m->plan_name }}</strong>
          <span>{{ __(':left of :total sessions left', ['left' => $m->left, 'total' => $m->sessions_total]) }}</span>
          <span class="muted">{{ $m->expires_at ? __('expires :date', ['date' => Carbon::parse($m->expires_at)->format('d M Y')]) : __('no expiry') }}</span>
        </a>
      @empty
        <p class="muted">{{ __('No active plan.') }}</p>
      @endforelse

      <h2>{{ __('Next class') }}</h2>
      @if($next = $upcoming->first())
        <p style="margin:0"><strong>{{ $next->class_name }}</strong> &middot; {{ Carbon::parse($next->starts_at)->translatedFormat('D d M, g:i A') }}
          &middot; {{ trans_choice(':count person|:count people', $next->seats) }}
          <a href="{{ route('admin.classes.slot', $next->slot_id) }}">{{ __('Open class') }}</a></p>
      @else
        <p class="muted" style="margin:0">{{ __('No upcoming classes.') }}</p>
      @endif
    </div>
  </div>
@endif

{{-- ===== Plans & sessions ===== --}}
@if($tab === 'plans')
  @forelse($memberships as $m)
    <div class="card cu-plan {{ $m->usable ? '' : 'off' }}">
      <div class="cu-plan-info">
        <strong class="cu-plan-name">{{ $m->plan_name }}</strong>
        <div class="cu-plan-left"><b>{{ $m->left }}</b> <span class="muted">{{ __('of :total sessions left', ['total' => $m->sessions_total]) }}</span></div>
        <span class="muted">{{ __('Starts :date', ['date' => Carbon::parse($m->starts_at)->format('d M Y')]) }}
          &middot; {{ $m->expires_at ? __('expires :date', ['date' => Carbon::parse($m->expires_at)->format('d M Y')]) : __('no expiry') }}
          @if($m->max_share > 0) &middot; {{ __('Total person') }}: {{ $m->max_share + 1 }} @endif</span>
        <div class="actions" style="margin-top:12px">
          @if($m->left <= 0)<span class="badge cancelled">{{ __('All sessions used.') }}</span>
          @elseif($m->expired)<span class="badge cancelled">{{ __('This plan has expired.') }}</span>@endif
          @if($m->qr_token)
            @if($m->usable)<a class="btn sm" href="{{ route('admin.scan.show', [$m->qr_token, 'from' => 'user']) }}">{{ __('Use session') }}</a>@endif
            <a class="btn sm light" href="{{ route('admin.scan.show', [$m->qr_token, 'from' => 'user']) }}#adjust">&plusmn; {{ __('Adjust') }}</a>
          @endif
        </div>
      </div>
      @if($m->qr_token)
        <div class="cu-plan-qr">
          <div class="qr-box plan-qr" data-qr="{{ url('/admin/scan/' . $m->qr_token) }}"></div>
          <div class="cu-code">{{ $m->qr_token }}</div>
        </div>
      @endif
    </div>
  @empty
    <p class="muted">{{ __('No plan yet.') }}</p>
  @endforelse

  <div class="cu-sub">
    <h2>{{ __('Recent changes') }}</h2>
    <a class="btn sm light" href="{{ route('admin.scan.history', ['user' => $user->id]) }}">{{ __('Full session history') }}</a>
  </div>
  <div class="scroll"><table>
    <tr><th>{{ __('Time') }}</th><th>{{ __('What') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Sessions left') }}</th><th>{{ __('By') }}</th></tr>
    @forelse($activity as $a)
      <tr>
        <td>{{ Carbon::parse($a->created_at)->format('d M Y, H:i') }}</td>
        <td>{{ $actionText[$a->action] ?? $a->action }}@if($a->action !== 'session_used')<br><span class="muted" style="font-size:.85em">{{ preg_replace('/\.? ?Sessions left: \d+\.?/', '', (string) $a->note) }}</span>@endif</td>
        <td>{{ $a->plan_name }}</td>
        <td>{{ preg_match('/Sessions left: (\d+)/', (string) $a->note, $n) ? $n[1] : '-' }}</td>
        <td>{{ $a->staff_name ?? '-' }}</td>
      </tr>
    @empty
      <tr><td colspan="5" class="muted">{{ __('No sessions used yet.') }}</td></tr>
    @endforelse
  </table></div>
@endif

{{-- ===== Classes ===== --}}
@if($tab === 'classes')
  <h2 style="margin-top:0">{{ __('Upcoming') }}</h2>
  @include('admin.users.bookings', ['rows' => $upcoming, 'empty' => __('No upcoming classes.')])
  <h2>{{ __('Past and cancelled classes') }}</h2>
  @include('admin.users.bookings', ['rows' => $pastBookings, 'empty' => __('No past classes.')])
@endif

{{-- ===== Orders ===== --}}
@if($tab === 'orders')
  <div class="scroll"><table>
    <tr><th>{{ __('Order') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Created') }}</th><th></th></tr>
    @forelse($orders as $o)
      <tr>
        <td>{{ $o->order_no }}</td>
        <td>{{ $o->plan_name }}</td>
        <td>RM {{ number_format($o->amount_sen / 100, 2) }}</td>
        <td><span class="badge {{ $o->status }}">{{ $orderStatus($o) }}</span></td>
        <td>{{ Carbon::parse($o->created_at)->format('d M Y, g:i A') }}</td>
        <td><a class="btn sm {{ $o->status === 'awaiting_verification' ? '' : 'light' }}" href="{{ route('admin.orders.show', $o->id) }}">{{ $o->status === 'awaiting_verification' ? __('Check receipt') : __('Open') }}</a></td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">{{ __('No orders yet.') }}</td></tr>
    @endforelse
  </table></div>
@endif

{{-- ===== Settings: rare and risky actions ===== --}}
@if($tab === 'settings')
  @php $isOwner = in_array(strtolower($user->email), config('admin.protected_emails'), true); @endphp
  <div class="cu-grid">
    <div class="card">
      <h2>{{ __('Account') }}</h2>
      <dl>
        <dt>{{ __('Status') }}</dt><dd><span class="badge {{ $badge[$user->status][0] ?? '' }}">{{ __($badge[$user->status][1] ?? ucfirst($user->status)) }}</span></dd>
        <dt>{{ __('Email verified') }}</dt><dd>{{ $user->email_verified_at ? Carbon::parse($user->email_verified_at)->format('d M Y, g:i A') : __('No') }}</dd>
        <dt>{{ __('Role') }}</dt><dd>{{ $user->role }}</dd>
      </dl>
      <div class="actions" style="margin-top:16px">
        @if(!$user->email_verified_at && $user->status !== 'blocked')
          <form method="post" action="{{ route('admin.users.verify', $user->id) }}" onsubmit="return confirm('{{ __('Mark this email as verified?') }}');">@csrf
            <button class="btn sm" type="submit">{{ __('Mark email verified') }}</button></form>
        @endif
        @if($user->role === 'customer' && $user->status === 'blocked')
          <form method="post" action="{{ route('admin.users.unblock', $user->id) }}">@csrf
            <button class="btn sm light" type="submit">{{ __('Unblock') }}</button></form>
        @elseif($user->role === 'customer')
          <form method="post" action="{{ route('admin.users.block', $user->id) }}" onsubmit="return confirm('{{ __('Block this customer? They will not be able to log in.') }}');">@csrf
            <button class="btn sm bad" type="submit">{{ __('Block customer') }}</button></form>
        @endif
      </div>
    </div>

    @if($user->id !== auth()->id())
    <div class="card">
      <h2>{{ __('Admin access') }}</h2>
      @if($user->role === 'admin' && $isOwner)
        <p class="muted" style="margin:0">{{ __('This is the owner admin account. It is protected and cannot be removed.') }}</p>
      @elseif($user->role === 'admin')
        <p class="muted" style="margin-top:0">{{ __('This person can see all orders and customers, and confirm payments.') }}</p>
        <form method="post" action="{{ route('admin.users.removeAdmin', $user->id) }}" onsubmit="return confirm('{{ __('Remove admin access for :name?', ['name' => $user->name]) }}');">@csrf
          <label for="pw">{{ __('Your password (to confirm)') }}</label>
          <input id="pw" name="password" type="password" required autocomplete="current-password">
          <p><button class="btn light" type="submit">{{ __('Remove admin access') }}</button></p>
        </form>
      @elseif($user->email_verified_at && $user->status === 'active')
        <p class="muted" style="margin-top:0">{{ __('An admin can see all orders and customers, and confirm payments. Only give this to people you trust.') }}</p>
        <form method="post" action="{{ route('admin.users.makeAdmin', $user->id) }}" onsubmit="return confirm('{{ __('Make :name an admin?', ['name' => $user->name]) }}');">@csrf
          <label for="pw">{{ __('Your password (to confirm)') }}</label>
          <input id="pw" name="password" type="password" required autocomplete="current-password">
          <p><button class="btn" type="submit">{{ __('Make admin') }}</button></p>
        </form>
      @else
        <p class="muted" style="margin:0">{{ __('Only customers with a verified email can become admin.') }}</p>
      @endif
    </div>
    @endif
  </div>
@endif
@endsection

@push('styles')
<style>
  .cu-head { display:flex; justify-content:space-between; align-items:center; gap:24px; flex-wrap:wrap; margin-top:8px; }
  .cu-who h1 { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin:0 0 6px; font-size:40px; }
  .cu-who h1 .badge { font:600 13px/1.4 var(--body); }
  .cu-who p { margin:0; }
  .cu-ok { color:var(--ok); font-weight:700; }
  .cu-stats { display:flex; gap:10px; flex-wrap:wrap; }
  .cu-stat { min-width:118px; padding:12px 16px; border:1px solid var(--line); border-radius:12px; background:#0f0f0f; text-decoration:none; color:var(--muted);
    display:flex; flex-direction:column; gap:2px; transition:border-color .2s; }
  .cu-stat:hover { border-color:var(--orange); color:var(--muted); }
  .cu-stat b { font:800 34px/1 var(--display); color:var(--text); }
  .cu-stat span { font-size:13px; }
  .cu-stat.hot { border-color:rgba(255,176,32,.6); background:rgba(255,176,32,.08); }
  .cu-stat.hot b { color:var(--warn); }
  .cu-tabs { margin:20px 0 18px; }
  .cu-tabs a { position:relative; }
  .cu-dot { display:inline-block; width:8px; height:8px; margin-left:6px; border-radius:50%; background:var(--warn); vertical-align:middle; }
  .cu-tabs a.on .cu-dot { background:#0a0a0a; }
  .cu-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:18px; align-items:start; }
  .cu-grid .card h2, .cu-todo h2 { margin:0 0 12px; }
  .cu-grid .card h2 + * { margin-top:0; }
  .cu-grid .card dl + h2, .cu-grid .card .cu-mini + h2, .cu-grid .card p + h2 { margin-top:22px; }
  .cu-todo { margin-bottom:18px; border-color:rgba(255,176,32,.5); background:rgba(255,176,32,.06); }
  .cu-todo p { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin:6px 0; }
  .cu-mini { display:flex; flex-direction:column; gap:2px; padding:10px 14px; margin-bottom:8px; border-radius:10px; border:1px solid var(--line);
    color:inherit; text-decoration:none; transition:border-color .2s; }
  .cu-mini:hover { border-color:var(--orange); }
  .cu-plan { display:flex; justify-content:space-between; align-items:center; gap:18px; margin-bottom:14px; max-width:760px; }
  .cu-plan.off { opacity:.6; }
  .cu-plan-name { font-size:19px; }
  .cu-plan-left { margin:4px 0; }
  .cu-plan-left b { font:800 34px/1 var(--display); color:var(--ok); }
  .cu-plan.off .cu-plan-left b { color:var(--bad); }
  .cu-plan-qr { text-align:center; flex:none; }
  .qr-box.plan-qr { width:96px; height:96px; padding:5px; border-radius:6px; }
  .cu-code { font-family:ui-monospace, Consolas, monospace; font-weight:700; letter-spacing:.2em; margin-top:6px; }
  .cu-sub { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-top:26px; }
  .cu-sub h2 { margin:0 0 12px; }
  @media (max-width:640px) {
    .cu-who h1 { font-size:32px; }
    .cu-stats { width:100%; }
    .cu-stat { flex:1; min-width:0; }
    .cu-plan { flex-direction:column-reverse; align-items:flex-start; }
  }
</style>
@endpush
