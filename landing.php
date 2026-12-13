<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$user = Users::current();
$logged = $user !== null;
?>
<!doctype html>
<html lang="en" class="is-loading">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Copyclass — Skillshare classes, without the subscription</title>
<meta name="description" content="Paste any Skillshare class link and watch or download the whole course in HD, with subtitles. No Skillshare plan needed.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/ui.css">
<link rel="stylesheet" href="/assets/meniscus.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%23061410'/><circle cx='16' cy='16' r='7' fill='%2300ff84'/></svg>">
</head>
<body class="ui">

<div id="splash" aria-hidden="true">
  <div class="sp-panel mint"></div>
  <div class="sp-panel"></div>
  <div class="sp-inner">
    <div class="sp-mark">C</div>
    <div class="sp-word">Copyclass</div>
    <div class="sp-bar"><i></i></div>
  </div>
</div>
<div id="scrollbar" aria-hidden="true"></div>

<header class="nav">
  <div class="inner">
    <a class="brand" href="/"><span class="dot">C</span> Copyclass</a>
    <div class="mn-top-slot"><nav id="tabbar-top" aria-label="Sections"></nav></div>
    <span class="spacer"></span>
    <?php if ($logged): ?>
      <a class="btn btn-ghost btn-sm" href="/app"><?= htmlspecialchars($user['name']) ?></a>
      <a class="btn btn-primary btn-sm" href="/app">Open app</a>
    <?php else: ?>
      <a class="btn btn-ghost btn-sm" href="/login">Log in</a>
      <a class="btn btn-primary btn-sm" href="/signup">Start free</a>
    <?php endif; ?>
  </div>
</header>

