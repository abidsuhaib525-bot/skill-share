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
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/ui.css?v=3">
<link rel="stylesheet" href="/assets/scrollfx.css?v=4">
<link rel="stylesheet" href="/assets/meniscus.css">
<link rel="stylesheet" href="/assets/glassfooter.css?v=10">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%2307150f'/><circle cx='16' cy='16' r='7' fill='%2300ff84'/></svg>">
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
    <div class="shell inner">
      <div class="hero-grid">
        <div class="hero-copy">
          <h1 class="display" data-split>Class ka link.<br>Poora <span class="mark">course</span>.</h1>
          <p class="lede" data-hero>
            Skillshare ka koi bhi class — link paste karein aur poora course yahin
            dekhein ya download karein. HD quality, subtitles, aur koi Skillshare
            plan nahi chahiye.
          </p>
          <div class="cta" data-hero>
            <a class="btn btn-primary btn-lg" href="<?= $logged ? '/app' : '/signup' ?>">
              <?= $logged ? 'Open the app' : 'Start free' ?>
            </a>
            <a class="link-quiet" href="#how">Dekhein kaise chalta hai</a>
          </div>
          <ul class="hero-facts" data-hero>
            <li><b>1 link</b><span>paste karo, baaki hum karte hain</span></li>
            <li><b>1080p</b><span>HD stream, bina re-encode</span></li>
            <li><b>5+ subtitles</b><span>player ke andar, on/off</span></li>
          </ul>
        </div>

        <div class="mock-wrap">
          <div class="stage">
            <div class="mock" id="demo" role="group" aria-label="Player preview">
              <div class="demo-top">
                <span class="demo-kicker">Python for Beginners · Lesson 4 — Loops</span>
                <span class="demo-count">04 / 27</span>
              </div>
              <div class="demo-screen">
                <pre class="demo-code"><span class="c-k">for</span> lesson <span class="c-k">in</span> course:
    watch(lesson)
    keep(lesson.<span class="c-s">hd</span>)
    next_lesson()</pre>
                <div class="demo-sub" id="demo-sub"><span id="demo-sub-text">loop zero se shuru hota hai</span></div>
              </div>
              <div class="demo-bar">
                <button type="button" class="demo-ctl" id="demo-play" aria-label="Play preview">
                  <svg class="ico-play" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                  <svg class="ico-pause" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                </button>
                <span class="demo-time" id="demo-time">1:42 / 4:12</span>
                <span class="demo-track" aria-hidden="true"><i class="demo-fill" id="demo-fill"></i></span>
                <button type="button" class="demo-ctl" id="demo-q" aria-haspopup="true" aria-expanded="false" aria-controls="demo-qpop" aria-label="Quality">
                  <span id="demo-qlabel">1080p</span>
                </button>
                <button type="button" class="demo-ctl is-on" id="demo-cc" aria-haspopup="true" aria-expanded="false" aria-controls="demo-ccpop" aria-label="Subtitles">CC</button>
              </div>

              <div class="demo-pop" id="demo-qpop" role="menu" aria-label="Quality">
                <div class="demo-pop-head">Quality</div>
                <button type="button" role="menuitemradio" aria-checked="false" data-q="Auto">Auto <small>ABR</small></button>
                <button type="button" role="menuitemradio" aria-checked="true" data-q="1080p" data-label="1080p">1080p <small>HD</small></button>
                <button type="button" role="menuitemradio" aria-checked="false" data-q="720p">720p <small>HD</small></button>
                <button type="button" role="menuitemradio" aria-checked="false" data-q="480p">480p <small>SD</small></button>
                <button type="button" role="menuitemradio" aria-checked="false" data-q="360p">360p <small>SD</small></button>
                <button type="button" role="menuitemradio" aria-checked="false" data-q="240p">240p <small>SD</small></button>
              </div>

              <div class="demo-pop" id="demo-ccpop" role="menu" aria-label="Subtitles">
                <div class="demo-pop-head">Subtitles</div>
                <button type="button" role="menuitemradio" aria-checked="false" data-s="off">Off</button>
                <button type="button" role="menuitemradio" aria-checked="true" data-s="ur" data-text="loop zero se shuru hota hai">Roman Urdu</button>
                <button type="button" role="menuitemradio" aria-checked="false" data-s="en" data-text="the loop starts at zero">English</button>
                <button type="button" role="menuitemradio" aria-checked="false" data-s="de" data-text="die Schleife beginnt bei null">Deutsch</button>
                <button type="button" role="menuitemradio" aria-checked="false" data-s="es" data-text="el bucle empieza en cero">Español</button>
                <button type="button" role="menuitemradio" aria-checked="false" data-s="fr" data-text="la boucle commence à zéro">Français</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="ledger">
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
      <div class="how-head reveal">
        <h2 class="h2">Teen step, bas.</h2>
        <p class="lede">Pehle lesson tak pahunchne ka sabse chhota raasta.</p>
      </div>

      <div class="steps">
        <article class="step reveal">
          <div class="num">01</div>
          <div class="step-body">
            <h3 class="h3">Link paste karein</h3>
            <p>Koi bhi Skillshare class URL — slug ya id, dono chalte hain. Class, units, har lesson ki thumbnail aur duration ek hi request mein aa jate hain.</p>
          </div>
          <span class="step-chip">Paste</span>
        </article>
        <article class="step reveal">
          <div class="num">02</div>
          <div class="step-body">
            <h3 class="h3">Watch ya download</h3>
            <p>Lesson pe click karein — player khul jata hai. Best quality seedha CDN se stream hoti hai, aur download bhi wahi file deta hai.</p>
          </div>
          <span class="step-chip">Play</span>
        </article>
        <article class="step reveal">
          <div class="num">03</div>
          <div class="step-body">
            <h3 class="h3">Quality aur subtitles</h3>
            <p>Slow internet? 240p. Badi screen? 1080p. Subtitles player ke andar hi on/off — alag file download karne ki zaroorat nahi.</p>
          </div>
          <span class="step-chip">Tune</span>
        </article>
      </div>
    </div>
  </section>

  <section class="section features" id="features">
    <div class="shell">
      <div class="feat-head reveal">
        <h2 class="h2">Jo asal mein chahiye.</h2>
        <p class="small">Koi dashboard bloat nahi — sirf woh cheezein jo course dekhne aur rakhne mein madad karti hain.</p>
      </div>

      <div class="feats">
        <article class="feat feat-quality reveal" id="fq">
          <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h10"/><path d="M4 18h13"/></svg></div>
          <h3 class="h3">Quality, aapke haath.</h3>
          <p>Auto ya fixed rendition. Jo pick karein, player aur download dono wahi use karte hain — ABR beech mein quality nahi badal sakta.</p>
          <div class="qpick" role="group" aria-label="Quality demo">
            <button type="button" class="chip" data-q="240p">240p</button>
            <button type="button" class="chip" data-q="360p">360p</button>
            <button type="button" class="chip" data-q="480p">480p</button>
            <button type="button" class="chip" data-q="720p">720p</button>
            <button type="button" class="chip sel" data-q="1080p">1080p</button>
          </div>
          <div class="subline" id="qline">Pinned at 1080p — ABR off</div>
        </article>

        <article class="feat feat-subs reveal" id="fs">
          <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M7 12h3"/><path d="M8.5 10.5v3"/><path d="M15 11h.01"/><path d="M18 13h.01"/></svg></div>
          <h3 class="h3">Subtitles, andar hi andar.</h3>
          <p>Har language jo Skillshare publish karta hai — player ke andar, off bhi. Text size chhota, normal ya bara, aur choice yaad rehti hai.</p>
          <div class="subpick" role="group" aria-label="Subtitles demo">
            <button type="button" class="chip" data-s="off">Off</button>
            <button type="button" class="chip sel" data-s="English">English</button>
            <button type="button" class="chip" data-s="Deutsch">Deutsch</button>
            <button type="button" class="chip" data-s="Español">Español</button>
            <button type="button" class="chip" data-s="Português">Português</button>
            <button type="button" class="chip" data-s="Français">Français</button>
          </div>
          <div class="subline" id="sline">CC on — English</div>
        </article>

        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg></div>
          <h3 class="h3">Link se seedha</h3>
          <p>Class URL chipkayein — units, lessons, thumbnails, durations, sab ek request mein.</p>
        </article>
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="14" rx="3"/><path d="M8 22h8"/><path d="M12 18v4"/><path d="m10 9 5 2-5 2z"/></svg></div>
          <h3 class="h3">In-page player</h3>
          <p>Netflix-jaisa overlay: seek bar, 10s skip, volume, next lesson, fullscreen, keyboard shortcuts.</p>
        </article>
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M5 21h14"/></svg></div>
          <h3 class="h3">Download bhi</h3>
          <p>Ek lesson ya poora class. Best quality bina re-encode, ya chuni hui quality par chhota file.</p>
        </article>
        <article class="feat reveal">
          <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg></div>
          <h3 class="h3">Server-side session</h3>
          <p>Aap kabhi Skillshare login nahi karte. Cookies server par rehti hain, visitors ko sirf link chahiye.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="section player-sec" id="player">
    <div class="shell split">
      <div class="player-copy reveal">
        <h2 class="h2">Quality aur subtitles,<br>ek jagah.</h2>
        <p class="lede">Gear menu ke andar alag panels — Quality, Speed, Subtitles. Koi bhi selection karein to panel khud band ho jata hai, Netflix ki tarah.</p>

        <ul class="checklist">
          <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span><span><b>Quality pin</b><small>Auto ya fixed rendition — ABR pick chheen nahi sakta</small></span></li>
          <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span><span><b>Subtitles on/off</b><small>Har published language, player ke andar</small></span></li>
          <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span><span><b>Text size</b><small>Chhota, Normal, Bara — yaad bhi rehta hai</small></span></li>
          <li><span class="tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span><span><b>Fullscreen-safe captions</b><small>Controls ke upar baithte hain, neeche nahi</small></span></li>
        </ul>
      </div>

      <div class="panel-shot reveal">
        <div class="head">
          <b>Settings</b>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-2.87 1.2V21a2 2 0 1 1-4 0v-.09A1.7 1.7 0 0 0 7.2 19.4a1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.7 1.7 0 0 0 2.9 14a1.7 1.7 0 0 0-1.55-1H1.3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 2.9 8a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.7 1.7 0 0 0 7.2 3.64h.09A1.7 1.7 0 0 0 8.3 2.1V2a2 2 0 1 1 4 0v.09A1.7 1.7 0 0 0 16 3.64a1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.7 1.7 0 0 0 21 9.9v.09a1.7 1.7 0 0 0 1.55 1.3h.1a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.56 1Z" transform="translate(-0.5 -0.5) scale(0.96)"/></svg>
        </div>
        <div class="rows">
          <div class="menu-row">
            <div class="mr-top"><span>Quality</span><span class="on">1080p</span></div>
            <div class="set-pills"><span class="set-pill">240p</span><span class="set-pill">360p</span><span class="set-pill">480p</span><span class="set-pill">720p</span><span class="set-pill on">1080p</span></div>
          </div>
          <div class="menu-row">
            <div class="mr-top"><span>Speed</span><span class="on">1×</span></div>
            <div class="set-pills"><span class="set-pill">0.5×</span><span class="set-pill on">1×</span><span class="set-pill">1.25×</span><span class="set-pill">1.5×</span><span class="set-pill">2×</span></div>
          </div>
          <div class="menu-row">
            <div class="mr-top"><span>Subtitles</span><span class="on">English</span></div>
            <div class="set-pills"><span class="set-pill">Off</span><span class="set-pill on">English</span><span class="set-pill">Deutsch</span><span class="set-pill">Español</span><span class="set-pill">Português</span><span class="set-pill">Français</span></div>
          </div>
          <div class="menu-row">
            <div class="mr-top"><span>Caption size</span><span class="on">Normal</span></div>
            <div class="set-pills"><span class="set-pill">Chhota</span><span class="set-pill on">Normal</span><span class="set-pill">Bara</span></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section faq-sec" id="faq">
    <div class="shell">
      <div class="faq-grid">
        <div class="faq-head reveal">
          <h2 class="h2">Sawal jawab.</h2>
          <p class="lede">Jo sab se pehle poocha jata hai.</p>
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
    </div>
  </section>

  <section class="cta-sec">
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

