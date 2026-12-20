{{--
  "Language spell": clicking EN / 中文 casts a spell. A ring bursts from the button, words in the new language shoot
  in 3D from the screen down onto the page (each landing with a ripple), the screen darkens and the page switches.
  On the new page more words shoot in while the curtain lifts.
  Plain Web Animations API, no libraries. Skipped for "reduce motion", for Ctrl/Shift/middle clicks, and without JavaScript.
  Included once by layout.blade.php, so it works on every page.
--}}
<style>
  /* perspective = the "camera": words start close to your eyes and fly into the screen */
  .spell { position:fixed; inset:0; z-index:1100; pointer-events:none; overflow:hidden; perspective:1000px; perspective-origin:50% 45%; }
  .spell-dim { position:absolute; inset:0; opacity:0;
    background:radial-gradient(circle at var(--sx,50%) var(--sy,0%), rgba(255,90,31,.28), rgba(10,10,10,.94) 55%); }
  .spell-dim.solid { opacity:1; background:radial-gradient(circle at 50% 0%, rgba(255,90,31,.22), rgba(10,10,10,.97) 60%); }
  .spell-word { position:absolute; top:0; left:0; white-space:nowrap; will-change:transform, opacity;
    font:800 32px/1 var(--display); text-transform:uppercase; letter-spacing:.01em; text-shadow:0 0 18px rgba(255,90,31,.55); }
  .spell-word.o { color:var(--orange); }
  .spell-word.w { color:#fff; }
  .spell-word.s { color:transparent; -webkit-text-stroke:1.5px rgba(255,255,255,.75); text-shadow:none; }
  .spell-ring { position:absolute; width:40px; height:40px; margin:-20px 0 0 -20px; border-radius:50%;
    border:3px solid var(--orange-hi); box-shadow:0 0 30px rgba(255,90,31,.85), inset 0 0 22px rgba(255,90,31,.6); }
  .spell-hit { position:absolute; width:70px; height:70px; border-radius:50%; border:2px solid var(--orange-hi); box-shadow:0 0 22px rgba(255,90,31,.7); }
  .spell-spark { position:absolute; width:8px; height:8px; margin:-4px 0 0 -4px; border-radius:50%; background:#fff; box-shadow:0 0 12px 3px var(--orange); }
</style>
<script>
(function () {
  if (!document.body || !document.body.animate) return;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var WORDS = {
    en: ['Strength', 'Power', 'Cardio', 'Train', 'Sweat', 'Push', 'Limits', 'Energy', 'Focus', 'Gym', 'Lift', 'Move', 'Strong', 'Hello!'],
    zh: ['力量', '能量', '有氧', '训练', '汗水', '突破', '极限', '活力', '专注', '健身', '举重', '运动', '强壮', '你好！']
  };
  function rnd(a, b) { return a + Math.random() * (b - a); }
  function pick(list) { return list[Math.floor(Math.random() * list.length)]; }
  function layer() {
    var l = document.createElement('div');
    l.className = 'spell'; l.setAttribute('aria-hidden', 'true');
    document.body.appendChild(l);
    return l;
  }

  // 3D shot: each word starts right in front of the "camera" (huge, blurred), flies into the screen,
  // hits the page at its landing spot (small bounce + orange ripple), then sinks away.
  function shoot(l, words, o) {
    var W = window.innerWidth, H = window.innerHeight, small = W < 700;
    var count = small ? Math.round(o.count * .6) : o.count;
    for (var i = 0; i < count; i++) {
      var w = document.createElement('span');
      w.className = 'spell-word ' + ['o', 'w', 's'][i % 3];
      w.textContent = pick(words);
      w.style.fontSize = rnd(20, small ? 44 : 60).toFixed(0) + 'px';
      var x = rnd(.04, .96) * W, y = rnd(o.yMin, .95) * H;
      w.style.left = x.toFixed(0) + 'px'; w.style.top = y.toFixed(0) + 'px';
      l.appendChild(w);
      var z0 = rnd(620, 880), z1 = rnd(-360, -120), r0 = rnd(-60, 60), r1 = rnd(-14, 14);
      var at = function (z, r, extra) { return 'translate(-50%,-50%) translateZ(' + z + 'px) rotate(' + r + 'deg)' + (extra || ''); };
      var start = { transform:at(z0, r0), opacity:0 }, mid = { opacity:1, offset:.22 }, end = { transform:at(z1, r1), opacity:1 };
      if (!small) { start.filter = 'blur(10px)'; mid.filter = 'blur(3px)'; end.filter = 'blur(0px)'; }
      var fly = w.animate([start, mid, end], { duration:rnd(o.min, o.max), delay:rnd(0, o.spread), easing:'cubic-bezier(.5,0,.78,.42)', fill:'both' });
      fly.onfinish = (function (el, px, py, z, r, n) { return function () { land(l, el, px, py, z, r, n); }; })(w, x, y, z1, r1, i);
    }
  }
  function land(l, w, x, y, z, r, n) {
    var base = 'translate(-50%,-50%) translateZ(' + z + 'px) rotate(' + r + 'deg)';
    w.animate([
      { transform:base + ' scale(1)', opacity:1 },
      { transform:base + ' scale(1.22)', opacity:1, offset:.14 },
      { transform:'translate(-50%,-50%) translateZ(' + (z - 260) + 'px) rotate(' + r + 'deg) scale(.9)', opacity:0 }
    ], { duration:rnd(550, 950), easing:'cubic-bezier(.2,.7,.3,1)', fill:'forwards' }).onfinish = function () { w.remove(); };
    if (n % 3) return;   // a ripple for every third word is enough
    var h = document.createElement('div');
    h.className = 'spell-hit'; h.style.left = x + 'px'; h.style.top = y + 'px';
    l.appendChild(h);
    h.animate([
      { transform:'translate(-50%,-50%) translateZ(' + z + 'px) scale(.2)', opacity:.95 },
      { transform:'translate(-50%,-50%) translateZ(' + z + 'px) scale(3.2)', opacity:0 }
    ], { duration:650, easing:'cubic-bezier(.15,.8,.3,1)', fill:'forwards' }).onfinish = function () { h.remove(); };
  }

  // A glowing ring and sparks bursting out of the point where the spell was cast.
  function burst(l, x, y) {
    var ring = document.createElement('div');
    ring.className = 'spell-ring'; ring.style.left = x + 'px'; ring.style.top = y + 'px';
    l.appendChild(ring);
    ring.animate([{ transform:'scale(0)', opacity:1 }, { transform:'scale(24)', opacity:0 }], { duration:900, easing:'cubic-bezier(.2,.7,.2,1)', fill:'forwards' });
    for (var i = 0; i < 18; i++) {
      var s = document.createElement('div'), ang = (i / 18) * Math.PI * 2 + rnd(-.2, .2), dist = rnd(70, 240);
      s.className = 'spell-spark'; s.style.left = x + 'px'; s.style.top = y + 'px';
      l.appendChild(s);
      s.animate([
        { transform:'translate(0,0) scale(1)', opacity:1 },
        { transform:'translate(' + Math.cos(ang) * dist + 'px,' + Math.sin(ang) * dist + 'px) scale(0)', opacity:0 }
      ], { duration:rnd(550, 850), easing:'cubic-bezier(.15,.8,.3,1)', fill:'forwards' });
    }
  }

  // Leaving: cast the spell, then open the language link.
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('.nav .lang a') : null;
    if (!a || a.classList.contains('on') || reduce) return;
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    var to = (a.getAttribute('hreflang') || '').toLowerCase().indexOf('zh') === 0 ? 'zh' : 'en';
    var other = to === 'zh' ? 'en' : 'zh';
    var l = layer(), dim = document.createElement('div'), r = a.getBoundingClientRect();
    var x = r.left + r.width / 2, y = r.top + r.height / 2;
    dim.className = 'spell-dim';
    dim.style.setProperty('--sx', x + 'px'); dim.style.setProperty('--sy', y + 'px');
    l.appendChild(dim);
    burst(l, x, y);
    shoot(l, WORDS[to].concat(WORDS[other].slice(0, 4)), { count:70, spread:800, yMin:.1, min:650, max:1050 });
    dim.animate([{ opacity:0 }, { opacity:1 }], { duration:500, delay:550, easing:'ease-in', fill:'forwards' });
    try { sessionStorage.setItem('langSpell', to); } catch (_) {}
    setTimeout(function () { window.location.href = a.href; }, 1150);
  });

  // Arriving on the page in the new language: the words are still falling, then the curtain lifts.
  var arriving = null;
  try { arriving = sessionStorage.getItem('langSpell'); sessionStorage.removeItem('langSpell'); } catch (_) {}
  if (arriving && WORDS[arriving] && !reduce) {
    var l = layer(), dim = document.createElement('div'), done = false;
    dim.className = 'spell-dim solid';
    l.appendChild(dim);
    shoot(l, WORDS[arriving], { count:46, spread:1200, yMin:.1, min:600, max:950 });
    var reveal = function () {
      if (done) return;
      done = true;
      dim.animate([{ opacity:1 }, { opacity:0 }], { duration:750, easing:'ease-out', fill:'forwards' });
      setTimeout(function () { l.remove(); }, 2200);
    };
    if (document.readyState === 'complete') setTimeout(reveal, 200);
    else window.addEventListener('load', function () { setTimeout(reveal, 200); });
    setTimeout(reveal, 4000);   // never leave the page covered
  }

  // Coming back with the browser Back button: never show a leftover spell over the page.
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) document.querySelectorAll('.spell').forEach(function (n) { n.remove(); });
  });
})();
</script>
