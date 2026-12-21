@extends('admin.layout')
@section('title', __('Admin') . ' - ' . __('Scan'))
@section('admin')
<div class="scan-head">
  <h1>{{ __('Scan') }}</h1>
  <a class="btn sm light" href="{{ route('admin.scan.history') }}">{{ __('Scan history') }}</a>
</div>
<p class="muted">{{ __('Scan the customer\'s QR code, or type the 6 characters under it.') }}</p>

<div class="scan-stack">
  <div class="card scan-type-card">
    <h2 style="margin-top:0">{{ __('Type the code') }}</h2>
    <form method="post" action="{{ route('admin.scan.find') }}">@csrf
      <label for="code">{{ __('6-character code') }}</label>
      <input id="code" name="code" type="text" class="scan-code-input" value="{{ old('code') }}" maxlength="10"
             autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="K7MX4Q" required>
      <p><button class="btn accent" type="submit">{{ __('Find') }}</button></p>
    </form>
  </div>
  <div class="card">
    <h2 style="margin-top:0">{{ __('Camera') }}</h2>
    <div id="reader" class="scan-reader" hidden></div>
    <p id="scan-msg" class="muted" hidden></p>
    <p>
      <button id="scan-start" class="btn accent" type="button">{{ __('Start camera') }}</button>
      <button id="scan-stop" class="btn light" type="button" hidden>{{ __('Stop camera') }}</button>
    </p>
  </div>
</div>
@endsection

@push('styles')
<style>
  /* .btn sets display, which would beat the hidden attribute without this */
  .admin-main [hidden] { display:none !important; }
  .scan-reader { width:100%; max-width:360px; border-radius:8px; overflow:hidden; margin-bottom:12px; }
  .scan-head { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
  .scan-stack { display:flex; flex-direction:column; gap:16px; margin-top:12px; }
  .scan-type-card { border:2px solid #ef4444; text-align:center; }
  .scan-type-card form { max-width:420px; margin:0 auto; }
  .scan-type-card label { text-align:center; }
  .scan-type-card .scan-code-input { display:block; width:100%; box-sizing:border-box; padding:16px 12px; text-align:center;
    font-family:ui-monospace, Consolas, monospace; font-size:2.2rem; letter-spacing:.35em; text-transform:uppercase; }
  .scan-type-card .btn { min-width:160px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
  var startBtn = document.getElementById('scan-start');
  var stopBtn  = document.getElementById('scan-stop');
  var reader   = document.getElementById('reader');
  var msg      = document.getElementById('scan-msg');
  var scanner  = null;
  var done     = false;

  function show(text) { msg.textContent = text; msg.hidden = false; }

  // Only ever open OUR scan page: take the 6 characters out of whatever the QR holds,
  // so a QR code that points to another website is ignored.
  function codeFrom(text) {
    var m = String(text).match(/\/admin\/scan\/([A-Za-z0-9]{6})(?:[/?#]|$)/) || String(text).trim().match(/^([A-Za-z0-9]{6})$/);
    return m ? m[1].toUpperCase() : null;
  }

  // remember that staff use the camera, so it starts again by itself after each "Use 1 session"
  var KEY = 'scanCameraOn';
  function remember(on) { try { on ? localStorage.setItem(KEY, '1') : localStorage.removeItem(KEY); } catch (e) {} }
  function wanted() { try { return localStorage.getItem(KEY) === '1'; } catch (e) { return false; } }

  function stop() {
    if (scanner) { scanner.stop().catch(function () {}); }
    reader.hidden = true; stopBtn.hidden = true; startBtn.hidden = false;
  }

  function start() {
    if (!window.isSecureContext) {
      show(@json(__('The camera only works on https:// (or on localhost). Type the code instead.')));
      return;
    }
    done = false; msg.hidden = true;
    reader.hidden = false; startBtn.hidden = true; stopBtn.hidden = false;
    scanner = scanner || new Html5Qrcode('reader');
    scanner.start(
      { facingMode: 'environment' },                 // the back camera on a phone
      { fps: 10, qrbox: 220 },
      function (text) {
        if (done) return;
        var code = codeFrom(text);
        if (!code) { show(@json(__('This QR code is not from our gym.'))); return; }
        done = true;
        show(@json(__('Found. Opening…')));
        scanner.stop().finally(function () {
          location.href = @json(url('/admin/scan')) + '/' + code;
        });
      }
    ).catch(function () {
      stop(); remember(false);
      show(@json(__('Could not open the camera. Allow camera access in the browser, or type the code instead.')));
    });
  }

  startBtn.addEventListener('click', function () { remember(true); start(); });
  stopBtn.addEventListener('click', function () { remember(false); stop(); });
  if (wanted()) start();
})();
</script>
@endpush
