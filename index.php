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

  /* player */
  .modal {
    position: fixed; inset: 0; z-index: 50;
    background: rgba(6,8,11,.9); backdrop-filter: blur(4px);
    display: flex; align-items: center; justify-content: center; padding: 24px;
  }
  .player {
    width: min(1100px, 100%); background: var(--panel);
    border: 1px solid var(--line); border-radius: 14px; overflow: hidden;
    box-shadow: 0 24px 80px rgba(0,0,0,.6);
  }
  .phead {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 16px; border-bottom: 1px solid var(--line);
  }
  .phead .t { flex: 1; min-width: 0; font-size: 14px; font-weight: 600;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pclose {
    background: #222933; color: var(--dim); border: 0; border-radius: 8px;
    width: 32px; height: 32px; font-size: 15px; line-height: 1; cursor: pointer; padding: 0;
  }
  .pclose:hover { color: var(--text); background: #2b3340; }
  .player video { display: block; width: 100%; aspect-ratio: 16/9; background: #000; outline: none; }
  .pfoot { display: flex; gap: 10px; align-items: center; padding: 11px 16px; flex-wrap: wrap; }
  .pfoot a.btn { padding: 8px 14px; font-size: 13px; }
  .pfoot .pmsg { font-size: 12.5px; color: var(--dim); flex: 1; min-width: 140px; }
  .pfoot select { padding: 7px 9px; font-size: 12.5px; border-radius: 7px; }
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
  <div class="player">
    <div class="phead">
      <span class="t" id="ptitle"></span>
      <button class="pclose" id="pclose" type="button" title="Close (Esc)">✕</button>
    </div>
    <video id="pvideo" controls playsinline preload="metadata"></video>
    <div class="pfoot">
      <select id="pq" title="playback quality"><option value="auto">Auto</option></select>
      <a class="btn" id="pdl" href="#">Download</a>
      <span class="pmsg" id="pmsg"></span>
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

  let hls = null;
  let hlsLoader = null;
  let playSeq = 0;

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

  // A Chromium built without proprietary codecs answers "" to every H.264 probe.
  // Detect that before handing the manifest to hls.js, otherwise it fails with
  // manifestIncompatibleCodecsError and looks like a broken stream.
  function canPlayMse() {
    if (!window.MediaSource || !MediaSource.isTypeSupported) return false;
    return MediaSource.isTypeSupported('video/mp4; codecs="avc1.42E01E,mp4a.40.2"')
      || MediaSource.isTypeSupported('video/mp4; codecs="avc1.4d401f"');
  }

  function canPlayProgressive() {
    return document.createElement('video')
      .canPlayType('video/mp4; codecs="avc1.42E01E"') !== '';
  }

  function loadHls() {
    if (window.Hls) return Promise.resolve();
    if (hlsLoader) return hlsLoader;
    hlsLoader = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/hls.js@1/dist/hls.min.js';
      s.onload = resolve;
      s.onerror = reject;
      document.head.append(s);
    });
    return hlsLoader;
  }

  function killHls() {
    if (hls) { hls.destroy(); hls = null; }
  }

  function qualityOptions(levels) {
    const seen = new Set();
    return levels
      .filter((l) => l.height && !seen.has(l.height) && seen.add(l.height))
      .sort((a, b) => b.height - a.height);
  }

  function fillQualityMenu(levels) {
    const sel = $('#pq');
    const opts = qualityOptions(levels);
    sel.innerHTML = '<option value="auto">Auto</option>' +
      opts.map((l) => '<option value="' + l.height + '">' + l.height + 'p</option>').join('');
    sel.disabled = opts.length < 2;
  }

  function playProgressive(video, data, note) {
    killHls();
    $('#pq').innerHTML = '<option value="auto">Best</option>';
    $('#pq').disabled = true;
    video.src = data.mp4;
    video.play().catch(() => {});
    $('#pmsg').textContent = note;
  }

  function attach(video, data) {
    if (video.canPlayType('application/vnd.apple.mpegurl')) {
      $('#pq').innerHTML = '<option value="auto">Auto</option>';
      $('#pq').disabled = true;
      video.src = data.hls;
      video.play().catch(() => {});
      return 'native';
    }

    if (!canPlayMse()) {
      // no H.264 decoder in this browser: an adaptive stream can never attach,
      // so go straight to the progressive file instead of erroring out
      playProgressive(video, data,
        canPlayProgressive() ? 'best quality (is browser mein adaptive stream support nahi)'
                             : 'is browser mein H.264 codec nahi hai — Chrome ya Edge khol lein');
      return 'progressive';
    }

    loadHls().then(() => {
      if (!window.Hls || !window.Hls.isSupported()) {
        playProgressive(video, data, 'best quality chal raha hai');
        return;
      }

      killHls();
      hls = new window.Hls({
        maxBufferLength: 30,
        enableWorker: true,
        capLevelToPlayerSize: false,
        startLevel: -1,
        abrEwmaDefaultEstimate: 2_500_000,
      });

      hls.loadSource(data.hls);
      hls.attachMedia(video);

      hls.on(window.Hls.Events.MANIFEST_PARSED, () => {
        fillQualityMenu(hls.levels);
        video.play().catch(() => {});
      });

      hls.on(window.Hls.Events.LEVEL_SWITCHED, (e, d) => {
        const lvl = hls.levels[d.level];
        if (lvl && $('#pq').value === 'auto') {
          $('#pmsg').textContent = 'auto · ab ' + lvl.height + 'p';
        }
      });

      hls.on(window.Hls.Events.ERROR, (e, err) => {
        if (!err.fatal) return;
        if (err.type === window.Hls.ErrorTypes.MEDIA_ERROR) {
          hls.recoverMediaError();
          return;
        }
        if (err.type === window.Hls.ErrorTypes.NETWORK_ERROR) {
          hls.startLoad();
          return;
        }
        playProgressive(video, data, 'best quality chal raha hai');
      });
    }).catch(() => playProgressive(video, data, 'best quality chal raha hai'));

    return 'hls';
  }

  async function openPlayer(lesson) {
    const seq = ++playSeq;
    const video = $('#pvideo');

    $('#ptitle').textContent = lesson.title;
    $('#pdl').href = downloadUrl(lesson, 'best');
    $('#pmsg').className = 'pmsg';
    $('#pmsg').textContent = 'stream load ho raha hai…';
    $('#pq').disabled = true;
    $('#modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    $('#pvideo').onerror = null;

    video.poster = lesson.thumb || '';
    killHls();
    video.pause();
    video.removeAttribute('src');
    video.load();

    try {
      const d = await fetch('api.php?a=play&sid=' + encodeURIComponent(lesson.id)).then((r) => r.json());
      if (seq !== playSeq) return;
      if (!d.ok) throw new Error(d.error || 'playback fail');

      const mode = attach(video, d);

      // download follows the quality chosen in the player
      $('#pq').onchange = () => {
        const v = $('#pq').value;
        $('#pdl').href = downloadUrl(lesson, v === 'auto' ? 'best' : v);
        if (!hls) return;
        if (v === 'auto') {
          hls.currentLevel = -1;
          hls.nextLevel = -1;
          return;
        }
        const level = hls.levels.findIndex((l) => String(l.height) === v);
        if (level >= 0) hls.currentLevel = level;
      };

      if (mode === 'hls' || mode === 'native') {
        const count = (d.qualities || []).length;
        if (count) $('#pmsg').textContent = 'auto quality · ' + d.qualities.map((q) => q.label).join(' / ');
      } else {
        video.onerror = () => {
          $('#pmsg').className = 'pmsg bad';
          $('#pmsg').textContent = 'is browser mein video codec nahi hai — Download se file le lein, ya Chrome / Edge mein kholein';
        };
      }
    } catch (err) {
      if (seq !== playSeq) return;
      $('#pmsg').className = 'pmsg bad';
      $('#pmsg').textContent = err.message || 'playback fail';
    }
  }

  function closePlayer() {
    playSeq++;
    killHls();
    const video = $('#pvideo');
    video.pause();
    video.removeAttribute('src');
    video.load();
    $('#modal').classList.add('hidden');
    document.body.style.overflow = '';
  }

  $('#pclose').onclick = closePlayer;
  $('#modal').addEventListener('click', (e) => { if (e.target === $('#modal')) closePlayer(); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !$('#modal').classList.contains('hidden')) closePlayer();
  });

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

  $('#recheck').onclick = health;
  health();
})();
</script>
</body>
</html>