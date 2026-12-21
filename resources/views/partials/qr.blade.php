{{-- Draws a QR picture inside every element with data-qr="text".
     Include this once on any page that shows a QR code: @include('partials.qr') --}}
@once
@push('styles')
<style>
  /* white box with a margin around the code, so phone cameras can read it on the dark page */
  .qr-box { background:#fff; padding:8px; border-radius:8px; width:200px; height:200px; margin:0 auto; }
  .qr-box.mini { width:52px; height:52px; padding:3px; border-radius:4px; margin:0; }
  .qr-box svg { display:block; width:100%; height:100%; }
  .qr-code { font-family:ui-monospace, Consolas, monospace; font-size:1.4rem; font-weight:700; letter-spacing:.2em; margin-top:10px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
<script>
  document.querySelectorAll('[data-qr]').forEach(function (box) {
    var qr = qrcode(0, 'M');           // 0 = pick the size automatically, M = medium error correction
    qr.addData(box.dataset.qr);
    qr.make();
    box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
  });
</script>
@endpush
@endonce
