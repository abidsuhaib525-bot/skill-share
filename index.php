<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Skillshare Downloader</title>
<style>
  :root {
    --bg: #0f1115;
    --panel: #161a21;
    --panel2: #1b2029;
    --line: #262c36;
    --text: #e7ecf3;
    --dim: #8a94a6;
    --accent: #3ba55d;
    --bad: #d9534f;
    --warn: #d9a441;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0; padding: 32px 20px 80px;
    background: var(--bg); color: var(--text);
    font: 15px/1.55 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
  }
  .wrap { max-width: 1040px; margin: 0 auto; }
  h1 { margin: 0 0 4px; font-size: 22px; letter-spacing: -.2px; }
  .sub { color: var(--dim); font-size: 13.5px; margin-bottom: 24px; }
  .card {
    background: var(--panel); border: 1px solid var(--line);
    border-radius: 12px; padding: 18px; margin-bottom: 16px;
  }
  .card h2 { margin: 0 0 12px; font-size: 13px; text-transform: uppercase; letter-spacing: .8px; color: var(--dim); }
  textarea, input[type=text], select {
    background: #0d1015; color: var(--text);
    border: 1px solid var(--line); border-radius: 8px; padding: 9px 11px;
    font: inherit; font-size: 13.5px; outline: none;
  }
  input[type=text] { width: 100%; padding: 11px 12px; }
  select { cursor: pointer; }
  textarea:focus, input[type=text]:focus, select:focus { border-color: #3d4a5c; }
  textarea { width: 100%; min-height: 92px; font-family: ui-monospace, "Cascadia Code", Consolas, monospace; font-size: 12.5px; resize: vertical; }
  .row { display: flex; gap: 10px; align-items: center; margin-top: 12px; flex-wrap: wrap; }
  button, a.btn {
    background: var(--accent); color: #fff; border: 0; border-radius: 8px;
    padding: 10px 18px; font: inherit; font-size: 14px; font-weight: 600;
    cursor: pointer; text-decoration: none; display: inline-block;
  }
  button:hover, a.btn:hover { filter: brightness(1.08); }
  button:disabled { opacity: .5; cursor: default; filter: none; }
  button.ghost { background: #222933; color: var(--text); font-weight: 500; }
  .pill {
    display: inline-flex; align-items: center; gap: 6px;
    background: #222933; border-radius: 999px; padding: 5px 12px;
    font-size: 12.5px; color: var(--dim);
  }
  .pill.live { background: rgba(59,165,93,.15); color: #6ddf95; }
  .pill.bad { background: rgba(217,83,79,.15); color: #ef8a87; }
  .pill.warn { background: rgba(217,164,65,.15); color: #e8bf74; }
  .msg { font-size: 13.5px; color: var(--dim); }
  .msg.bad { color: #ef8a87; }
  .msg.ok { color: #6ddf95; }
  .msg.warn { color: #e8bf74; }
  .hidden { display: none !important; }

  .class-head {
    display: flex; gap: 16px; align-items: center;
    padding-bottom: 16px; margin-bottom: 16px; border-bottom: 1px solid var(--line);
  }
  .class-head img {
    width: 152px; aspect-ratio: 16/9; object-fit: cover;
    border-radius: 9px; background: #0d1015; flex: none;
  }
  .class-head .info { min-width: 0; flex: 1; }
  .class-title { font-size: 17.5px; font-weight: 650; margin: 0 0 3px; }
  .class-meta { color: var(--dim); font-size: 13px; }

  .grid { display: grid; gap: 12px; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
  .lesson {
    background: var(--panel2); border: 1px solid var(--line); border-radius: 10px;
    overflow: hidden; display: flex; flex-direction: column;
  }
  .thumb { position: relative; background: #0b0d11; cursor: pointer; }
  .thumb img { display: block; width: 100%; aspect-ratio: 16/9; object-fit: cover; transition: opacity .15s; }
  .thumb .noimg { width: 100%; aspect-ratio: 16/9; display: grid; place-items: center; color: #333c49; font-size: 22px; }
  .thumb:hover img { opacity: .72; }
  .thumb .play {
    position: absolute; inset: 0; display: grid; place-items: center;
    opacity: 0; transition: opacity .15s; pointer-events: none;
  }
  .thumb:hover .play { opacity: 1; }
  .thumb .play span {
    width: 46px; height: 46px; border-radius: 50%;
    background: rgba(0,0,0,.62); border: 1.5px solid rgba(255,255,255,.75);
    display: grid; place-items: center; color: #fff; font-size: 16px; padding-left: 3px;
  }
  .badge {
    position: absolute; font-size: 11px; font-weight: 600; line-height: 1;
    padding: 4px 7px; border-radius: 5px; background: rgba(0,0,0,.72); color: #dfe6ef;
  }
  .badge.rank { top: 8px; left: 8px; }
  .badge.dur { bottom: 8px; right: 8px; font-variant-numeric: tabular-nums; }
  .lbody { padding: 11px 12px 12px; display: flex; flex-direction: column; gap: 9px; flex: 1; }
  .lname {
    font-size: 14px; font-weight: 550; line-height: 1.35;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
  }
  .lctr { display: flex; gap: 7px; margin-top: auto; }
  .lctr select { flex: 1; min-width: 0; }
  .lctr a.btn { padding: 9px 14px; font-size: 13px; white-space: nowrap; }
  .lctr button.play-btn { padding: 9px 13px; font-size: 13px; }
  .cc {
    background: #222933; color: var(--dim); border: 0; border-radius: 8px;
    padding: 9px 11px; font-size: 12px; font-weight: 700; cursor: pointer; letter-spacing: .4px;
  }
  .cc:hover { color: var(--text); }
  .cc.on { background: rgba(59,165,93,.18); color: #6ddf95; }
  .subs { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; font-size: 12px; color: var(--dim); }
  .subs a {
    text-decoration: none; color: #a9c7e8; background: #1f2735;
    border-radius: 6px; padding: 4px 8px; font-size: 11.5px; font-weight: 600;
  }
  .subs a:hover { background: #263143; }
  .subs select { padding: 3px 6px; font-size: 11px; border-radius: 5px; }
  .note { font-size: 11.5px; color: var(--warn); }

  /* ---- player: netflix-style overlay controls ---- */
  .modal {
    position: fixed; inset: 0; z-index: 50;
    background: rgba(4,6,9,.92); backdrop-filter: blur(6px);
    display: flex; align-items: center; justify-content: center; padding: 20px;
  }
  .player {
    width: min(1180px, 100%); background: #0a0c10;
    border: 1px solid #232a34; border-radius: 14px; overflow: hidden;
    box-shadow: 0 30px 90px rgba(0,0,0,.75);
  }
  .phead {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 14px; border-bottom: 1px solid var(--line);
  }
  .phead .t {
    flex: 1; min-width: 0; font-size: 14px; font-weight: 600;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  .pmsg { font-size: 11.5px; color: var(--dim); white-space: nowrap; }
  .pmsg.bad { color: #ef8a87; }
  .phead a.btn { padding: 7px 13px; font-size: 12.5px; }
  .pclose {
    background: #1c222c; color: var(--dim); border: 0; border-radius: 8px;
    width: 30px; height: 30px; font-size: 14px; line-height: 1; cursor: pointer; padding: 0;
  }
  .pclose:hover { color: #fff; background: #2a3341; }

  .stage { position: relative; background: #000; aspect-ratio: 16/9; }
  .stage video { display: block; width: 100%; height: 100%; background: #000; outline: none; }

  .pbig {
    position: absolute; inset: 0; display: grid; place-items: center;
    pointer-events: none; opacity: 0; transition: opacity .18s;
  }
  .pbig.show { opacity: 1; }
  .pbig svg { width: 76px; height: 76px; fill: rgba(255,255,255,.94); filter: drop-shadow(0 6px 22px rgba(0,0,0,.7)); }

  .ctl {
    position: absolute; inset: auto 0 0 0; padding-top: 44px;
    background: linear-gradient(to top, rgba(0,0,0,.92), rgba(0,0,0,.55) 58%, transparent);
    opacity: 1; transition: opacity .22s;
  }
  .ctl.hide { opacity: 0; pointer-events: none; }

  .pbar-wrap { padding: 0 16px; }
  .pbar { position: relative; height: 16px; display: flex; align-items: center; cursor: pointer; touch-action: none; }
  .pbar .track {
    position: relative; width: 100%; height: 4px; border-radius: 3px;
    background: rgba(255,255,255,.26); transition: height .12s;
  }
  .pbar:hover .track, .pbar.drag .track { height: 6px; }
  .pbar .buf, .pbar .fill { position: absolute; top: 0; bottom: 0; left: 0; border-radius: 3px; width: 0; }
  .pbar .buf { background: rgba(255,255,255,.38); }
  .pbar .fill { background: var(--accent); }
  .pbar .knob {
    position: absolute; top: 50%; left: 0; width: 13px; height: 13px; margin: -6.5px 0 0 -6.5px;
    border-radius: 50%; background: #fff; box-shadow: 0 0 0 4px rgba(59,165,93,.28);
    opacity: 0; transition: opacity .12s; pointer-events: none;
  }
  .pbar:hover .knob, .pbar.drag .knob { opacity: 1; }

  .prow { display: flex; align-items: center; gap: 2px; padding: 2px 10px 8px; }
  .pbtn {
    background: none; border: 0; color: #dde4ee; width: 36px; height: 36px;
    border-radius: 7px; display: grid; place-items: center;
    cursor: pointer; font: inherit; font-size: 13px; font-weight: 700; padding: 0;
  }
  .pbtn:hover { background: rgba(255,255,255,.13); color: #fff; }
  .pbtn:disabled { opacity: .35; cursor: default; background: none; }
  .pbtn svg { width: 21px; height: 21px; fill: currentColor; }
  .pqual {
    font-size: 11px; font-weight: 700; letter-spacing: .3px;
    color: #9fb0c6; background: rgba(255,255,255,.1); border-radius: 4px;
    padding: 3px 6px; margin: 0 4px; white-space: nowrap;
  }
  .pqual.lock { color: #6ddf95; background: rgba(59,165,93,.16); }
  .ptime {
    font-size: 12.5px; color: #c3ccda; font-variant-numeric: tabular-nums;
    margin: 0 6px; white-space: nowrap;
  }
  .pspacer { flex: 1; }
  .pvolwrap { display: flex; align-items: center; gap: 4px; }
  .pvol {
    -webkit-appearance: none; appearance: none; width: 72px; height: 4px;
    border-radius: 3px; background: rgba(255,255,255,.28); outline: none; cursor: pointer;
  }
  .pvol::-webkit-slider-thumb {
    -webkit-appearance: none; width: 12px; height: 12px; border-radius: 50%;
    background: #fff; cursor: pointer;
  }
  .pvol::-moz-range-thumb { width: 12px; height: 12px; border: 0; border-radius: 50%; background: #fff; }

  .pmenu {
    position: absolute; bottom: 52px; right: 12px; z-index: 3;
    background: rgba(16,19,24,.98); border: 1px solid #2b3341; border-radius: 10px;
    padding: 5px; min-width: 184px; max-height: 60vh; overflow-y: auto;
    box-shadow: 0 18px 48px rgba(0,0,0,.7);
  }
  .pmenu .mh {
    font-size: 10.5px; text-transform: uppercase; letter-spacing: .8px;
    color: #8a94a6; padding: 7px 9px 5px;
  }
  .pmenu button {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    width: 100%; background: none; border: 0; color: #e7ecf3; font: inherit;
    font-size: 13px; padding: 8px 9px; border-radius: 6px; cursor: pointer; text-align: left;
  }
  .pmenu button:hover { background: rgba(255,255,255,.1); }
  .pmenu button.on { color: #6ddf95; font-weight: 600; }
  .pmenu .sub { font-size: 11px; color: #8a94a6; font-weight: 400; margin-left: auto; }
  .pmenu .mback {
    font-weight: 700; font-size: 13px; color: #fff;
    border-bottom: 1px solid rgba(255,255,255,.09); border-radius: 0;
    margin-bottom: 3px; padding-bottom: 9px;
  }
  .pmenu .tick { color: #6ddf95; font-weight: 700; }

  video::cue { background: transparent; color: transparent; }   /* overlay paints cues */

  /* ---- subtitle overlay: we paint cues ourselves ---- */
  #psubs {
    position: absolute; left: 6%; right: 6%; bottom: 92px; z-index: 2;
    display: flex; flex-direction: column; align-items: center; gap: 4px;
    pointer-events: none; text-align: center;
    transition: bottom .2s ease;
  }
  #psubs.low { bottom: 26px; }           /* controls hidden: settle back down */
  #psubs .line {
    display: inline-block; max-width: 100%;
    background: rgba(6,8,12,.78); color: #fff;
    border-radius: 5px; padding: 3px 10px;
    font: 600 17px/1.42 ui-sans-serif, system-ui, sans-serif;
    text-wrap: balance;
  }
  #psubs.sm .line { font-size: 14px; }
  #psubs.lg .line { font-size: 21px; }

  /* fullscreen must actually fill the screen, or cues and controls fall outside */
  .player:fullscreen, .player:-webkit-full-screen, .player.fakefs {
    width: 100vw; height: 100vh; max-width: none;
    border: 0; border-radius: 0; display: flex; flex-direction: column;
  }
  .player:fullscreen .stage, .player:-webkit-full-screen .stage, .player.fakefs .stage {
    flex: 1 1 auto; aspect-ratio: auto; min-height: 0;
  }
  .player:fullscreen .phead, .player:-webkit-full-screen .phead, .player.fakefs .phead { flex: 0 0 auto; }
  .player.fakefs { position: fixed; inset: 0; z-index: 70; }
</style>
</head>
<body>
<div class="wrap">
  <h1>Skillshare Downloader</h1>
  <p class="sub">Class link paste karein — lessons browser mein dekh bhi sakte hain, download bhi.</p>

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
    <h2>1 · Cookies</h2>
    <textarea id="cookies" placeholder="Skillshare cookies yahan paste karein — JSON export, Netscape cookies.txt, ya raw Cookie header"></textarea>
    <div class="row">
      <button id="save" type="button">Save cookies</button>
      <span class="msg" id="saveMsg"></span>
    </div>
  </div>

  <div class="card">
    <h2>2 · Class link</h2>
    <input id="url" type="text" placeholder="https://www.skillshare.com/en/classes/class-name/1234567890" autocomplete="off">
    <div class="row">
      <button id="fetch" type="button">Fetch lessons</button>
      <span class="msg" id="fetchMsg"></span>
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
    <div class="row" style="margin:0 0 14px">
      <select id="gq" title="default quality"><option value="best">Best quality (fast)</option></select>
      <button id="all" type="button">Download all</button>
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
      <a class="btn" id="pdl" href="#">Download</a>
      <button class="pclose" id="pclose" type="button" title="Close (Esc)">✕</button>
    </div>

    <div class="stage" id="pstage">
      <video id="pvideo" playsinline preload="metadata"></video>
      <div id="psubs" class="psubs sm"></div>
      <div class="pbig" id="pbig"></div>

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

<script>
(() => {
  const $ = (s) => document.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  let lessons = [];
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
        auth.textContent = d.user ? 'logged in · ' + d.user : 'cookies live';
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

  $('#save').onclick = async () => {
    const raw = $('#cookies').value.trim();
    if (!raw) return setMsg($('#saveMsg'), 'pehle cookies paste karein', 'bad');

    $('#save').disabled = true;
    setMsg($('#saveMsg'), 'save ho rahi hain…');
    try {
      const d = await (await fetch('api.php?a=cookie', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ cookies: raw }),
      })).json();

      if (d.ok) {
        setMsg($('#saveMsg'), d.cookies + ' cookies save ho gayi', 'ok');
        $('#cookies').value = '';
        health();
      } else {
        setMsg($('#saveMsg'), d.error || 'save fail', 'bad');
      }
    } catch (e) {
      setMsg($('#saveMsg'), 'network error', 'bad');
    } finally {
      $('#save').disabled = false;
    }
  };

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
        startHls(currentData.hls, at);
        buildGearMenu();
      } else {
        pmsg(q + 'p load ho raha hai…');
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
    $('#pmute').innerHTML = ICON.vol;
    $('#pvol').value = String(v.volume || 1);
    $('#pcc').style.color = '';
    pmsg('stream load ho raha hai…');
    $('#modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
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
        pmsg('is browser mein H.264 nahi — Download se file lein', true);
      } else if (currentMode === 'progressive') {
        pmsg('best quality · ' + ((d.qualities && d.qualities[0]?.label) || '1080p'));
      } else if (!qualityLock) {
        pmsg('auto quality');
      }
    } catch (err) {
      if (seq !== playSeq) return;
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
      if (currentMode === 'progressive' || currentMode === 'native') {
        pmsg('is browser mein video codec nahi hai — Download se file lein ya Chrome/Edge mein kholein', true);
      }
    });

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
          <select class="q"><option value="best">Best</option></select>
          <button class="cc" type="button" title="subtitles">CC</button>
          <button class="play-btn" type="button">Play</button>
          <a class="btn" href="${downloadUrl(l, 'best')}" download>Download</a>
        </div>
        <div class="subs hidden"></div>
      </div>`;

    const qSel = el.querySelector('.q');
    const dl = el.querySelector('a.btn');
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
        el.querySelector('a.btn').href = downloadUrl(lessons[idx], v);
      });
    };

    primeQualities();
  }

  $('#fetch').onclick = async () => {
    const url = $('#url').value.trim();
    if (!url) return setMsg($('#fetchMsg'), 'class link paste karein', 'bad');

    $('#fetch').disabled = true;
    setMsg($('#fetchMsg'), 'class padhi ja rahi hai…');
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
    }
  };

  $('#all').onclick = async () => {
    if (!lessons.length) return;
    $('#all').disabled = true;
    const q = $('#gq').value;

    for (let i = 0; i < lessons.length; i++) {
      const l = lessons[i];
      setMsg($('#allMsg'), 'downloading ' + (i + 1) + ' / ' + lessons.length + ' — ' + l.title, 'ok');

      const a = document.createElement('a');
      a.href = downloadUrl(l, q);
      a.setAttribute('download', '');
      document.body.append(a);
      a.click();
      a.remove();

      await new Promise((r) => setTimeout(r, q === 'best' ? 1500 : 6000));
    }

    setMsg($('#allMsg'), 'sab ' + lessons.length + ' lessons queue ho gaye', 'ok');
    $('#all').disabled = false;
  };

  wirePlayer();

  $('#recheck').onclick = health;
  health();
})();
</script>
</body>
</html>