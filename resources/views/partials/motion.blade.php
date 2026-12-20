{{--
  Motion kit for the Home and Plans pages: smooth scrolling (Lenis), scroll animations (GSAP + ScrollTrigger),
  headline line reveals (SplitText), fanned cards, stacked scroll cards, scroll-driven text bands and stickers.
  Include it once at the top of a page:  @include('partials.motion')
  Without JavaScript, with "reduce motion" switched on, or if the libraries fail to load, the page is shown as a normal static page.
--}}
@push('styles')
<style>
  body { overflow-x:clip; }
  html.lenis, html.lenis body { height:auto; }
  html.lenis.lenis-smooth { scroll-behavior:auto !important; }
  html.lenis.lenis-stopped { overflow:hidden; }

  /* Hidden only while the animations are getting ready; GSAP shows them again. */
  .motion [data-hero] h1, .motion [data-hero-fade], .motion [data-hero-pop],
  .motion [data-fan] .fan-inner, .motion [data-split], .motion [data-rise], .motion [data-pop], .motion .sticker-in { visibility:hidden; }

  /* ---- buttons: the label rolls up on hover ---- */
  main .btn { transition:filter .2s, transform .6s cubic-bezier(.34,1.56,.64,1), border-color .2s, color .2s; }
  main .btn:hover { transform:scale(1.04) rotate(-1.5deg); }
  .btn .roll { position:relative; display:inline-block; overflow:hidden; vertical-align:top; line-height:1.2; }
  .btn .roll > span { display:block; transition:transform .55s cubic-bezier(.34,1.56,.64,1); }
  .btn .roll > span + span { position:absolute; left:0; top:100%; width:100%; }
  .btn:hover .roll > span { transform:translateY(-100%); }

  /* ---- fanned cards: each card sits a little tilted, and straightens when you point at it ---- */
  .fan-item { position:relative; z-index:1; transform:translateY(var(--y,0px)) rotate(var(--r,0deg)); transition:transform .8s cubic-bezier(.34,1.56,.64,1); }
  .fan-item:hover { z-index:4; transform:translateY(calc(var(--y,0px) - 10px)) rotate(0deg) scale(1.02); }
  .fan-inner { height:100%; }
  .fan-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:22px; padding:10px 0 28px; }
  .fan-grid > .fan-item:nth-child(4n+1) { --r:-2.4deg; --y:0px; }
  .fan-grid > .fan-item:nth-child(4n+2) { --r:1.8deg;  --y:22px; }
  .fan-grid > .fan-item:nth-child(4n+3) { --r:-1.4deg; --y:-6px; }
  .fan-grid > .fan-item:nth-child(4n+4) { --r:2.6deg;  --y:14px; }
  @media (max-width:640px) {
    .fan-grid > .fan-item:nth-child(odd)  { --r:-1.2deg; --y:0px; }
    .fan-grid > .fan-item:nth-child(even) { --r:1.2deg;  --y:0px; }
  }

  /* ---- round sticker with spinning text ---- */
  .sticker { position:absolute; z-index:6; width:clamp(112px,12vw,156px); aspect-ratio:1; transform:rotate(-12deg); pointer-events:none; }
  .sticker-in { position:relative; width:100%; height:100%; border-radius:50%; display:grid; place-items:center; color:#0a0a0a;
    background:linear-gradient(150deg,var(--orange-hi),var(--orange)); box-shadow:0 18px 44px rgba(255,90,31,.38); }
  .sticker .ring { position:absolute; inset:0; width:100%; height:100%; animation:stickerSpin 18s linear infinite; }
  .sticker .ring text { font:700 14px var(--body); letter-spacing:.18em; fill:#0a0a0a; }
  .sticker .core { text-align:center; line-height:1; max-width:62%; }
  .sticker .core b { display:block; font:800 clamp(30px,3.2vw,42px)/1 var(--display); }
  .sticker .core small { display:block; margin-top:3px; font:700 11px/1.1 var(--body); letter-spacing:.06em; text-transform:uppercase; }
  .sticker .core .bars { display:flex; gap:5px; align-items:flex-end; justify-content:center; height:34px; }
  .sticker .core .bars i { width:9px; height:100%; border-radius:2px; background:#0a0a0a; transform:skewX(-14deg); }
  .sticker .core .bars i:nth-child(1) { height:55%; }
  .sticker .core .bars i:nth-child(2) { height:80%; }
  @keyframes stickerSpin { to { transform:rotate(360deg); } }

  /* ---- big text bands that move sideways as you scroll ---- */
  .marquee { position:relative; width:100vw; margin-left:calc(50% - 50vw); padding:38px 0; overflow:hidden; }
  .mq-row { display:flex; width:110%; margin-left:-5%; white-space:nowrap; padding:14px 0; }
  .mq-row.a { position:relative; z-index:2; background:var(--orange); color:#0a0a0a; transform:rotate(-2deg); box-shadow:0 20px 50px rgba(0,0,0,.45); }
  .mq-row.b { margin-top:-8px; color:transparent; -webkit-text-stroke:1.5px rgba(255,255,255,.3); transform:rotate(1.6deg); }
  .mq-track { display:flex; flex:none; align-items:center; will-change:transform; }
  .mq-item { display:inline-flex; align-items:center; gap:42px; padding:0 21px; font:800 clamp(34px,5.4vw,68px)/1 var(--display); letter-spacing:.01em; text-transform:uppercase; }
  .mq-item::after { content:""; flex:none; width:14px; height:.6em; border-radius:2px; transform:skewX(-14deg); background:currentColor; }
  .mq-row.b .mq-item::after { background:var(--orange); }

  /* Chinese headlines need a little more line spacing than the condensed Latin font */
  html[lang="zh-CN"] [data-hero] h1, html[lang="zh-CN"] .sec h2 { line-height:1.08 !important; }

  @media (prefers-reduced-motion:reduce) { .sticker .ring { animation:none; } main .btn:hover, .fan-item:hover { transform:translateY(var(--y,0px)) rotate(var(--r,0deg)); } }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/SplitText.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.4/dist/lenis.min.js"></script>
<script>
(function () {
  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Button labels roll up on hover (pure CSS once the label is doubled). Harmless even without GSAP.
  document.querySelectorAll('main .btn').forEach(function (b) {
    var t = b.textContent.trim();
    if (b.children.length || !t) return;
    var roll = document.createElement('span'), one = document.createElement('span'), two = document.createElement('span');
    roll.className = 'roll'; one.textContent = t; two.textContent = t; two.setAttribute('aria-hidden', 'true');
    roll.appendChild(one); roll.appendChild(two); b.textContent = ''; b.appendChild(roll);
  });

  if (reduce || !window.gsap || !window.ScrollTrigger) return;   // static page, everything stays visible
  gsap.config({ nullTargetWarn:false });   // a page may not have every kind of animated part
  gsap.registerPlugin(ScrollTrigger);
  if (window.SplitText) gsap.registerPlugin(SplitText);
  root.classList.add('motion');

  var built = false;
  function giveUp() {
    root.classList.remove('motion');
    gsap.killTweensOf('*');
    gsap.set('.site-header, .site-header .brand, .site-header .nav > *, [data-hero] h1, [data-hero-fade], [data-hero-pop], .fan-inner, [data-split], [data-rise], [data-pop], .sticker-in', { clearProps:'all' });
  }
  setTimeout(function () { if (!built) giveUp(); }, 5000);   // never leave the page hidden

  // Smooth scrolling. Lenis also handles the "#how" style links on the page.
  if (window.Lenis) {
    var lenis = new Lenis({ duration:1.15, easing:function (t) { return 1 - Math.pow(1 - t, 4); }, anchors:{ offset:-90 } });
    window.lenis = lenis;
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
    gsap.ticker.lagSmoothing(0);
  }

  function split(el) { return el && window.SplitText ? new SplitText(el, { type:'lines', mask:'lines' }) : null; }
  function whenLoaded(fn) {
    if (document.readyState === 'complete') setTimeout(fn, 120);
    else window.addEventListener('load', function () { setTimeout(fn, 220); });   // after the loading overlay fades
  }
  var tilt = function (i) { return i % 2 ? 8 : -8; };

  // Hero: header slides in, headline rises line by line, buttons pop, cards fan in, sticker spins in.
  function hero(sec) {
    var tl = gsap.timeline({ paused:true });
    tl.from('.site-header', { yPercent:-100, duration:.7, ease:'power3.out', clearProps:'transform' }, 0)
      .from('.site-header .brand, .site-header .nav > *', { autoAlpha:0, yPercent:-60, duration:.6, ease:'power3.out', stagger:.05 }, .2);
    var h = sec.querySelector('h1'), s = split(h);
    gsap.set(h, { autoAlpha:1 });
    if (s) tl.from(s.lines, { yPercent:110, duration:.95, ease:'power4.out', stagger:.09, onComplete:function () { s.revert(); } }, .3);
    tl.fromTo(sec.querySelectorAll('[data-hero-fade]'), { autoAlpha:0, y:18 }, { autoAlpha:1, y:0, duration:.7, ease:'power3.out', stagger:.07 }, .6)
      .fromTo(sec.querySelectorAll('[data-hero-pop]'), { autoAlpha:0, yPercent:80, scale:.8 }, { autoAlpha:1, yPercent:0, scale:1, duration:.9, ease:'elastic.out(1, 0.55)', stagger:.08, clearProps:'transform' }, .75)
      .fromTo(sec.querySelectorAll('.fan-inner'), { autoAlpha:0, yPercent:60, rotation:tilt }, { autoAlpha:1, yPercent:0, rotation:0, duration:1.1, ease:'elastic.out(1, 0.65)', stagger:.12, clearProps:'transform' }, .5)
      .fromTo(sec.querySelectorAll('.sticker-in'), { autoAlpha:0, scale:0, rotation:-140 }, { autoAlpha:1, scale:1, rotation:0, duration:1.1, ease:'elastic.out(1, 0.5)' }, 1);
    return tl;
  }

  // Cards stacked on top of each other; scrolling throws them away one by one (wide screens only).
  function stack(sec) {
    var cards = gsap.utils.toArray(sec.querySelectorAll('[data-stack-card]'));
    var fin = sec.querySelector('[data-stack-final]'), cnt = sec.querySelector('[data-stack-count]'), bar = sec.querySelector('.stack-bar i');
    var n = cards.length, all = fin ? cards.concat([fin]) : cards;
    var mm = gsap.matchMedia();
    mm.add('(min-width: 1024px)', function () {
      sec.classList.add('is-stacked');
      cards.forEach(function (c, i) { c.style.zIndex = n - i + 1; });
      function render(p) {
        var g = p * n;
        cards.forEach(function (c, i) {
          var b = gsap.utils.clamp(0, 1, g - i), P = Math.max(0, i - g), C = i % 2 ? -1 : 1;
          gsap.set(c, { xPercent:b * 18 * C, yPercent:b * -135, rotation:b * 14 * C + (P > 0 ? C * Math.min(P, 1) * 2.5 : 0),
            y:P * 18, scale:1 - Math.min(P, 4) * .05, autoAlpha:P >= 4 ? 0 : (b > .85 ? 1 - (b - .85) / .15 : 1) });
        });
        if (fin) { var x = Math.max(0, n - g); gsap.set(fin, { y:x * 18, scale:1 - Math.min(x, 4) * .05, autoAlpha:x >= 4 ? 0 : 1 }); }
        if (cnt) cnt.textContent = String(Math.min(n, Math.floor(g) + 1)).padStart(2, '0');
        if (bar) bar.style.transform = 'scaleX(' + p + ')';
      }
      render(0);
      ScrollTrigger.create({ trigger:sec, pin:sec.querySelector('.stack-pin'), start:'top top', end:'+=' + (n * 55) + '%', anticipatePin:1, onUpdate:function (st) { render(st.progress); } });
      return function () { sec.classList.remove('is-stacked'); gsap.set(all, { clearProps:'all' }); };
    });
    mm.add('(max-width: 1023.98px)', function () {
      all.forEach(function (c) { gsap.from(c, { autoAlpha:0, y:50, rotation:tilt(all.indexOf(c)) / 3, duration:.9, ease:'power3.out', scrollTrigger:{ trigger:c, start:'top 88%', once:true } }); });
    });
  }

  function build() {
    if (built) return;
    built = true;
    try {
      document.querySelectorAll('[data-stack]').forEach(stack);   // pinned sections first, so later positions are right

      document.querySelectorAll('[data-split]').forEach(function (h) {
        var s = split(h);
        gsap.set(h, { autoAlpha:1 });
        if (s) gsap.from(s.lines, { yPercent:110, duration:.9, ease:'power4.out', stagger:.08, scrollTrigger:{ trigger:h, start:'top 86%', once:true }, onComplete:function () { s.revert(); } });
      });

      ScrollTrigger.batch('[data-rise]', { start:'top 90%', once:true, onEnter:function (els) {
        gsap.fromTo(els, { autoAlpha:0, y:40 }, { autoAlpha:1, y:0, duration:.8, ease:'power3.out', stagger:.08, clearProps:'transform' });
      } });

      document.querySelectorAll('[data-pop]').forEach(function (el) {
        gsap.fromTo(el, { autoAlpha:0, yPercent:80, scale:.8 }, { autoAlpha:1, yPercent:0, scale:1, duration:.9, ease:'elastic.out(1, 0.5)', clearProps:'transform', scrollTrigger:{ trigger:el, start:'top 92%', once:true } });
      });

      document.querySelectorAll('[data-fan]').forEach(function (g) {
        if (g.closest('[data-hero]')) return;
        var inner = g.querySelectorAll('.fan-inner');
        gsap.set(inner, { autoAlpha:0, yPercent:60, rotation:tilt });
        ScrollTrigger.create({ trigger:g, start:'top 80%', once:true, onEnter:function () {
          gsap.to(inner, { autoAlpha:1, yPercent:0, rotation:0, duration:1.1, ease:'elastic.out(1, 0.65)', stagger:.12, clearProps:'transform' }).timeScale(1.4);
        } });
      });

      document.querySelectorAll('.sticker-in').forEach(function (s) {
        if (s.closest('[data-hero]')) return;
        gsap.fromTo(s, { autoAlpha:0, scale:0, rotation:-140 }, { autoAlpha:1, scale:1, rotation:0, duration:1.1, ease:'elastic.out(1, 0.5)', scrollTrigger:{ trigger:s, start:'top 92%', once:true } });
      });

      document.querySelectorAll('.mq-track').forEach(function (t, i) {
        var left = i % 2 === 0;
        gsap.fromTo(t, { xPercent:left ? 0 : -25 }, { xPercent:left ? -25 : 0, ease:'none', scrollTrigger:{ trigger:t.closest('.marquee'), start:'top bottom', end:'bottom top', scrub:.6 } });
      });

      document.querySelectorAll('[data-parallax]').forEach(function (el) {
        gsap.fromTo(el, { yPercent:-6 }, { yPercent:6, ease:'none', scrollTrigger:{ trigger:el, start:'top bottom', end:'bottom top', scrub:true } });
      });

      document.querySelectorAll('[data-count]').forEach(function (el) {
        var end = parseFloat(el.dataset.count), suf = el.dataset.suffix || '', o = { v:0 };
        if (isNaN(end)) return;
        el.textContent = '0' + suf;
        gsap.to(o, { v:end, duration:1.6, ease:'power3.out', scrollTrigger:{ trigger:el, start:'top 92%', once:true },
          onUpdate:function () { el.textContent = Math.round(o.v).toLocaleString() + suf; } });
      });

      var heroes = [];
      document.querySelectorAll('[data-hero]').forEach(function (sec) { heroes.push(hero(sec)); });
      ScrollTrigger.refresh();
      whenLoaded(function () { heroes.forEach(function (tl) { tl.play(); }); ScrollTrigger.refresh(); });
    } catch (e) {
      if (window.console) console.error(e);
      giveUp();
    }
  }

  if (document.fonts && document.fonts.ready) document.fonts.ready.then(build); else build();
  setTimeout(build, 2500);   // fonts that never finish loading must not block the page
})();
</script>
@endpush
