{{-- A customer's class bookings, used twice on the customer page (upcoming, then past and cancelled). Needs $rows and $empty. --}}
@php
  $bookingText = ['booked' => __('Booked'), 'cancelled' => __('Cancelled by customer'), 'slot_cancelled' => __('Cancelled by the gym')];
  $bookingBadge = ['booked' => 'paid', 'cancelled' => 'cancelled', 'slot_cancelled' => 'cancelled'];
@endphp
<div class="scroll"><table>
  <tr><th>{{ __('Date') }}</th><th>{{ __('Class') }}</th><th>{{ __('People') }}</th><th>{{ __('Booked') }}</th><th>{{ __('Status') }}</th><th></th></tr>
  @forelse($rows as $b)
    @php
      $start = \Illuminate\Support\Carbon::parse($b->starts_at);
      $over = $b->status === 'booked' && \Illuminate\Support\Carbon::parse($b->ends_at)->isPast();
    @endphp
    <tr>
      <td><strong>{{ $start->translatedFormat('D d M Y') }}</strong><br><span class="muted">{{ $start->format('g:i A') }} - {{ \Illuminate\Support\Carbon::parse($b->ends_at)->format('g:i A') }}</span></td>
      <td>{{ $b->class_name }}@if($b->coach)<br><span class="muted">{{ $b->coach }}</span>@endif</td>
      <td><strong>{{ $b->seats }}</strong>@if($b->friend_names)<br><span class="muted">{{ $b->friend_names }}</span>@endif</td>
      <td>{{ \Illuminate\Support\Carbon::parse($b->created_at)->format('d M Y, g:i A') }}</td>
      <td>
        @if($over)<span class="badge">{{ __('Done') }}</span>
        @else<span class="badge {{ $bookingBadge[$b->status] ?? '' }}">{{ $bookingText[$b->status] ?? $b->status }}</span>@endif
        @if($b->cancelled_at)<br><span class="muted" style="font-size:.85em">{{ \Illuminate\Support\Carbon::parse($b->cancelled_at)->format('d M Y, g:i A') }}@if($b->cancelled_by_name) &middot; {{ $b->cancelled_by_name }}@endif</span>@endif
      </td>
      <td><a class="btn sm light" href="{{ route('admin.classes.slot', $b->slot_id) }}">{{ __('Open class') }}</a></td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">{{ $empty }}</td></tr>
  @endforelse
</table></div>