<main>

  <section class="hero" id="top">
    <canvas id="gl" aria-hidden="true"></canvas>
    <div class="shell inner">
      <div>
        <span class="eyebrow" data-hero><i></i> Skillshare · HD · subtitles</span>
        <h1 class="display" data-split>Class ka link.<br>Poora <span class="hl">course</span>.</h1>
        <p class="lede" data-hero>
          Skillshare ka koi class kholna ho? Link paste karein aur poora course
          yahin chala kar dekhein ya download kar lein — HD quality, har language ke
          subtitles. Koi Skillshare plan nahi chahiye.
        </p>
        <div class="cta" data-hero>
          <a class="btn btn-primary btn-lg" href="<?= $logged ? '/app' : '/signup' ?>">
            <?= $logged ? 'Open the app' : 'Start free' ?>
          </a>
          <a class="btn btn-ghost btn-lg" href="#how">Dekhein kaise chalta hai</a>
        </div>
        <div class="trust" data-hero>
          <span><b>1</b> link</span>
          <span>·</span>
          <span><b>27</b> lessons ek click mein</span>
          <span>·</span>
          <span>koi extension nahi</span>
        </div>
      </div>

      <div class="mock-wrap">
        <div class="mock">
          <div class="bar">
            <i></i><i></i><i></i>
            <span class="url">copyclass.app/app</span>
          </div>
          <div class="body">
            <div class="paste">
              <span class="mono">skillshare.com/classes/coding-101-python…</span>
              <span class="go">Fetch</span>
            </div>

            <div style="margin-top:14px">
              <div class="lesson">
                <span class="thumb"></span>
                <span style="flex:1"><span class="l1" style="display:block"></span><span class="l2" style="display:block"></span></span>
                <span class="tiny">4:12</span>
              </div>
              <div class="lesson">
                <span class="thumb"></span>
                <span style="flex:1"><span class="l1" style="display:block;width:58%"></span><span class="l2" style="display:block;width:34%"></span></span>
                <span class="tiny">11:38</span>
              </div>
              <div class="lesson">
                <span class="thumb"></span>
                <span style="flex:1"><span class="l1" style="display:block;width:76%"></span><span class="l2" style="display:block;width:48%"></span></span>
                <span class="tiny">8:05</span>
              </div>
            </div>

            <div class="player">
              <span class="play"></span>
              <div class="subtitle"><span>so the loop starts at zero</span></div>
              <div class="ctlbar">
                <span class="badge">1080p</span>
                <span class="track"><b></b></span>
                <span class="badge">CC</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section tight">
    <div class="shell">
      <div class="stats reveal">
        <div><b>1080p</b><span>best quality, no re-encode</span></div>
        <div><b>5</b><span>renditions, 240p to 1080p</span></div>
        <div><b>5+</b><span>subtitle languages</span></div>
        <div><b>0</b><span>extensions, logins, plans</span></div>
      </div>
    </div>
  </section>

  <section class="section" id="how">
    <div class="shell">
      <div class="center reveal" style="max-width:640px;margin:0 auto 40px">
        <span class="tag">How it works</span>
        <h2 class="h2" style="margin:10px 0 12px">Teen step, bas.</h2>
        <p class="lede">Pehle lesson tak pahunchne ka sabse chhota raasta.</p>
      </div>

      <div class="steps">
        <article class="step reveal">
          <div class="num">1</div>
          <h3 class="h3">Link paste karein</h3>
          <p>Koi bhi Skillshare class URL — slug ya id, dono chalte hain. Hum class, units aur har lesson ki thumbnail khud nikaal lete hain.</p>
        </article>
        <article class="step reveal">
          <div class="num">2</div>
          <h3 class="h3">Watch ya download</h3>
          <p>Lesson par click karein — player khul jata hai. Best quality seedha CDN se stream hoti hai, download bhi wahi file deta hai.</p>
        </article>
        <article class="step reveal">
          <div class="num">3</div>
          <h3 class="h3">Quality aur subtitles</h3>
          <p>Slow internet? 240p. Badi screen? 1080p. Subtitles player ke andar on/off — alag file download karne ki zaroorat nahi.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="section" id="features" style="background:var(--wash);border-block:1px solid var(--line)">
    <div class="shell">
      <div class="row-between reveal" style="margin-bottom:36px">
        <div>
          <span class="tag">Features</span>
          <h2 class="h2" style="margin-top:10px">Jo asal mein chahiye.</h2>
        </div>
        <p class="small" style="max-width:34ch">Koi dashboard bloat nahi — sirf woh cheezein jo course dekhne aur rakhne mein madad karti hain.</p>
      </div>

      <div class="feats">
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg></div>
          <h3 class="h3">Link se seedha</h3>
          <p>Class URL chipkayein — units, lessons, thumbnails, durations, sab ek request mein.</p>
        </article>
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="14" rx="3"/><path d="M8 22h8"/><path d="M12 18v4"/><path d="m10 9 5 2-5 2z"/></svg></div>
          <h3 class="h3">In-page player</h3>
          <p>Netflix-jaisa overlay: seek bar, 10s skip, volume, next lesson, fullscreen, keyboard shortcuts.</p>
        </article>
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24"><path d="M4 6h16"/><path d="M4 12h10"/><path d="M4 18h13"/></svg></div>
          <h3 class="h3">Quality on demand</h3>
          <p>Auto, ya 1080/720/480/360/240 par pin. Jo pick karein wahi download bhi hota hai.</p>
        </article>
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M7 12h3"/><path d="M8.5 10.5v3"/><path d="M15 11h.01"/><path d="M18 13h.01"/></svg></div>
          <h3 class="h3">Subtitles built in</h3>
          <p>Skillshare ne jo languages publish ki hain, sab player ke andar — off bhi, aur text size chhota/normal/bara.</p>
        </article>
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24"><path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M5 21h14"/></svg></div>
          <h3 class="h3">Download bhi</h3>
          <p>Ek lesson ya poora class. Best quality bina re-encode, ya chuni hui quality par chhota file.</p>
        </article>
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg></div>
          <h3 class="h3">Server-side session</h3>
          <p>Aap kabhi Skillshare login nahi karte. Cookies server par rehti hain, visitors ko sirf link chahiye.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="section" id="player">
    <div class="shell split">
      <div class="reveal">
        <span class="tag">The player</span>
        <h2 class="h2" style="margin:10px 0 12px">Quality aur subtitles,<br>ek jagah.</h2>
        <p class="lede">Gear menu ke andar teen separate panels — Quality, Speed, Subtitles. Koi selection karein to panel khud band ho jata hai, Netflix ki tarah.</p>

        <ul class="checklist">
          <li><span class="tick">✓</span><span><b>Quality pin</b><small>Auto ya fixed rendition — ABR pick chheen nahi sakta</small></span></li>
          <li><span class="tick">✓</span><span><b>Subtitles on/off</b><small>Har published language, player ke andar</small></span></li>
          <li><span class="tick">✓</span><span><b>Text size</b><small>Chhota, Normal, Bara — yaad bhi rehta hai</small></span></li>
          <li><span class="tick">✓</span><span><b>Fullscreen-safe captions</b><small>Controls ke upar baithte hain, niche nahi</small></span></li>
        </ul>
      </div>

      <div class="panel-shot reveal">
        <div class="head"><b>Settings</b><span class="tiny" style="margin-left:auto">gear</span></div>
        <div class="rows">
          <div class="menu-row"><span>Quality</span><span class="on">Auto</span></div>
          <div class="menu-row"><span>All renditions</span>
            <span class="quality-dots"><b>240</b><b>360</b><b>480</b><b>720</b><b class="sel">1080</b></span>
          </div>
          <div class="menu-row"><span>Speed</span><span class="off">1×</span></div>
          <div class="menu-row"><span>Subtitles</span><span class="off">Off</span></div>
          <div class="menu-row"><span>Aur languages</span><span class="tiny">en · de · es · pt · fr</span></div>
        </div>
      </div>
    </div>
  </section>

  <section class="section tight" id="faq">
    <div class="shell">
      <div class="center reveal" style="margin-bottom:32px">
        <span class="tag">FAQ</span>
        <h2 class="h2" style="margin-top:10px">Sawal jawab.</h2>
      </div>

      <div class="faq">
        <details class="reveal">
          <summary>Skillshare account chahiye?</summary>
          <p>Nahi. Server par ek owner session chalti hai — aap ko sirf is site ka account chahiye, Skillshare ka nahi.</p>
        </details>
        <details class="reveal">
          <summary>Download kaise hota hai?</summary>
          <p>Lesson ke download button se. Best quality muxed 1080p file seedha milti hai; koi aur quality chahiye to server us rendition ko remux kar ke bhejta hai.</p>
        </details>
        <details class="reveal">
          <summary>Kya poora class ek saath download ho sakta hai?</summary>
          <p>Haan — "Download all" chalein, sari lessons queue ho jati hain. Browser ek waqt mein kuch hi downloads maanta hai, is liye woh thoda gap se start hoti hain.</p>
        </details>
        <details class="reveal">
          <summary>Slow internet hai, kya karun?</summary>
          <p>Player ke gear menu se 240p ya 360p pin kar dein. Manual pick ABR ko band kar deta hai, to picture stable rehti hai.</p>
        </details>
        <details class="reveal">
          <summary>Subtitles player mein dikhte hain?</summary>
          <p>Haan, CC button se. Har language jo Skillshare publish karta hai — aur off option bhi. Fullscreen mein bhi caption sahi jagah rehta hai.</p>
        </details>
      </div>
    </div>
  </section>

  <section class="section tight">
    <div class="shell">
      <div class="band reveal">
        <h2 class="h2">Pehla link abhi try karein.</h2>
        <p>Account banane mein 20 second. Uske baad bas paste karte rahein.</p>
        <a class="btn btn-primary btn-lg" href="<?= $logged ? '/app' : '/signup' ?>">
          <?= $logged ? 'Open the app' : 'Create free account' ?>
        </a>
      </div>
    </div>
  </section>

