<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$user = Users::requirePage();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>App · Copyclass</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/ui.css?v=6">
<style>
  /* Player chrome only — stays dark inside the light app: forest ink, mint signal.
     Page chrome lives in assets/app.css. Everything is scoped to the modal so
     nothing here can leak onto the app page. */
  #modal {
    position: fixed; inset: 0; z-index: 50;
    background: rgba(4, 11, 8, .9); backdrop-filter: blur(6px);
    display: flex; align-items: center; justify-content: center; padding: 20px;
  }
  #modal .player {
    width: min(1180px, 100%); background: #07150f; color: #f3fbf6;
    border: 1px solid rgba(255, 255, 255, .12); border-radius: 18px; overflow: hidden;
    box-shadow: 0 44px 110px rgba(0, 0, 0, .72);
  }
  #modal .phead {
    display: flex; align-items: center; gap: 10px;
    padding: 12px 16px; border-bottom: 1px solid rgba(255, 255, 255, .1);
    background: #0c1f16;
  }
  #modal .phead .t {
    flex: 1; min-width: 0; font-family: var(--font-display); font-size: 14.5px; font-weight: 700;
    letter-spacing: -.01em; color: #fff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  #modal .pmsg { font-size: 11.5px; font-weight: 600; color: #a8c0b2; white-space: nowrap; }
  #modal .pmsg.bad { color: #ff9d96; }
  #modal a.btn {
    display: inline-flex; align-items: center; height: 34px; padding: 0 15px;
    border-radius: 999px; background: #00ff84; color: #07150f;
    font: inherit; font-size: 12.5px; font-weight: 800; text-decoration: none;
    transition: background .18s ease;
  }
  #modal a.btn:hover { background: #6bffb5; }
  #modal a.btn.ghost { background: rgba(255, 255, 255, .08); color: #e7f3ec; }
  #modal a.btn.ghost:hover { background: rgba(255, 255, 255, .17); }
  #modal a.btn[hidden] { display: none; }
  #modal .pclose {
    background: rgba(255, 255, 255, .08); color: #a8c0b2; border: 0; border-radius: 9px;
    width: 32px; height: 32px; font-size: 13px; line-height: 1; cursor: pointer; padding: 0;
    transition: background .18s ease, color .18s ease;
  }
  #modal .pclose:hover { color: #fff; background: rgba(255, 255, 255, .16); }

  #modal .stage { position: relative; background: #000; aspect-ratio: 16/9; }
  #modal .stage::before { content: none; }   /* no hero slab on the video, ever */
  #modal .stage video { display: block; width: 100%; height: 100%; background: #000; outline: none; }

  #modal .pbig {
    position: absolute; inset: 0; display: grid; place-items: center;
    pointer-events: none; opacity: 0; transition: opacity .18s;
  }
  #modal .pbig.show { opacity: 1; }
  #modal .pbig svg { width: 76px; height: 76px; fill: rgba(255, 255, 255, .94); filter: drop-shadow(0 6px 22px rgba(0, 0, 0, .7)); }

  #modal .ctl {
    position: absolute; inset: auto 0 0 0; padding-top: 44px;
    background: linear-gradient(to top, rgba(4, 11, 8, .94), rgba(4, 11, 8, .55) 58%, transparent);
    opacity: 1; transition: opacity .22s;
  }
  #modal .ctl.hide { opacity: 0; pointer-events: none; }

  #modal .pbar-wrap { padding: 0 16px; }
  #modal .pbar { position: relative; height: 16px; display: flex; align-items: center; cursor: pointer; touch-action: none; }
  #modal .pbar .track {
    position: relative; width: 100%; height: 4px; border-radius: 3px;
    background: rgba(255, 255, 255, .24); transition: height .12s;
  }
  #modal .pbar:hover .track, #modal .pbar.drag .track { height: 6px; }
  #modal .pbar .buf, #modal .pbar .fill { position: absolute; top: 0; bottom: 0; left: 0; border-radius: 3px; width: 0; }
  #modal .pbar .buf { background: rgba(255, 255, 255, .36); }
  #modal .pbar .fill { background: #00ff84; }
  #modal .pbar .knob {
    position: absolute; top: 50%; left: 0; width: 13px; height: 13px; margin: -6.5px 0 0 -6.5px;
    border-radius: 50%; background: #fff; box-shadow: 0 0 0 4px rgba(0, 255, 132, .24);
    opacity: 0; transition: opacity .12s; pointer-events: none;
  }
  #modal .pbar:hover .knob, #modal .pbar.drag .knob { opacity: 1; }

  #modal .prow { display: flex; align-items: center; gap: 2px; padding: 2px 10px 8px; }
  #modal .pbtn {
    background: none; border: 0; color: #e3f0e9; width: 36px; height: 36px;
    border-radius: 8px; display: grid; place-items: center;
    cursor: pointer; font: inherit; font-size: 13px; font-weight: 700; padding: 0;
    transition: background .15s ease, color .15s ease;
  }
  #modal .pbtn:hover { background: rgba(255, 255, 255, .12); color: #fff; }
  #modal .pbtn:disabled { opacity: .35; cursor: default; background: none; }
  #modal .pbtn svg { width: 21px; height: 21px; fill: currentColor; }
  #modal .pqual {
    font-size: 11px; font-weight: 700; letter-spacing: .02em;
    color: #a8c0b2; background: rgba(255, 255, 255, .09); border-radius: 5px;
    padding: 3px 7px; margin: 0 4px; white-space: nowrap;
  }
  #modal .pqual.lock { color: #00ff84; background: rgba(0, 255, 132, .12); }
  #modal .ptime {
    font-size: 12.5px; font-weight: 600; color: #c7d8ce; font-variant-numeric: tabular-nums;
    margin: 0 6px; white-space: nowrap;
  }
  #modal .pspacer { flex: 1; }
  #modal .pvolwrap { display: flex; align-items: center; gap: 4px; }
  #modal .pvol {
    -webkit-appearance: none; appearance: none; width: 72px; height: 4px;
    border-radius: 3px; background: rgba(255, 255, 255, .26); outline: none; cursor: pointer;
  }
  #modal .pvol::-webkit-slider-thumb {
    -webkit-appearance: none; width: 12px; height: 12px; border-radius: 50%;
    background: #fff; cursor: pointer;
  }
  #modal .pvol::-moz-range-thumb { width: 12px; height: 12px; border: 0; border-radius: 50%; background: #fff; }

  #modal .pmenu {
    position: absolute; bottom: 52px; right: 12px; z-index: 3;
    background: #0c1f16; border: 1px solid rgba(255, 255, 255, .14); border-radius: 12px;
    padding: 5px; min-width: 184px; max-height: 60vh; overflow-y: auto;
    box-shadow: 0 20px 52px rgba(0, 0, 0, .7);
  }
  #modal .pmenu .mh {
    font-size: 10.5px; text-transform: uppercase; letter-spacing: .08em;
    color: #8fa79a; padding: 7px 9px 5px; font-weight: 800;
  }
  #modal .pmenu button {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    width: 100%; background: none; border: 0; color: #e7f3ec; font: inherit;
    font-size: 13px; font-weight: 600; padding: 8px 9px; border-radius: 7px; cursor: pointer; text-align: left;
  }
  #modal .pmenu button:hover { background: rgba(255, 255, 255, .09); }
  #modal .pmenu button.on { color: #00ff84; font-weight: 700; }
  #modal .pmenu .sub { font-size: 11px; color: #8fa79a; font-weight: 400; margin-left: auto; }
  #modal .pmenu .mback {
    font-weight: 700; font-size: 13px; color: #fff;
    border-bottom: 1px solid rgba(255, 255, 255, .1); border-radius: 0;
    margin-bottom: 3px; padding-bottom: 9px;
  }
  #modal .pmenu .tick { color: #00ff84; font-weight: 700; }

  video::cue { background: transparent; color: transparent; }   /* overlay paints cues */

  /* ---- subtitle overlay: cues painted in DOM so they scale with the stage ---- */
  #psubs {
    position: absolute; left: 6%; right: 6%; bottom: 92px; z-index: 2;
    display: flex; flex-direction: column; align-items: center; gap: 4px;
    pointer-events: none; text-align: center;
    transition: bottom .2s ease;
  }
  #psubs.low { bottom: 26px; }           /* controls hidden: settle back down */
  #psubs .line {
    display: inline-block; max-width: 100%;
    background: rgba(4, 11, 8, .8); color: #fff;
    border-radius: 5px; padding: 3px 10px;
    font: 600 17px/1.42 ui-sans-serif, system-ui, sans-serif;
    text-wrap: balance;
  }
  #psubs.sm .line { font-size: 14px; }
  #psubs.lg .line { font-size: 21px; }

  /* fullscreen must actually fill the screen, or cues and controls fall outside */
  #modal .player:fullscreen, #modal .player:-webkit-full-screen, #modal .player.fakefs {
    width: 100vw; height: 100vh; max-width: none;
    border: 0; border-radius: 0; display: flex; flex-direction: column;
  }
  #modal .player:fullscreen .stage, #modal .player:-webkit-full-screen .stage, #modal .player.fakefs .stage {
    flex: 1 1 auto; aspect-ratio: auto; min-height: 0;
  }
  #modal .player:fullscreen .phead, #modal .player:-webkit-full-screen .phead, #modal .player.fakefs .phead { flex: 0 0 auto; }
  #modal .player.fakefs { position: fixed; inset: 0; z-index: 70; }

  #modal .pload {
    position: absolute; inset: 0; z-index: 4;
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px;
    background: rgba(4, 11, 8, .62); backdrop-filter: blur(2px);
  }
  #modal .pload[hidden] { display: none; }
  #modal .pload .spinner { width: 34px; height: 34px; border-width: 3px; border-color: rgba(255, 255, 255, .16); border-top-color: #00ff84; }
  #modal .pload-t { font-size: .82rem; font-weight: 700; letter-spacing: -.01em; color: #e7f3ec; }

  @media (max-width: 640px) {
    #modal { padding: 10px; }
    #modal .player { border-radius: 14px; }
    #modal .phead { padding: 10px 12px; }
    #modal .pvol { width: 52px; }
  }
