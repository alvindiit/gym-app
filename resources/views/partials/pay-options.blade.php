{{--
  "Pay online / Bank transfer" choice, used by checkout and the order page.
  $name     = the radio inputs' name
  $selected = 'billplz' or 'manual'
--}}
<div class="pay-choice">
  <label class="pay-opt">
    <input type="radio" name="{{ $name }}" value="billplz" @checked($selected === 'billplz')>
    <span class="pay-opt-box">
      <span class="pay-opt-title">{{ __('Pay online') }} <span class="pay-tag">{{ __('Recommended') }}</span></span>
      <span class="muted">{{ __('FPX, DuitNow QR, e-wallet or card. Your plan is activated straight away.') }}</span>
    </span>
  </label>
  <label class="pay-opt">
    <input type="radio" name="{{ $name }}" value="manual" @checked($selected === 'manual')>
    <span class="pay-opt-box">
      <span class="pay-opt-title">{{ __('Manual upload bank transfer') }}</span>
      <span class="muted">{{ __('Transfer yourself and upload the receipt. The gym checks it before your plan starts.') }}</span>
    </span>
  </label>
</div>

@once
@push('styles')
<style>
  .pay-choice { display:grid; gap:12px; margin:12px 0 20px; max-width:640px; }
  .pay-opt { display:block; position:relative; cursor:pointer; margin:0; font-weight:400; }
  .pay-opt input { position:absolute; opacity:0; pointer-events:none; }
  .pay-opt-box { display:grid; gap:6px; background:var(--surface); border:1px solid var(--line); border-radius:14px;
    padding:16px 18px 16px 50px; position:relative; transition:border-color .2s, background .2s; }
  .pay-opt-box::before { content:""; position:absolute; left:18px; top:19px; width:18px; height:18px; border-radius:50%;
    border:2px solid #555; box-sizing:border-box; transition:border .15s; }
  .pay-opt:hover .pay-opt-box { border-color:#555; }
  .pay-opt input:checked + .pay-opt-box { border-color:var(--orange);
    background: radial-gradient(420px 180px at 100% 120%, rgba(255,90,31,.18), transparent 65%), var(--surface); }
  .pay-opt input:checked + .pay-opt-box::before { border:6px solid var(--orange); }
  .pay-opt input:focus-visible + .pay-opt-box { outline:2px solid var(--orange-hi); outline-offset:2px; }
  .pay-opt-title { font-weight:700; font-size:17px; display:flex; align-items:center; gap:10px; flex-wrap:wrap; color:var(--text); }
  .pay-tag { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:#0a0a0a;
    background:linear-gradient(135deg,var(--orange-hi),var(--orange)); padding:3px 9px; border-radius:999px; }
</style>
@endpush
@endonce