</main>

<footer class="foot">
  <div class="inner">
    <div>
      <a class="brand" href="/"><span class="dot">C</span> Copyclass</a>
      <p class="tiny" style="margin-top:8px">Personal use. Apni classes, apni marzi.</p>
    </div>
    <div class="row-c tiny">
      <a href="#how">How it works</a>
      <a href="#features">Features</a>
      <a href="#faq">FAQ</a>
      <a href="/login">Log in</a>
      <a href="/admin">Admin</a>
    </div>
  </div>
</footer>

<nav id="tabbar" class="mn-dock" aria-label="Sections"></nav>

<script src="/assets/meniscus.js"></script>
<script>
(() => {
  if (!window.Meniscus) return;
  const D = Meniscus.DEFAULT_ITEMS;

  const sections = [
    { id: 'top',      label: 'Home',         short: 'Home',     accent: '#00f07e', icon: D[0].icon },
    { id: 'how',      label: 'How it works', short: 'How',      accent: '#00df76', icon: D[1].icon },
    { id: 'features', label: 'Features',     short: 'Features', accent: '#00c56b', icon: D[2].icon },
    { id: 'player',   label: 'Player',       short: 'Player',   accent: '#22d67d', icon: D[3].icon },
    { id: 'faq',      label: 'FAQ',          short: 'FAQ',      accent: '#00cd6a', icon: D[4].icon },
  ];

  const nodes = sections.map((s) => document.getElementById(s.id));
  if (nodes.some((n) => !n)) return;

  const smooth = () => !matchMedia('(prefers-reduced-motion: reduce)').matches;

  // a tap picks the section; the scrollspy keeps its hands off until the page
  // gets there, otherwise the bead is dragged backwards through every section
  let hold = 0;
  let holdY = 0;
  let glideRaf = 0;

  /* our own glide: the browser's scroll-behavior:smooth is asynchronous, so a
     second call mid-flight queues behind the first and the page arrives in a
     jolt. One frame-by-frame tween, always interruptible by the wheel. */
  const glide = (target, instant, to) => {
    cancelAnimationFrame(glideRaf);
    const from = window.scrollY;
    const delta = target - from;
    // the bead is walked along with the page, never ahead of it
    const ride = (p) => { if (to !== undefined) bars.forEach((b) => b.rideTo(to, p)); };
    const land = () => {
      document.documentElement.style.scrollBehavior = '';
      bars.forEach((b) => b.rideEnd());
      hold = 0;
    };
    if (instant || Math.abs(delta) < 2) {
      window.scrollTo({ top: target, behavior: 'instant' });
      ride(1);
      land();
      return;
    }
    // the stylesheet asks for smooth, and a smooth scrollTo started every
    // frame turns the tween into a queue of half-finished scrolls — the jolt
    document.documentElement.style.scrollBehavior = 'auto';
    const dur = Math.min(720, 300 + Math.abs(delta) * 0.2);
    const t0 = performance.now();
    // ease-in-out: an ease-out launches at full speed, which is the lurch a
    // long jump gives; this one starts and stops gently on both ends
    const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    const step = (now) => {
      const p = Math.min((now - t0) / dur, 1);
      const e = ease(p);
      window.scrollTo({ top: Math.round(from + delta * e), behavior: 'instant' });
      ride(e);
      if (p < 1) glideRaf = requestAnimationFrame(step);
      else land();
    };
    glideRaf = requestAnimationFrame(step);
  };

  const takeOver = () => {
    cancelAnimationFrame(glideRaf);
    document.documentElement.style.scrollBehavior = '';
    bars.forEach((b) => b.rideEnd());
    hold = 0;
  };
  addEventListener('wheel', takeOver, { passive: true });
  addEventListener('touchstart', takeOver, { passive: true });

  const go = (i) => {
    const el = nodes[i];
    if (!el) return;
    const navH = document.querySelector('.nav')?.offsetHeight || 64;
    const top = Math.max(0, el.getBoundingClientRect().top + window.scrollY - navH + (i === 0 ? 0 : 4));
    holdY = top;
    hold = performance.now() + 1400;
    bars.forEach((b) => b.rideTo(i, 0));
    glide(top, !smooth(), i);
    window.__ccReveal?.();
    setTimeout(() => window.__ccReveal?.(), smooth() ? 560 : 60);
    return true;
  };

  const bars = [];

  // bottom bar — phones: five short tabs
  const dock = document.getElementById('tabbar');
  if (dock) {
    bars.push(Meniscus.mount(dock, {
      items: sections.map((s) => ({ label: s.short, icon: s.icon, accent: s.accent })),
      value: 0,
      height: 70,
      onChange: go,
    }));
  }

  // top bar — the site's own nav, wearing the liquid surface
  const top = document.getElementById('tabbar-top');
  if (top) {
    bars.push(Meniscus.mount(top, {
      items: sections.map((s) => ({ label: s.label, icon: s.icon, accent: s.accent })),
      value: 0,
      height: 46,
      bead: 34,
      gap: 3,
      drop: 9,
      flip: true,
      inline: true,
      stiffness: 210,
      ariaLabel: 'Sections',
      onChange: go,
    }));
  }

  // the bead follows the page, not just the finger
  let queued = false;
  const sync = () => {
    queued = false;
    // let go as soon as the jump has landed; the timer is only a backstop
    if (performance.now() < hold && Math.abs(window.scrollY - holdY) > 4) return;
    const y = window.scrollY + 150;
    let active = 0;
    nodes.forEach((el, i) => {
      if (el.offsetTop <= y) active = i;
    });
    bars.forEach((b) => b.set(active));
  };
  addEventListener('scroll', () => {
    if (queued) return;
    queued = true;
    requestAnimationFrame(sync);
  }, { passive: true });
  sync();
})();
</script>

<script src="/assets/vendor/gsap.min.js"></script>
<script src="/assets/vendor/ScrollTrigger.min.js"></script>
<script src="/assets/webgl.js"></script>
<script src="/assets/motion.js"></script>

</body>
</html>