</style>
<link rel="stylesheet" href="/assets/app.css?v=7">
</head>
<body class="ui">

<div id="splash" class="splash-auto" aria-hidden="true">
  <div class="sp-panel mint"></div>
  <div class="sp-panel"></div>
  <div class="sp-inner">
    <div class="sp-mark">C</div>
    <div class="sp-word">Copyclass</div>
    <div class="sp-bar"><i></i></div>
  </div>
</div>

<header class="nav app-nav">
  <div class="inner">
    <a class="brand" href="/"><span class="dot">C</span> Copyclass</a>
    <nav class="links">
      <a href="/app">App</a>
      <a href="/#how">How it works</a>
      <a href="/#faq">FAQ</a>
    </nav>
    <span class="spacer"></span>
    <span class="who"><i><?= htmlspecialchars(strtoupper(substr($user['name'] ?: $user['email'], 0, 1))) ?></i><?= htmlspecialchars($user['name']) ?></span>
    <a class="btn btn-ghost btn-sm" href="/logout">Log out</a>
  </div>
</header>

<div class="wrap app-shell">
  <div class="page-top">
    <div>
      <h1>Class link</h1>
      <p class="sub">Skillshare class URL paste karein — lessons yahin dekhein, download bhi karein.</p>
    </div>
  </div>

  <div class="card">
    <h2>Status</h2>
    <div class="row" style="margin-top:0">
      <span id="engine" class="pill">checking…</span>
      <span id="auth" class="pill">cookies: checking…</span>
      <span id="enc" class="pill">ffmpeg: checking…</span>
      <button class="ghost" id="recheck" type="button">Re-check</button>
    </div>
  </div>

  <div class="card">
    <h2>Class link</h2>
    <input id="url" type="text" placeholder="https://www.skillshare.com/en/classes/class-name/1234567890" autocomplete="off">
    <div class="row">
      <button id="fetch" type="button">Fetch lessons</button>
      <span class="msg" id="fetchMsg"></span>
    </div>
    <div class="fetch-load hidden" id="fetchLoad" role="status" aria-live="polite">
      <span class="spinner" aria-hidden="true"></span>
      <span class="fetch-load-t"><b>Class padhi ja rahi hai…</b><small>Units, lessons aur thumbnails aa rahe hain.</small></span>
    </div>
  </div>

  <div class="card hidden" id="result">
    <div class="class-head">
      <img id="cover" alt="" class="hidden">
      <div class="info">
        <p class="class-title" id="classTitle"></p>
        <p class="class-meta" id="classMeta"></p>
      </div>
    </div>
    <div class="row dl-row" style="margin:0 0 14px">
      <select id="gq" title="default quality"><option value="best">Best quality (fast)</option></select>
      <select id="allMode" title="ZIP contents">
        <option value="withres">ZIP — with resources</option>
        <option value="nores">ZIP — without resources</option>
        <option value="res">Resources only (ZIP)</option>
      </select>
      <button id="all" type="button">Download all (ZIP)</button>
      <span class="msg" id="allMsg"></span>
      <span class="note hidden" id="noFfmpeg">quality options ke liye ffmpeg chahiye — abhi sirf best available hai</span>
    </div>
    <div class="grid" id="lessons"></div>
  </div>
</div>

<div class="modal hidden" id="modal">
  <div class="player" id="pwrap">
    <div class="phead">
      <span class="t" id="ptitle"></span>
      <span class="pmsg" id="pmsg"></span>
      <a class="btn ghost" id="pres" href="#" data-dl hidden>Resources</a>
      <a class="btn" id="pdl" href="#" data-dl>Download</a>
      <button class="pclose" id="pclose" type="button" title="Close (Esc)">✕</button>
    </div>

    <div class="stage" id="pstage">
      <video id="pvideo" playsinline preload="metadata"></video>
      <div id="psubs" class="psubs sm"></div>
      <div class="pbig" id="pbig"></div>
      <div class="pload" id="pload" hidden>
        <span class="spinner" aria-hidden="true"></span>
        <span class="pload-t" id="ploadT">Video load ho raha hai…</span>
      </div>

      <div class="ctl" id="pctl">
        <div class="pbar-wrap">
          <div class="pbar" id="pbar">
            <div class="track"><div class="buf" id="pbuf"></div><div class="fill" id="pfill"></div></div>
            <div class="knob" id="pknob"></div>
          </div>
        </div>
        <div class="prow">
          <button class="pbtn" id="pplay" type="button" title="Play / pause (space)"></button>
          <button class="pbtn" id="pback" type="button" title="Back 10s (left arrow)"></button>
          <button class="pbtn" id="pfwd" type="button" title="Forward 10s (right arrow)"></button>
          <div class="pvolwrap">
            <button class="pbtn" id="pmute" type="button" title="Mute (m)"></button>
            <input class="pvol" id="pvol" type="range" min="0" max="1" step="0.01" value="1" title="Volume">
          </div>
          <span class="ptime" id="ptime">0:00 / 0:00</span>
          <span class="pspacer"></span>
          <span class="pqual" id="pqual"></span>
          <button class="pbtn" id="pnext" type="button" title="Next lesson">&#9197;</button>
          <button class="pbtn" id="pcc" type="button" title="Subtitles (c)">CC</button>
          <button class="pbtn" id="pgear" type="button" title="Settings"></button>
          <button class="pbtn" id="pfs" type="button" title="Fullscreen (f)"></button>
        </div>
        <div class="pmenu hidden" id="pccmenu"></div>
        <div class="pmenu hidden" id="pgearmenu"></div>
      </div>
    </div>
  </div>
