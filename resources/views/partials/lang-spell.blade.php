{{--
  "Language spell": clicking EN / 中文 casts a spell. A ring bursts from the button, words rain down in the new
  language, the screen darkens and the page switches. On the new page the words keep falling while the curtain lifts.
  Plain Web Animations API, no libraries. Skipped for "reduce motion", for Ctrl/Shift/middle clicks, and without JavaScript.
  Included once by layout.blade.php, so it works on every page.
--}}
<style>
  .spell { position:fixed; inset:0; z-index:1100; pointer-events:none; overflow:hidden; }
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

  // Words falling from the top (or from anywhere on screen when fromY is a range) down past the bottom edge.
  function rain(l, words, o) {
    for (var i = 0; i < o.count; i++) {
      var w = document.createElement('span');
      w.className = 'spell-word ' + ['o', 'w', 's'][i % 3];
      w.textContent = pick(words);
      w.style.fontSize = rnd(18, 66).toFixed(0) + 'px';
      w.style.left = rnd(-4, 94).toFixed(1) + 'vw';
      l.appendChild(w);
      var y0 = rnd(o.fromY[0], o.fromY[1]), r0 = rnd(-35, 35), r1 = r0 + rnd(-140, 140);
      var a = w.animate([
        { transform:'translate3d(0,' + y0 + 'vh,0) rotate(' + r0 + 'deg) scale(.5)', opacity:0 },
        { opacity:1, offset:.1 },
        { transform:'translate3d(' + rnd(-8, 8) + 'vw,118vh,0) rotate(' + r1 + 'deg) scale(1)', opacity:1 }
      ], { duration:rnd(o.min, o.max), delay:rnd(0, o.spread), easing:'cubic-bezier(.45,0,.9,.55)', fill:'both' });
      a.onfinish = (function (el) { return function () { el.remove(); }; })(w);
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
    rain(l, WORDS[to].concat(WORDS[other].slice(0, 4)), { count:70, spread:900, fromY:[-18, -8], min:1300, max:2300 });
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
    rain(l, WORDS[arriving], { count:46, spread:600, fromY:[-15, 55], min:900, max:1700 });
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