<section class="ft-stage">
  <div id="glass-footer"></div>
</section>

<nav id="tabbar" class="mn-dock" aria-label="Sections"></nav>

<script>
/* hero player preview — quality and subtitle panels behave like the real app:
   picking an option updates the player and closes the panel (Netflix style) */
(() => {
  const demo = document.getElementById('demo');
  if (!demo) return;
  const q = (s) => demo.querySelector(s);

  const play = q('#demo-play');
  const time = q('#demo-time');
  const fill = q('#demo-fill');
  const qBtn = q('#demo-q');
  const qPop = q('#demo-qpop');
  const qLabel = q('#demo-qlabel');
  const ccBtn = q('#demo-cc');
  const ccPop = q('#demo-ccpop');
  const sub = q('#demo-sub');
  const subText = q('#demo-sub-text');

  const closeAll = () => {
    [[qPop, qBtn], [ccPop, ccBtn]].forEach(([pop, btn]) => {
      pop.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
    });
  };

  const toggle = (pop, btn) => {
    const open = pop.classList.contains('open');
    closeAll();
    if (!open) {
      pop.classList.add('open');
      btn.setAttribute('aria-expanded', 'true');
    }
  };

  qBtn.addEventListener('click', (e) => { e.stopPropagation(); toggle(qPop, qBtn); });
  ccBtn.addEventListener('click', (e) => { e.stopPropagation(); toggle(ccPop, ccBtn); });
  document.addEventListener('click', (e) => { if (!demo.contains(e.target)) closeAll(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });

  qPop.querySelectorAll('button').forEach((b) => {
    b.addEventListener('click', () => {
      qPop.querySelectorAll('button').forEach((x) => x.setAttribute('aria-checked', 'false'));
      b.setAttribute('aria-checked', 'true');
      qLabel.textContent = b.dataset.label || 'Auto';
      closeAll();
    });
  });

  ccPop.querySelectorAll('button').forEach((b) => {
    b.addEventListener('click', () => {
      ccPop.querySelectorAll('button').forEach((x) => x.setAttribute('aria-checked', 'false'));
      b.setAttribute('aria-checked', 'true');
      const on = b.dataset.s !== 'off';
      ccBtn.classList.toggle('is-on', on);
      sub.classList.toggle('is-off', !on);
      if (on) subText.textContent = b.dataset.text || '';
      closeAll();
    });
  });

  // tiny playback preview: 4:12 lesson, starts at 1:42
  const total = 252;
  let pos = 102;
  let timer = 0;
  const fmt = (s) => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');
  const paint = () => {
    fill.style.transform = 'scaleX(' + (pos / total).toFixed(4) + ')';
    time.textContent = fmt(pos) + ' / ' + fmt(total);
  };
  play.addEventListener('click', () => {
    const on = !play.classList.contains('is-playing');
    play.classList.toggle('is-playing', on);
    play.setAttribute('aria-label', on ? 'Pause preview' : 'Play preview');
    if (on) {
      timer = setInterval(() => {
        pos += 1;
        if (pos >= total) {
          pos = 0;
          play.classList.remove('is-playing');
          play.setAttribute('aria-label', 'Play preview');
          clearInterval(timer);
        }
        paint();
      }, 1000);
    } else {
      clearInterval(timer);
    }
  });
  paint();
})();

/* feature card demos — quality pin and subtitle pick */
(() => {
  const qCard = document.getElementById('fq');
  if (qCard) {
    const line = qCard.querySelector('#qline');
    qCard.querySelectorAll('.qpick .chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        qCard.querySelectorAll('.qpick .chip').forEach((c) => c.classList.remove('sel'));
        chip.classList.add('sel');
        line.textContent = 'Pinned at ' + chip.dataset.q + ' — ABR off';
      });
    });
  }
  const sCard = document.getElementById('fs');
  if (sCard) {
    const line = sCard.querySelector('#sline');
    sCard.querySelectorAll('.subpick .chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        sCard.querySelectorAll('.subpick .chip').forEach((c) => c.classList.remove('sel'));
        chip.classList.add('sel');
        const v = chip.dataset.s;
        line.textContent = v === 'off' ? 'CC off — captions hidden' : 'CC on — ' + v;
      });
    });
  }
})();
</script>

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
    window.__ccScrollFx?.();
    setTimeout(() => {
      window.__ccReveal?.();
      window.__ccScrollFx?.();
    }, smooth() ? 560 : 60);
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
<script src="/assets/motion.js?v=4"></script>
<script src="/assets/scrollfx.js?v=4"></script>
<script type="module" src="/assets/glassfooter.js?v=14"></script>

</body>
</html>