</div>

<script src="/assets/vendor/gsap.min.js"></script>
<script src="/assets/pagefx.js"></script>
<script>
(() => {
  const $ = (s) => document.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  let lessons = [];
  let resources = [];
  let currentUrl = '';
  let title = '';
  let hasFfmpeg = false;
  const metaCache = new Map();

  const setMsg = (el, text, kind = '') => {
    el.textContent = text;
    el.className = (el.className.includes(' pmsg') ? 'pmsg' : 'msg') + (kind ? ' ' + kind : '');
  };

  async function health() {
    try {
      const d = await (await fetch('api.php?a=health')).json();

      const eng = $('#engine');
      if (d.backend === 'python') {
        eng.textContent = 'chrome TLS · cloudflare ok';
        eng.className = 'pill live';
      } else {
        eng.textContent = 'plain curl · cloudflare block karega';
        eng.className = 'pill bad';
      }

      const auth = $('#auth');
      if (d.cookies === 'live') {
        auth.textContent = 'server online';
        auth.className = 'pill live';
      } else if (d.cookies === 'missing') {
        auth.textContent = 'cookies nahi hain';
        auth.className = 'pill warn';
      } else if (d.cookies === 'blocked') {
        auth.textContent = 'cloudflare blocked';
        auth.className = 'pill bad';
      } else {
        auth.textContent = 'cookies: ' + d.cookies;
        auth.className = 'pill warn';
      }

      hasFfmpeg = !!d.ffmpeg;
      const enc = $('#enc');
      enc.textContent = hasFfmpeg ? 'ffmpeg · quality + audio ok' : 'ffmpeg missing · best only';
      enc.className = 'pill ' + (hasFfmpeg ? 'live' : 'warn');
      $('#noFfmpeg').classList.toggle('hidden', hasFfmpeg);
    } catch (e) {
      $('#engine').textContent = 'server se baat nahi hui';
      $('#engine').className = 'pill bad';
    }
  }

  async function meta(sid) {
    if (metaCache.has(sid)) return metaCache.get(sid);
    const p = fetch('api.php?a=meta&sid=' + encodeURIComponent(sid))
      .then((r) => r.json())
      .then((d) => { if (!d.ok) throw new Error(d.error || 'meta fail'); return d; });
    metaCache.set(sid, p);
    return p;
  }

  async function primeQualities() {
    if (!lessons.length || !hasFfmpeg) return;
    try {
      const d = await meta(lessons[0].id);
      $('#gq').innerHTML = '<option value="best">Best quality (fast)</option>' +
        d.qualities.map((q) => `<option value="${q.height}">${esc(q.label)}</option>`).join('');
    } catch (e) { /* selector stays on best */ }
  }

  const downloadUrl = (l, q) => 'api.php?a=dl&sid=' + encodeURIComponent(l.id) +
    '&q=' + encodeURIComponent(q) + '&n=' + encodeURIComponent(l.title);

  const subUrl = (l, lang, fmt) => 'api.php?a=sub&sid=' + encodeURIComponent(l.id) +
    '&lang=' + encodeURIComponent(lang) + '&fmt=' + fmt + '&n=' + encodeURIComponent(l.title);

  const resUrl = (sid) => 'api.php?a=dl_res&url=' + encodeURIComponent(currentUrl) +
    (sid ? '&sid=' + encodeURIComponent(sid) : '');

  // Downloads navigate a hidden iframe: success is an attachment (stays on
  // the app), and an error response never replaces the page or saves as a file.
  function triggerDownload(url) {
    let frame = document.getElementById('dlFrame');
    if (!frame) {
      frame = document.createElement('iframe');
      frame.id = 'dlFrame';
      frame.name = 'dlFrame';
      frame.style.display = 'none';
      frame.setAttribute('aria-hidden', 'true');
      frame.tabIndex = -1;
      document.body.append(frame);
    }
    frame.src = url + (url.includes('?') ? '&' : '?') + '_=' + Date.now();
  }

  document.addEventListener('click', (e) => {
    const a = e.target && e.target.closest ? e.target.closest('a[data-dl]') : null;
    if (!a) return;
    e.preventDefault();
    const href = a.getAttribute('href');
    if (href && href !== '#') triggerDownload(href);
  });

  /* ---------------- player ---------------- */

  const video = () => $('#pvideo');

  const ICON = {
    play: '<svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>',
    pause: '<svg viewBox="0 0 24 24"><path d="M6 4h4v16H6zM14 4h4v16h-4z"/></svg>',
    back: '<span style="font-size:11px">10</span>',
    fwd: '<span style="font-size:11px">10</span>',
    vol: '<svg viewBox="0 0 24 24"><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z"/></svg>',
    mute: '<svg viewBox="0 0 24 24"><path d="M3 9v6h4l5 5V4L7 9H3zm18.4 3 2.1-2.1-1.4-1.4L20 10.6l-2.1-2.1-1.4 1.4L18.6 12l-2.1 2.1 1.4 1.4L20 13.4l2.1 2.1 1.4-1.4z"/></svg>',
    gear: '<svg viewBox="0 0 24 24"><path d="M12 15.5A3.5 3.5 0 1 1 12 8.5a3.5 3.5 0 0 1 0 7zm8.9-2.6.1-1.9-2.1-.5a6.9 6.9 0 0 0-.6-1.5l1.1-1.9-1.5-1.5-1.9 1.1a6.9 6.9 0 0 0-1.5-.6L14 2.9 12 2.8l-1.9.1-.5 2.1a6.9 6.9 0 0 0-1.5.6L6.2 4.5 4.7 6l1.1 1.9a6.9 6.9 0 0 0-.6 1.5l-2.1.5.1 1.9 2.1.5a6.9 6.9 0 0 0 .6 1.5l-1.1 1.9 1.5 1.5 1.9-1.1a6.9 6.9 0 0 0 1.5.6l.5 2.1 1.9.1 1.9-.1.5-2.1a6.9 6.9 0 0 0 1.5-.6l1.9 1.1 1.5-1.5-1.1-1.9a6.9 6.9 0 0 0 .6-1.5z"/></svg>',
    fs: '<svg viewBox="0 0 24 24"><path d="M7 14H5v5h5v-2H7zm0-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2zM14 5v2h3v3h2V5z"/></svg>',
    exit: '<svg viewBox="0 0 24 24"><path d="M9 14H5v2h4v4h2v-6zm6-8h-2v6h6v-2h-4z"/></svg>',
  };

  let hls = null;
  let hlsLoader = null;
  let playSeq = 0;
  let currentLesson = null;
  let currentData = null;
  let currentMode = null;
  let subLang = null;
  let speed = 1;
  let hideTimer = 0;
  let dragging = false;

  // A Chromium built without proprietary codecs answers "" to every H.264 probe.
  // Detect that before handing the manifest to hls.js, otherwise it fails with
  // manifestIncompatibleCodecsError and looks like a broken stream.
  let mseProbe = null;

  /**
   * Codec capability, tested rather than declared.
   *
   * Some Chromium builds answer false to every MediaSource.isTypeSupported() call
   * while still decoding H.264 perfectly well, which would wrongly send a capable
   * browser down the progressive path. The only authority is a real MediaSource:
   * opening one and calling addSourceBuffer() throws NotSupportedError when the
   * codec genuinely is not there.
   */
  function supportsMse() {
    if (mseProbe) return mseProbe;

    mseProbe = new Promise((resolve) => {
      if (!window.MediaSource) return resolve(false);
      if (MediaSource.isTypeSupported && MediaSource.isTypeSupported('video/mp4; codecs="avc1.42E01E,mp4a.40.2"')) {
        return resolve(true);
      }

      let ms;
      try {
        ms = new MediaSource();
      } catch (e) {
        return resolve(false);
      }

      const url = URL.createObjectURL(ms);
      const probe = document.createElement('video');
      let settled = false;

      const done = (ok) => {
        if (settled) return;
        settled = true;
        clearTimeout(timer);
        try { URL.revokeObjectURL(url); } catch (e) { /* already gone */ }
        probe.removeAttribute('src');
        resolve(ok);
      };

      const timer = setTimeout(() => done(false), 2500);

      ms.addEventListener('sourceopen', () => {
        try {
          ms.addSourceBuffer('video/mp4;codecs="avc1.42E01E"');
          done(true);
        } catch (e) {
          done(false);
        }
      });

      probe.src = url;
      probe.load();
    });

    return mseProbe;
  }

  function canPlayProgressive() {
    return document.createElement('video').canPlayType('video/mp4; codecs="avc1.42E01E"') !== '';
  }

  const HLS_SOURCES = [
    'assets/hls.min.js',                                        // vendored: no CDN, no blocked host
    'https://cdn.jsdelivr.net/npm/hls.js@1/dist/hls.min.js',    // last resort
  ];

  function loadScript(src) {
    return new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = src;
      s.async = true;
      s.onload = resolve;
      s.onerror = () => reject(new Error('load failed: ' + src));
      document.head.append(s);
    });
  }

  function loadHls() {
    if (window.Hls) return Promise.resolve(window.Hls);
    if (hlsLoader) return hlsLoader;

    hlsLoader = HLS_SOURCES.reduce(
      (chain, src) => chain.catch(() => loadScript(src).then(() => {
        if (window.Hls) return window.Hls;
        // a stale cached script can report loaded without defining anything
        return loadScript(src + (src.includes('?') ? '&' : '?') + 'r=' + Date.now()).then(() => {
          if (!window.Hls) throw new Error('hls.js missing after ' + src);
          return window.Hls;
        });
      })),
      Promise.reject(new Error('start'))
    );

    // a failed chain must not poison later attempts
    hlsLoader.catch(() => { hlsLoader = null; });

    return hlsLoader;
  }

  function killHls() {
    if (hls) { hls.destroy(); hls = null; }
  }

  function fmt(sec) {
    if (!isFinite(sec) || sec < 0) return '0:00';
    const t = Math.floor(sec);
    const h = Math.floor(t / 3600);
    const m = Math.floor((t % 3600) / 60);
    const s = t % 60;
    return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(s).padStart(2, '0');
  }

  function pmsg(text, bad) {
    const el = $('#pmsg');
    el.textContent = text || '';
    el.className = 'pmsg' + (bad ? ' bad' : '');
  }

  function loadShow(text) {
    const el = $('#pload');
    const t = $('#ploadT');
    if (!el) return;
    if (t && text) t.textContent = text;
    el.hidden = false;
  }

  function loadHide() {
    const el = $('#pload');
    if (el) el.hidden = true;
  }

  /* ---- description of what this browser can actually play ---- */

  /**
   * Chrome/Edge/Firefox report "maybe" for HLS without shipping an HLS engine,
   * so only "probably" can be trusted to demux a playlist natively (Safari).
   */
  function nativeHls(v) {
    return (v.canPlayType('application/vnd.apple.mpegurl') || '').toLowerCase() === 'probably';
  }

  function attach(data, adaptive) {
    const v = video();

    currentMode = 'progressive';

    if (nativeHls(v)) {
      v.src = data.hls;
      v.play().catch(() => {});
      currentMode = 'native';
      setBadge('SRC', false);
      return 'native';
    }

    if (!adaptive) {
      v.src = data.mp4;
      v.play().catch(() => {});
      setBadge('SRC', false);
      return canPlayProgressive() ? 'progressive' : 'unsupported';
    }

    currentMode = 'hls';
    return startHls(data.hls, 0);
  }

  /* ---- menus ---- */

  let qualityLock = null;
  let gearPanel = 'main';          // main · quality · speed · subs

  function closeMenus(except) {
    ['#pccmenu', '#pgearmenu'].forEach((sel) => {
      if (sel !== except) $(sel).classList.add('hidden');
    });
    if (except !== '#pgearmenu') gearPanel = 'main';
  }

  function renderMenu(el, rows) {
    el.innerHTML = rows.join('');
  }

  const tick = (on) => (on ? '<span class="tick">✓</span>' : '');
  const head = (text, back) => back
    ? '<button type="button" class="mback" data-back="1"><span>‹ ' + esc(text) + '</span></button>'
    : '<div class="mh">' + esc(text) + '</div>';

  const currentSubName = () => {
    if (!subLang) return 'Off';
    const meta = (currentData?.subtitles || []).find((s) => s.lang === subLang);
    return meta ? meta.name : subLang;
  };

  const currentQualityName = () => (qualityLock ? qualityLock + 'p' : 'Auto');
  const currentSpeedName = () => (speed === 1 ? 'Normal' : speed + '×');

  /** Netflix-style: one panel of categories, each opening its own list. */
  function buildGearMenu() {
    const el = $('#pgearmenu');
    const rows = [];

    if (gearPanel === 'main') {
      rows.push(head('Settings'));
      rows.push('<button type="button" data-open="quality"><span>Quality</span><span class="sub">' +
        esc(currentQualityName()) + '</span></button>');
      rows.push('<button type="button" data-open="speed"><span>Speed</span><span class="sub">' +
        esc(currentSpeedName()) + '</span></button>');
      rows.push('<button type="button" data-open="subs"><span>Subtitles</span><span class="sub">' +
        esc(currentSubName()) + '</span></button>');
    }

    if (gearPanel === 'quality') {
      rows.push(head('Quality', true));
      // The server knows every rendition in the signed manifest, so the list comes
      // from there, not from hls.levels.
      const qs = (currentData?.qualities || []).slice().sort((a, b) => b.height - a.height);

      rows.push('<button type="button" data-q="auto"' + (qualityLock ? '' : ' class="on"') +
        '><span>Auto <span class="sub">network ke hisaab se</span></span>' + tick(!qualityLock) + '</button>');

      for (const q of qs) {
        const on = String(q.height) === qualityLock;
        const lvl = hls && hls.levels ? hls.levels.find((l) => l.height === q.height) : null;
        const rate = lvl ? ' <span class="sub">' + (lvl.bitrate / 1000 | 0) + ' kbps</span>' : '';
        rows.push('<button type="button" data-q="' + q.height + '"' + (on ? ' class="on"' : '') +
          '><span>' + esc(q.label || (q.height + 'p')) + rate + '</span>' + tick(on) + '</button>');
      }

      if (!qs.length) {
        rows.push('<div class="mh" style="text-transform:none;letter-spacing:0">quality list server se nahi mili</div>');
      }
    }

    if (gearPanel === 'speed') {
      rows.push(head('Speed', true));
      for (const r of [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2]) {
        const on = r === speed;
        rows.push('<button type="button" data-speed="' + r + '"' + (on ? ' class="on"' : '') +
          '><span>' + (r === 1 ? 'Normal' : r + '×') + '</span>' + tick(on) + '</button>');
      }
    }

    if (gearPanel === 'subs') {
      rows.push(head('Subtitles', true));
      rows.push(subtitleRows());
      rows.push('<div class="mh">Text size</div>');
      for (const [k, label] of Object.entries(SUB_SIZES)) {
        rows.push('<button type="button" data-size="' + k + '"' + (subSize === k ? ' class="on"' : '') +
          '><span>' + esc(label) + '</span>' + tick(subSize === k) + '</button>');
      }
    }

    renderMenu(el, rows);
    wireMenuButtons(el);
  }

  /** The CC button has its own panel: languages plus text size, no quality clutter. */
  function buildCcMenu() {
    const el = $('#pccmenu');
    renderMenu(el, [head('Subtitles'), subtitleRows()]);
    wireMenuButtons(el);
  }

  function subtitleRows() {
    const rows = [];
    const subs = currentData?.subtitles || [];

    rows.push('<button type="button" data-lang=""' + (subLang ? '' : ' class="on"') +
      '><span>Off</span>' + tick(!subLang) + '</button>');

    if (!subs.length) {
      rows.push('<div class="mh" style="text-transform:none;letter-spacing:0">is lesson ke subtitles nahi hain</div>');
    }

    for (const s of subs) {
      const on = subLang === s.lang;
      rows.push('<button type="button" data-lang="' + esc(s.lang) + '"' + (on ? ' class="on"' : '') +
        '><span>' + esc(s.name) + ' <span class="sub">' + esc(s.lang) + '</span></span>' + tick(on) + '</button>');
    }

    return rows.join('');
  }

  function wireMenuButtons(el) {
    el.querySelectorAll('button[data-back]').forEach((b) => {
      b.onclick = () => { gearPanel = 'main'; buildGearMenu(); };
    });

    el.querySelectorAll('button[data-open]').forEach((b) => {
      b.onclick = () => { gearPanel = b.dataset.open; buildGearMenu(); };
    });

    el.querySelectorAll('button[data-q]').forEach((b) => {
      b.onclick = async () => {
        closeMenus();                 // a pick closes the panel, like Netflix
        gearPanel = 'main';
        showControls();
        await setQuality(b.dataset.q);
      };
    });

    el.querySelectorAll('button[data-speed]').forEach((b) => {
      b.onclick = () => {
        speed = parseFloat(b.dataset.speed);
        video().playbackRate = speed;
        closeMenus();
        showControls();
      };
    });

    el.querySelectorAll('button[data-size]').forEach((b) => {
      b.onclick = () => {
        subSize = b.dataset.size;
        localStorage.setItem('ss.subSize', subSize);
        applySubSize();
        closeMenus();
        showControls();
      };
    });

    el.querySelectorAll('button[data-lang]').forEach((b) => {
      b.onclick = () => {
        setSubtitle(b.dataset.lang || null);
        $('#pcc').style.color = b.dataset.lang ? '#6ddf95' : '';
        closeMenus();
        showControls();
      };
    });
  }

  /**
   * Non-adaptive fallback: point the element at the server-side remux of one
   * rendition and keep the position. Used when there is no MSE at all, and as
   * the last resort when a pinned manifest cannot be built.
   */
  function swapProgressive(q) {
    const v = video();
    const at = v.currentTime || 0;
    const wasPlaying = !v.paused;

    const src = (q === 'auto' || q === 'best')
      ? currentData.mp4
      : downloadUrl(currentLesson, q) + '&stream=1';

    pmsg('quality load ho rahi hai…');

    v.addEventListener('loadedmetadata', () => {
      try { if (at) v.currentTime = Math.min(at, v.duration || at); } catch (e) { /* seek rejected */ }
      if (wasPlaying) v.play().catch(() => {});
    }, { once: true });

    v.src = src;
    v.load();
  }

  function setBadge(text, locked) {
    const el = $('#pqual');
    if (!el) return;
    el.textContent = text || '';
    el.className = 'pqual' + (locked ? ' lock' : '');
  }

  let masterText = null;

  async function getMaster() {
    if (masterText) return masterText;
    const r = await fetch(currentData.hls, { mode: 'cors' });
    if (!r.ok) throw new Error('manifest ' + r.status);
    masterText = await r.text();
    return masterText;
  }

  // EXT-X-MEDIA URIs are relative to the master, and a blob: manifest has no
  // base URL to resolve against, so they are pinned to absolute here.
  function absoluteMediaLine(line) {
    return line.replace(/URI="([^"]+)"/, (m, uri) => 'URI="' + new URL(uri, currentData.hls).href + '"');
  }

  /**
   * A master playlist carrying exactly one rendition.
   *
   * Leaving every rendition in and asking hls.js to hold one is not reliable:
   * adaptive selection takes the level back on the next fragment. Advertising a
   * single rendition removes ABR from the picture entirely — whatever the user
   * picked is what the player can fetch. Audio and subtitle groups are kept so
   * the stream stays complete.
   */
  async function pinnedManifest(height) {
    const text = await getMaster();
    const lines = text.split(/\r?\n/);
    const media = [];
    const variants = [];

    for (let i = 0; i < lines.length; i++) {
      const line = lines[i];

      if (line.startsWith('#EXT-X-MEDIA:')) {
        media.push(absoluteMediaLine(line));
        continue;
      }

      if (line.startsWith('#EXT-X-STREAM-INF:')) {
        const uri = (lines[i + 1] || '').trim();
        const res = /RESOLUTION=(\d+)x(\d+)/.exec(line);
        if (uri && res) {
          variants.push({ line, uri: new URL(uri, currentData.hls).href, height: parseInt(res[2], 10) });
        }
        i++;
      }
    }

    const pick = variants.find((v) => String(v.height) === String(height));
    if (!pick) return null;

    return [
      '#EXTM3U',
      '#EXT-X-VERSION:6',
      '#EXT-X-INDEPENDENT-SEGMENTS',
      ...media,
      pick.line,
      pick.uri,
      '',
    ].join('\n');
  }

  function startHls(source, at = 0) {
    if (!window.Hls) throw new Error('hls.js load nahi hua');

    const v = video();
    killHls();

    hls = new window.Hls({
      maxBufferLength: 30,
      enableWorker: true,
      startLevel: 0,
      abrEwmaDefaultEstimate: 2_500_000,
    });

    window.__hls = hls;   // read-only diagnostic hook

    hls.loadSource(source);
    hls.attachMedia(v);

    hls.on(window.Hls.Events.MANIFEST_PARSED, () => {
      buildGearMenu();
      if (at > 0) {
        try { v.currentTime = Math.min(at, v.duration || at); } catch (e) { /* seek rejected */ }
      }
      v.play().catch(() => {});
    });

    hls.on(window.Hls.Events.LEVEL_SWITCHED, (e, d) => {
      const lvl = hls.levels[d.level];
      if (!lvl) return;
      setBadge((qualityLock ? '' : 'AUTO ') + lvl.height + 'p', !!qualityLock);
      if (!qualityLock) pmsg('auto · ' + lvl.height + 'p');
    });

    hls.on(window.Hls.Events.ERROR, (e, err) => {
      if (!err.fatal) return;
      if (err.type === window.Hls.ErrorTypes.MEDIA_ERROR) { hls.recoverMediaError(); return; }
      if (err.type === window.Hls.ErrorTypes.NETWORK_ERROR) { hls.startLoad(); return; }
      v.src = currentData.mp4;
      v.play().catch(() => {});
      currentMode = 'progressive';
      setBadge('SRC', false);
      buildGearMenu();
    });

    return 'hls';
  }

  async function setQuality(q) {
    qualityLock = q === 'auto' ? null : q;

    if (currentMode === 'hls' && currentData) {
      const at = video().currentTime || 0;

      if (q === 'auto') {
        pmsg('auto quality');
        loadShow('Auto quality load ho rahi hai…');
        startHls(currentData.hls, at);
        buildGearMenu();
      } else {
        pmsg(q + 'p load ho raha hai…');
        loadShow(q + 'p load ho raha hai…');
        try {
          const manifest = await pinnedManifest(q);
          if (!manifest) throw new Error('rendition missing');

          const url = URL.createObjectURL(new Blob([manifest], { type: 'application/vnd.apple.mpegurl' }));
          startHls(url, at);
          setBadge(q + 'p', true);
          pmsg(q + 'p locked');
        } catch (e) {
          // last resort: server-side remux of that exact rendition
          killHls();
          swapProgressive(q);
          setBadge(q + 'p', true);
        }
        buildGearMenu();
      }
    } else if (currentData && currentLesson) {
      swapProgressive(q);
      setBadge(q === 'auto' ? 'SRC' : q + 'p', q !== 'auto');
      buildGearMenu();
    }

    if (currentLesson) {
      $('#pdl').href = downloadUrl(currentLesson, q === 'auto' ? 'best' : q);
    }
  }

  /* ---- subtitles ---- */

  const SUB_SIZES = { sm: 'Chhota', md: 'Normal', lg: 'Bara' };
  let subSize = localStorage.getItem('ss.subSize') || 'md';

  function paintSubs(lines) {
    const el = $('#psubs');
    if (!el) return;
    if (!lines.length) { el.innerHTML = ''; return; }
    el.innerHTML = lines
      .filter((l) => l.trim())
      .map((l) => '<span class="line">' + esc(l) + '</span>')
      .join('');
  }

  function applySubSize() {
    const el = $('#psubs');
    if (el) el.className = 'psubs ' + subSize + (el.classList.contains('low') ? ' low' : '');
  }

  function clearSubtitle() {
    video().querySelectorAll('track').forEach((t) => t.remove());
    subLang = null;
    paintSubs([]);
  }

  /**
   * Cues are drawn by us, not by the browser.
   *
   * Native cue rendering sits on the very bottom of the video box, right where
   * the control bar lives, and it cannot be moved. The track is therefore loaded
   * in "hidden" mode (it still fires cuechange) and the text is painted into an
   * overlay we can position and size.
   */
  function setSubtitle(lang) {
    const v = video();
    v.querySelectorAll('track').forEach((t) => t.remove());
    paintSubs([]);
    subLang = lang || null;

    if (!lang) return;

    const meta = (currentData?.subtitles || []).find((s) => s.lang === lang);
    const track = document.createElement('track');
    track.kind = 'subtitles';
    track.label = meta ? meta.name : lang;
    track.srclang = lang;
    track.src = subUrl(currentLesson, lang, 'vtt') + '&inline=1';
    track.default = true;

    v.append(track);

    const tt = track.track;
    if (!tt) return;
    tt.mode = 'hidden';

    const repaint = () => {
      const cues = tt.activeCues ? Array.from(tt.activeCues) : [];
      const lines = cues.map((c) => String(c.text || '')
        .replace(/<[^>]*>/g, '')
        .replace(/\s*\r?\n\s*/g, ' ')
        .trim());
      paintSubs(lines);
    };

    tt.addEventListener('cuechange', repaint);
    track.addEventListener('load', repaint);
  }

  /* ---- transport ---- */

  function showBig(which) {
    const el = $('#pbig');
    el.innerHTML = which === 'pause' ? ICON.pause : ICON.play;
    el.classList.add('show');
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.remove('show'), which === 'pause' ? 700 : 400);
  }

  function syncPlay() {
    $('#pplay').innerHTML = video().paused ? ICON.play : ICON.pause;
    showBig(video().paused ? 'play' : 'pause');
  }

  function togglePlay() {
    const v = video();
    if (v.paused) { v.play().catch(() => {}); } else { v.pause(); }
  }

  function seekBy(delta) {
    const v = video();
    if (!isFinite(v.duration)) return;
    v.currentTime = Math.min(Math.max(0, v.currentTime + delta), v.duration);
  }

  function setVolume(val) {
    const v = video();
    v.volume = Math.min(1, Math.max(0, val));
    v.muted = v.volume === 0;
    $('#pvol').value = String(v.volume);
    $('#pmute').innerHTML = v.muted || v.volume === 0 ? ICON.mute : ICON.vol;
  }

  /**
   * Fullscreen with a fallback.
   *
   * Chrome can refuse the Fullscreen API (no user activation, an embedded tab,
   * a policy) and a silent refusal looks exactly like a broken button. When the
   * API is unavailable the player emulates it: a fixed, screen-sized layout that
   * behaves the same for the video, the controls and the subtitles.
   */
  function exitFakeFs() {
    $('#pwrap').classList.remove('fakefs');
    document.body.style.overflow = '';
    $('#pfs').innerHTML = ICON.fs;
  }

  function enterFakeFs() {
    $('#pwrap').classList.add('fakefs');
    document.body.style.overflow = 'hidden';
    $('#pfs').innerHTML = ICON.exit;
    showControls();
  }

  function toggleFs() {
    const el = $('#pwrap');

    if (document.fullscreenElement) { document.exitFullscreen?.(); return; }
    if (el.classList.contains('fakefs')) { exitFakeFs(); return; }

    let req;
    try { req = el.requestFullscreen?.(); } catch (e) { req = null; }

    if (!req || typeof req.then !== 'function') { enterFakeFs(); return; }

    req.then(() => {
      $('#pfs').innerHTML = ICON.exit;
    }).catch(() => enterFakeFs());
  }

  function paint() {
    const v = video();
    const dur = isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
    const pct = dur ? (v.currentTime / dur) * 100 : 0;

    $('#pfill').style.width = pct + '%';
    $('#pknob').style.left = pct + '%';
    $('#ptime').textContent = fmt(v.currentTime) + ' / ' + fmt(dur);
    $('#pplay').innerHTML = v.paused ? ICON.play : ICON.pause;

    try {
      if (v.buffered.length) {
        const end = v.buffered.end(v.buffered.length - 1);
        $('#pbuf').style.width = (dur ? (end / dur) * 100 : 0) + '%';
      }
    } catch (e) { /* buffered can throw while seeking */ }
  }

  function barSeek(clientX) {
    const bar = $('#pbar');
    const rect = bar.getBoundingClientRect();
    const ratio = Math.min(1, Math.max(0, (clientX - rect.left) / rect.width));
    const v = video();
    if (isFinite(v.duration)) v.currentTime = ratio * v.duration;
  }

  function showControls() {
    $('#pctl').classList.remove('hide');
    $('#psubs').classList.remove('low');
    clearTimeout(hideTimer);
    hideTimer = setTimeout(() => {
      if (!video().paused && $('#pccmenu').classList.contains('hidden')
          && $('#pgearmenu').classList.contains('hidden')) {
        $('#pctl').classList.add('hide');
        $('#psubs').classList.add('low');
      }
    }, 2800);
  }

  /* ---- open / close ---- */

  async function openPlayer(lesson) {
    const seq = ++playSeq;
    const v = video();

    currentLesson = lesson;
    currentData = null;
    speed = 1;
    clearSubtitle();
    killHls();

    $('#ptitle').textContent = lesson.title;
    $('#pdl').href = downloadUrl(lesson, 'best');
    if (resources.length) {
      $('#pres').href = resUrl(lesson.id);
      $('#pres').hidden = false;
    } else {
      $('#pres').hidden = true;
    }
    $('#pmute').innerHTML = ICON.vol;
    $('#pvol').value = String(v.volume || 1);
    $('#pcc').style.color = '';
    pmsg('stream load ho raha hai…');
    $('#modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    loadShow('Video load ho raha hai…');
    showControls();

    $('#pnext').disabled = lessons.findIndex((x) => x.id === lesson.id) >= lessons.length - 1;

    v.poster = lesson.thumb || '';
    v.pause();
    v.removeAttribute('src');
    v.load();
    v.playbackRate = 1;
    syncPlay();

    try {
      const d = await fetch('api.php?a=play&sid=' + encodeURIComponent(lesson.id)).then((r) => r.json());
      if (seq !== playSeq) return;
      if (!d.ok) throw new Error(d.error || 'playback fail');

      currentData = d;
      setBadge('', false);

      let adaptive = await supportsMse();
      if (adaptive) {
        try {
          await loadHls();          // startHls needs window.Hls on the page
        } catch (e) {
          adaptive = false;         // whatever the codec thinks, without the library there is no player
        }
      }

      if (seq !== playSeq) return;
      currentMode = attach(d, adaptive);

      // carry the chosen quality into the new lesson
      if (qualityLock && currentMode === 'hls') {
        setQuality(qualityLock);
      }
      buildGearMenu();
      buildCcMenu();

      if (currentMode === 'unsupported') {
        loadHide();
        pmsg('is browser mein H.264 nahi — Download se file lein', true);
      } else if (currentMode === 'progressive') {
        pmsg('best quality · ' + ((d.qualities && d.qualities[0]?.label) || '1080p'));
      } else if (!qualityLock) {
        pmsg('auto quality');
      }
    } catch (err) {
      if (seq !== playSeq) return;
      loadHide();
      pmsg(err.message || 'playback fail', true);
    }
  }

  function closePlayer() {
    playSeq++;
    killHls();
    const v = video();
    v.pause();
    v.removeAttribute('src');
    v.load();
    clearSubtitle();
    closeMenus();
    $('#modal').classList.add('hidden');
    document.body.style.overflow = '';
    loadHide();
    clearTimeout(hideTimer);
  }

  function nextLesson() {
    if (!currentLesson) return;
    const i = lessons.findIndex((x) => x.id === currentLesson.id);
    if (i >= 0 && i < lessons.length - 1) openPlayer(lessons[i + 1]);
  }

  /* ---- wire once ---- */

  function wirePlayer() {
    applySubSize();
    $('#pplay').innerHTML = ICON.play;
    $('#pback').innerHTML = ICON.back;
    $('#pfwd').innerHTML = ICON.fwd;
    $('#pmute').innerHTML = ICON.vol;
    $('#pgear').innerHTML = ICON.gear;
    $('#pfs').innerHTML = ICON.fs;

    $('#pplay').onclick = togglePlay;
    $('#pback').onclick = () => seekBy(-10);
    $('#pfwd').onclick = () => seekBy(10);
    $('#pnext').onclick = nextLesson;
    $('#pmute').onclick = () => { const v = video(); v.muted = !v.muted; setVolume(v.muted ? 0 : (v.volume || 1)); };
    $('#pvol').oninput = (e) => setVolume(parseFloat(e.target.value));
    $('#pfs').onclick = toggleFs;

    $('#pcc').onclick = (e) => {
      e.stopPropagation();
      const el = $('#pccmenu');
      const willOpen = el.classList.contains('hidden');
      closeMenus('#pccmenu');
      el.classList.toggle('hidden', !willOpen);
      if (willOpen) buildCcMenu();
      showControls();
    };

    $('#pgear').onclick = (e) => {
      e.stopPropagation();
      const el = $('#pgearmenu');
      const willOpen = el.classList.contains('hidden');
      closeMenus('#pgearmenu');
      el.classList.toggle('hidden', !willOpen);
      if (willOpen) buildGearMenu();
      showControls();
    };

    $('#pclose').onclick = closePlayer;
    $('#modal').addEventListener('click', (e) => { if (e.target === $('#modal')) closePlayer(); });

    $('#pstage').addEventListener('dblclick', () => toggleFs());
    $('#pstage').addEventListener('click', (e) => {
      if (e.detail > 1) return;          // ignore the second click of a dblclick
      if (e.target.closest('.ctl')) return;
      togglePlay();
    });

    const stage = $('#pstage');
    stage.addEventListener('mousemove', showControls);
    stage.addEventListener('pointerdown', showControls);

    // ---- progress bar: click and drag ----
    const bar = $('#pbar');

    bar.addEventListener('pointerdown', (e) => {
      dragging = true;
      bar.classList.add('drag');
      bar.setPointerCapture(e.pointerId);
      barSeek(e.clientX);
    });

    bar.addEventListener('pointermove', (e) => {
      if (dragging) barSeek(e.clientX);
    });

    const endDrag = (e) => {
      if (!dragging) return;
      dragging = false;
      bar.classList.remove('drag');
      try { bar.releasePointerCapture(e.pointerId); } catch (err) { /* already released */ }
    };

    bar.addEventListener('pointerup', endDrag);
    bar.addEventListener('pointercancel', endDrag);

    // ---- media events ----
    const v = video();
    ['timeupdate', 'progress', 'durationchange', 'loadedmetadata', 'play', 'pause', 'seeked', 'ended']
      .forEach((ev) => v.addEventListener(ev, paint));

    v.addEventListener('play', () => { syncPlay(); showControls(); });
    v.addEventListener('pause', () => { syncPlay(); $('#pctl').classList.remove('hide'); });
    v.addEventListener('volumechange', () => { setVolume(v.muted ? 0 : v.volume); });
    v.addEventListener('ended', () => {
      $('#pctl').classList.remove('hide');
      const i = lessons.findIndex((x) => x.id === currentLesson?.id);
      if (i >= 0 && i < lessons.length - 1) nextLesson();
    });
    v.addEventListener('error', () => {
      loadHide();
      if (currentMode === 'progressive' || currentMode === 'native') {
        pmsg('is browser mein video codec nahi hai — Download se file lein ya Chrome/Edge mein kholein', true);
      }
    });
    v.addEventListener('loadeddata', loadHide);
    v.addEventListener('canplay', loadHide);
    v.addEventListener('playing', loadHide);
    v.addEventListener('waiting', () => loadShow('Buffer ho raha hai…'));

    document.addEventListener('fullscreenchange', () => {
      $('#pfs').innerHTML = document.fullscreenElement ? ICON.exit : ICON.fs;
    });

    // ---- keyboard ----
    document.addEventListener('keydown', (e) => {
      if ($('#modal').classList.contains('hidden')) return;
      if (/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)) return;

      switch (e.key) {
        case ' ':
        case 'k':
          e.preventDefault(); togglePlay(); showControls(); break;
        case 'ArrowLeft':
          e.preventDefault(); seekBy(-10); showControls(); break;
        case 'ArrowRight':
          e.preventDefault(); seekBy(10); showControls(); break;
        case 'ArrowUp':
          e.preventDefault(); setVolume(video().volume + 0.1); showControls(); break;
        case 'ArrowDown':
          e.preventDefault(); setVolume(video().volume - 0.1); showControls(); break;
        case 'f':
          toggleFs(); break;
        case 'm':
          video().muted = !video().muted; break;
        case 'c':
          if (!currentData?.subtitles?.length) break;
          if (subLang) { setSubtitle(null); pmsg('subtitles off'); }
          else { setSubtitle(currentData.subtitles[0].lang); pmsg('subtitles: ' + currentData.subtitles[0].name); }
          $('#pcc').style.color = subLang ? '#6ddf95' : '';
          buildCcMenu();
          break;
        case 'Escape':
          if (!$('#pccmenu').classList.contains('hidden') || !$('#pgearmenu').classList.contains('hidden')) {
            closeMenus();
          } else if ($('#pwrap').classList.contains('fakefs')) {
            exitFakeFs();
          } else if (document.fullscreenElement) {
            document.exitFullscreen?.();
          } else {
            closePlayer();
          }
          break;
      }
    });
  }
  /* ---------------- lesson cards ---------------- */

  function card(l, i) {
    const el = document.createElement('article');
    el.className = 'lesson';

    const thumb = l.thumb
      ? `<img loading="lazy" src="${esc(l.thumb)}" alt="">`
      : `<div class="noimg">▤</div>`;

    el.innerHTML = `
      <div class="thumb" title="Play">
        ${thumb}
        <span class="play"><span>▶</span></span>
        <span class="badge rank">${i + 1}</span>
        ${l.duration ? `<span class="badge dur">${esc(l.duration)}</span>` : ''}
      </div>
      <div class="lbody">
        <div class="lname" title="${esc(l.title)}">${esc(l.title)}</div>
        <div class="lctr">
          <select class="q" title="Quality"><option value="best">Best</option></select>
          <button class="cc" type="button" title="Subtitles">CC</button>
        </div>
        <div class="lacts">
          <button class="play-btn" type="button">▶ Play</button>
          <a class="btn dl" href="${downloadUrl(l, 'best')}" data-dl>Download</a>
          ${resources.length ? `<a class="btn ghost res" href="${resUrl(l.id)}" data-dl title="Is lesson ke resources (ZIP)">Resources</a>` : ''}
        </div>
        <div class="subs hidden"></div>
      </div>`;

    const qSel = el.querySelector('.q');
    const dl = el.querySelector('a.dl');
    const cc = el.querySelector('.cc');
    const subs = el.querySelector('.subs');

    el.querySelector('.thumb').onclick = () => openPlayer(l);
    el.querySelector('.play-btn').onclick = () => openPlayer(l);

    const fillQualities = async () => {
      if (!hasFfmpeg || qSel.dataset.filled) return;
      qSel.dataset.filled = '1';
      try {
        const d = await meta(l.id);
        const current = qSel.value;
        qSel.innerHTML = '<option value="best">Best</option>' +
          d.qualities.map((q) => `<option value="${q.height}">${esc(q.label)}</option>`).join('');
        qSel.value = current;
      } catch (e) {
        qSel.dataset.filled = '';
      }
    };

    qSel.addEventListener('focus', fillQualities);
    qSel.addEventListener('pointerdown', fillQualities);
    qSel.onchange = () => { dl.href = downloadUrl(l, qSel.value); };

    cc.onclick = async () => {
      if (!subs.classList.contains('hidden')) {
        subs.classList.add('hidden');
        cc.classList.remove('on');
        return;
      }

      cc.classList.add('on');
      subs.classList.remove('hidden');
      subs.textContent = 'subtitles load ho rahe hain…';

      try {
        const d = await meta(l.id);
        if (!d.subtitles.length) {
          subs.textContent = 'is lesson ke subtitles nahi hain';
          return;
        }

        subs.innerHTML = '<span>Subtitles:</span>' +
          d.subtitles.map((s) => `<a href="${subUrl(l, s.lang, 'vtt')}" title="${esc(s.name)}">${esc(s.lang.split('-')[0].toUpperCase())}</a>`).join('') +
          '<select class="fmt"><option value="vtt">.vtt</option><option value="srt">.srt</option></select>';

        const fmt = subs.querySelector('.fmt');
        fmt.onchange = () => {
          subs.querySelectorAll('a').forEach((a, idx) => {
            a.href = subUrl(l, d.subtitles[idx].lang, fmt.value);
          });
        };
      } catch (e) {
        subs.textContent = 'subtitles load nahi hue';
      }
    };

    return el;
  }

  function render() {
    const box = $('#lessons');
    box.innerHTML = '';
    lessons.forEach((l, i) => box.append(card(l, i)));

    $('#classTitle').textContent = title;
    const total = lessons.reduce((s, l) => s + (l.seconds || 0), 0);
    const h = Math.floor(total / 3600);
    const m = Math.round((total % 3600) / 60);

    $('#classMeta').textContent = lessons.length + ' lessons'
      + (total ? ' · ' + (h ? h + 'h ' : '') + m + 'm total' : '');

    $('#result').classList.remove('hidden');

    $('#gq').onchange = () => {
      const v = $('#gq').value;
      document.querySelectorAll('#lessons .lesson').forEach((el) => {
        el.querySelector('.q').value = v;
        const idx = [...el.parentNode.children].indexOf(el);
        el.querySelector('a.dl').href = downloadUrl(lessons[idx], v);
      });
    };

    primeQualities();
  }

  $('#fetch').onclick = async () => {
    const url = $('#url').value.trim();
    if (!url) return setMsg($('#fetchMsg'), 'class link paste karein', 'bad');

    $('#fetch').disabled = true;
    setMsg($('#fetchMsg'), '');
    $('#fetchLoad').classList.remove('hidden');
    $('#result').classList.add('hidden');

    try {
      const d = await (await fetch('api.php?a=class', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ url }),
      })).json();

      if (!d.ok) {
        setMsg($('#fetchMsg'), d.error || 'fetch fail', 'bad');
        return;
      }
      if (!d.lessons || !d.lessons.length) {
        setMsg($('#fetchMsg'), d.hint || 'koi lesson nahi mili', 'warn');
        return;
      }

      lessons = d.lessons;
      resources = Array.isArray(d.resources) ? d.resources : [];
      currentUrl = url;
      title = d.title || 'Class';
      metaCache.clear();

      const cover = $('#cover');
      if (d.cover) {
        cover.src = d.cover;
        cover.classList.remove('hidden');
      } else {
        cover.classList.add('hidden');
      }

      setMsg($('#fetchMsg'), lessons.length + ' lessons mil gayi', 'ok');
      $('#gq').innerHTML = '<option value="best">Best quality (fast)</option>';
      render();
    } catch (e) {
      setMsg($('#fetchMsg'), 'network error', 'bad');
    } finally {
      $('#fetch').disabled = false;
      $('#fetchLoad').classList.add('hidden');
    }
  };

  $('#all').onclick = async () => {
    if (!lessons.length || !currentUrl) return;
    const mode = $('#allMode').value;
    const q = $('#gq').value;
    const btn = $('#all');
    btn.disabled = true;
    setMsg($('#allMsg'), 'check kar rahe hain…', 'ok');

    try {
      const res = await fetch('api.php?a=zip_check', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ url: currentUrl, mode, q: q === 'best' ? 'best' : q }),
      });
      const d = await res.json();
      if (!d.ok) {
        setMsg($('#allMsg'), d.error || 'download start nahi hua', 'bad');
        return;
      }
      let link;
      if (mode === 'res') {
        link = 'api.php?a=dl_res&url=' + encodeURIComponent(currentUrl);
        setMsg($('#allMsg'), d.resources + ' resources ka ZIP ban raha hai…', 'ok');
      } else {
        link = 'api.php?a=dl_zip&url=' + encodeURIComponent(currentUrl) +
          '&mode=' + encodeURIComponent(mode) + '&q=' + encodeURIComponent(q);
        setMsg($('#allMsg'), d.lessons + ' lessons' +
          (mode === 'withres' ? ' + ' + d.resources + ' resources' : '') +
          ' ka ZIP ban raha hai…', 'ok');
      }
      triggerDownload(link);
      setTimeout(() => setMsg($('#allMsg'), 'ZIP download shuru - browser me check karein', 'ok'), 1200);
    } catch (e) {
      setMsg($('#allMsg'), 'network error', 'bad');
    } finally {
      setTimeout(() => { btn.disabled = false; }, 2500);
    }
  };

  wirePlayer();

  $('#recheck').onclick = health;
  health();
})();
</script>
</body>
</html>