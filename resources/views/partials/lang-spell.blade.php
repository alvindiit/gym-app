{{--
  "Language spell": clicking EN / 中文 casts a spell. A ring bursts from the button, words in the new language shoot
  in 3D from the screen down onto the page (each landing with a ripple), the screen darkens and the page switches.
  On the new page more words shoot in while the curtain lifts.
  Plain Web Animations API, no libraries. Skipped for "reduce motion", for Ctrl/Shift/middle clicks, and without JavaScript.
  Included once by layout.blade.php right after <body>, so it works on every page and runs before the page is painted.
  The words in the air are saved when the old page unloads and carry on, mid-flight, on the new page.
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
  var FLY = 'cubic-bezier(.5,0,.78,.42)', LAND = 'cubic-bezier(.2,.7,.3,1)';
  var live = [];   // every word in the air right now, so the shower can continue on the next page
  function rnd(a, b) { return a + Math.random() * (b - a); }
  function pick(list) { return list[Math.floor(Math.random() * list.length)]; }
  function layer() {
    var l = document.createElement('div');
    l.className = 'spell'; l.setAttribute('aria-hidden', 'true');
    document.body.appendChild(l);
    return l;
  }
  function addDim(l, sx, sy) {
    var dim = document.createElement('div');
    dim.className = 'spell-dim';
    dim.style.setProperty('--sx', sx); dim.style.setProperty('--sy', sy);
    l.appendChild(dim);
    return dim;
  }

  // One word = one animation: it starts right in front of the "camera" (huge, blurred), flies into the screen,
  // hits the page (small bounce + orange ripple), then sinks away. One animation, so it can be resumed at any moment.
  function word(l, s, elapsed) {
    var w = document.createElement('span'), small = window.innerWidth < 700;
    w.className = 'spell-word ' + s.c; w.textContent = s.t; w.style.fontSize = s.f + 'px';
    w.style.left = s.x + 'px'; w.style.top = s.y + 'px';
    l.appendChild(w);
    var at = function (z, r, k) { return 'translate(-50%,-50%) translateZ(' + z + 'px) rotate(' + r + 'deg) scale(' + k + ')'; };
    var p = s.d / (s.d + s.ld);   // the part of the time spent flying
    var k = [
      { offset:0, transform:at(s.z0, s.r0, 1), opacity:0, easing:FLY },
      { offset:p * .22, opacity:1, easing:FLY },
      { offset:p, transform:at(s.z1, s.r1, 1), opacity:1, easing:LAND },
      { offset:p + (1 - p) * .14, transform:at(s.z1, s.r1, 1.22), opacity:1, easing:LAND },
      { offset:1, transform:at(s.z1 - 260, s.r1, .9), opacity:0 }
    ];
    if (!small) { k[0].filter = 'blur(10px)'; k[1].filter = 'blur(3px)'; k[2].filter = 'blur(0px)'; k[4].filter = 'blur(0px)'; }
    var a = w.animate(k, { duration:s.d + s.ld, delay:s.dl, fill:'both' });
    if (elapsed) a.currentTime = elapsed;
    var item = { s:s, a:a };
    live.push(item);
    a.onfinish = function () { w.remove(); live.splice(live.indexOf(item), 1); };
    var hitIn = s.dl + s.d - (elapsed || 0);   // a ripple for every third word, at the moment it lands
    if (s.h && hitIn > 0) setTimeout(function () { hit(l, s); }, hitIn);
  }
  function hit(l, s) {
    var h = document.createElement('div');
    h.className = 'spell-hit'; h.style.left = s.x + 'px'; h.style.top = s.y + 'px';
    l.appendChild(h);
    h.animate([
      { transform:'translate(-50%,-50%) translateZ(' + s.z1 + 'px) scale(.2)', opacity:.95 },
      { transform:'translate(-50%,-50%) translateZ(' + s.z1 + 'px) scale(3.2)', opacity:0 }
    ], { duration:650, easing:'cubic-bezier(.15,.8,.3,1)', fill:'forwards' }).onfinish = function () { h.remove(); };
  }
  function shoot(l, words, o) {
    var W = window.innerWidth, H = window.innerHeight, small = W < 700;
    var count = small ? Math.round(o.count * .6) : o.count;
    for (var i = 0; i < count; i++) {
      word(l, {
        t:pick(words), c:['o', 'w', 's'][i % 3], f:Math.round(rnd(10, small ? 34 : 50)),
        x:Math.round(rnd(.04, .96) * W), y:Math.round(rnd(o.yMin, .95) * H),
        z0:Math.round(rnd(620, 880)), z1:Math.round(rnd(-360, -120)), r0:Math.round(rnd(-60, 60)), r1:Math.round(rnd(-14, 14)),
        d:Math.round(rnd(o.min, o.max)), ld:Math.round(rnd(450, 750)), dl:Math.round(rnd(o.from || 0, o.spread)), h:i % 3 === 0
      });
    }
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

  // Leaving: cast the spell, then open the language link. The words keep flying while the next page loads.
  var casting = null;
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('.nav .lang a') : null;
    if (!a || a.classList.contains('on') || reduce || casting) return;
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    var to = (a.getAttribute('hreflang') || '').toLowerCase().indexOf('zh') === 0 ? 'zh' : 'en';
    var other = to === 'zh' ? 'en' : 'zh';
    var l = layer(), r = a.getBoundingClientRect();
    var x = r.left + r.width / 2, y = r.top + r.height / 2;
    casting = { to:to, sx:Math.round(x) + 'px', sy:Math.round(y) + 'px' };
    var dim = addDim(l, casting.sx, casting.sy);
    burst(l, x, y);
    // the shower lasts longer than the click-to-navigate time, so it is still raining when the new page appears
    shoot(l, WORDS[to].concat(WORDS[other].slice(0, 4)), { count:80, spread:1000, yMin:.1, min:500, max:850 });
    dim.animate([{ opacity:0 }, { opacity:1 }], { duration:450, delay:350, easing:'ease-in', fill:'forwards' });
    setTimeout(function () { window.location.href = a.href; }, 850);
  });

  // The very last moment on the old page: write down every word still in the air (where it is in its flight).
  window.addEventListener('pagehide', function () {
    if (!casting) return;
    var words = live.map(function (it) { return { s:it.s, e:Math.round(it.a.currentTime || 0) }; });
    try { sessionStorage.setItem('langSpell', JSON.stringify({ to:casting.to, sx:casting.sx, sy:casting.sy, at:Date.now(), words:words })); } catch (_) {}
  });

  // Arriving on the new page: the same words carry on from exactly where they were, more keep falling,
  // then the curtain lifts. This script runs at the top of <body>, so the page is never seen without the curtain.
  var st = null;
  try { st = JSON.parse(sessionStorage.getItem('langSpell') || 'null'); sessionStorage.removeItem('langSpell'); } catch (_) {}
  if (st && WORDS[st.to] && !reduce && Date.now() - st.at < 8000) {
    var l = layer(), dim = addDim(l, st.sx, st.sy), gap = Date.now() - st.at, done = false;
    dim.style.opacity = 1;
    (st.words || []).forEach(function (w) { if (w.s) word(l, w.s, w.e + gap); });
    shoot(l, WORDS[st.to], { count:34, from:0, spread:400, yMin:.1, min:500, max:800 });
    var reveal = function () {
      if (done) return;
      done = true;
      dim.animate([{ opacity:1 }, { opacity:0 }], { duration:700, easing:'ease-out', fill:'forwards' });
      setTimeout(function () { l.remove(); }, 1900);
    };
    var later = function () { setTimeout(reveal, 250); };
    if (document.readyState === 'complete') later(); else window.addEventListener('load', later);
    setTimeout(reveal, 3000);   // never leave the page covered
  }

  // Coming back with the browser Back button: never show a leftover spell over the page.
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    casting = null; live = [];
    document.querySelectorAll('.spell').forEach(function (n) { n.remove(); });
  });
})();
</script>
