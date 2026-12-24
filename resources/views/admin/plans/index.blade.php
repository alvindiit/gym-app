@extends('admin.layout')
@section('title', __('Admin') . ' - ' . __('Plans'))
@section('admin')
<h1>{{ __('Plans') }}</h1>

@unless($saleReady)
  <div class="alert info">{{ __('Selling dates are switched off until the database update database/sql/006_plan_selling_period.sql has been run.') }}</div>
@endunless

<p><a class="btn" href="{{ route('admin.plans.create') }}">{{ __('Add a plan') }}</a></p>

<div class="scroll"><table>
  <tr><th>{{ __('Plan') }}</th><th>{{ __('Price') }}</th><th>{{ __('Sessions') }}</th><th>{{ __('Validity') }}</th><th>{{ __('Total person') }}</th><th>{{ __('Sold') }}</th><th>{{ __('Website') }}</th><th></th></tr>
  @forelse($plans as $p)
    @php [$state, $stateDate] = \App\Support\PlanSale::state($p); $rm = $p->price_sen / 100; @endphp
    <tr>
      <td><strong>{{ $p->name }}</strong>@if($p->description)<br><span class="muted">{{ \Illuminate\Support\Str::limit($p->description, 70) }}</span>@endif</td>
      <td>RM {{ fmod($rm, 1) == 0 ? number_format($rm, 0) : number_format($rm, 2) }}</td>
      <td>{{ $p->sessions }}</td>
      <td>{{ $p->valid_days ? __(':days days', ['days' => $p->valid_days]) : __('No expiry') }}</td>
      <td>{{ $p->max_share + 1 }}</td>
      <td>{{ $sold[$p->id] ?? 0 }}</td>
      <td>
        @if($state === 'hidden')<span class="badge">{{ __('Hidden') }}</span>
        @elseif($state === 'upcoming')<span class="badge pending">{{ __('Starts :date', ['date' => $stateDate]) }}</span>
        @elseif($state === 'ended')<span class="badge">{{ __('Ended :date', ['date' => $stateDate]) }}</span>
        @else<span class="badge paid">{{ __('Shown') }}</span>@if($stateDate)<br><span class="muted">{{ __('until :date', ['date' => $stateDate]) }}</span>@endif
        @endif
      </td>
      <td><a class="btn sm light" href="{{ route('admin.plans.edit', $p->id) }}">{{ __('Edit') }}</a></td>
    </tr>
  @empty
    <tr><td colspan="8" class="muted">{{ __('No plans yet.') }}</td></tr>
  @endforelse
</table></div>
<p class="muted" style="margin-top:12px">{{ __('Plans cannot be deleted because orders point to them. To stop selling a plan, edit it and untick "Show on website", or set a stop selling date.') }}</p>
@endsection
