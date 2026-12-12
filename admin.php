<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$user  = Admin::user();
$error = '';
$busy  = Admin::blockedFor();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do'])) {
    $do = (string)$_POST['do'];

    if ($do === 'login') {
        if ($busy > 0) {
            $error = 'bohat zyada koshishein — ' . $busy . ' second baad try karein';
        } elseif (Admin::login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''))) {
            header('Location: /admin', true, 303);
            exit;
        } else {
            $error = 'email ya password ghalat hai';
            $busy  = Admin::blockedFor();
        }
    } elseif ($do === 'logout') {
        Admin::logout();
        header('Location: /admin', true, 303);
        exit;
    }
}

$user = Admin::user();
$fresh = $user === null;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $fresh ? 'Admin login' : 'Admin · Skillshare' ?></title>
<style>
  :root {
    --bg:#0f1115; --panel:#161a21; --line:#262c36; --text:#e7ecf3;
    --dim:#8a94a6; --accent:#3ba55d; --bad:#d9534f; --warn:#d9a441;
  }
  * { box-sizing:border-box; }
  body {
    margin:0; padding:32px 20px 80px; background:var(--bg); color:var(--text);
    font:15px/1.55 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
  }
  .wrap { max-width:880px; margin:0 auto; }
  .wrap.narrow { max-width:400px; margin-top:8vh; }
  h1 { margin:0 0 4px; font-size:22px; letter-spacing:-.2px; }
  .sub { color:var(--dim); font-size:13.5px; margin:0 0 24px; }
  .card { background:var(--panel); border:1px solid var(--line); border-radius:12px; padding:18px; margin-bottom:16px; }
  .card h2 { margin:0 0 12px; font-size:12.5px; text-transform:uppercase; letter-spacing:.8px; color:var(--dim); }
  label { display:block; font-size:12.5px; color:var(--dim); margin:0 0 6px; }
  textarea, input[type=text], input[type=email], input[type=password] {
    width:100%; background:#0d1015; color:var(--text); border:1px solid var(--line);
    border-radius:8px; padding:10px 12px; font:inherit; font-size:13.5px; outline:none;
  }
  textarea {
    min-height:118px; font-family:ui-monospace,"Cascadia Code",Consolas,monospace;
    font-size:12.5px; resize:vertical;
  }
  textarea:focus, input:focus { border-color:#3d4a5c; }
  .row { display:flex; gap:10px; align-items:center; margin-top:12px; flex-wrap:wrap; }
  button, a.btn {
    background:var(--accent); color:#fff; border:0; border-radius:8px; padding:10px 18px;
    font:inherit; font-size:14px; font-weight:600; cursor:pointer;
    text-decoration:none; display:inline-block;
  }
  button:hover, a.btn:hover { filter:brightness(1.08); }
  button:disabled { opacity:.5; cursor:default; filter:none; }
  button.ghost { background:#222933; color:var(--text); font-weight:500; }
  button.danger { background:#3a2325; color:#ef8a87; font-weight:600; }
  .pill {
    display:inline-flex; align-items:center; gap:6px; background:#222933;
    border-radius:999px; padding:5px 12px; font-size:12.5px; color:var(--dim);
  }
  .pill.live { background:rgba(59,165,93,.15); color:#6ddf95; }
  .pill.bad { background:rgba(217,83,79,.15); color:#ef8a87; }
  .pill.warn { background:rgba(217,164,65,.15); color:#e8c37c; }
  .msg { font-size:12.5px; color:var(--dim); }
  .msg.ok { color:#6ddf95; }
  .msg.bad { color:#ef8a87; }
  .top { display:flex; align-items:center; gap:12px; margin-bottom:22px; flex-wrap:wrap; }
  .top h1 { margin:0; }
  .top .who { color:var(--dim); font-size:12.5px; }
  .spacer { flex:1; }
  .err {
    background:rgba(217,83,79,.12); border:1px solid rgba(217,83,79,.35);
    color:#ef8a87; border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:14px;
  }
  .hint { font-size:12px; color:var(--dim); margin-top:8px; }
  .kv { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:10px; margin-top:4px; }
  .kv div { background:#12161d; border:1px solid var(--line); border-radius:8px; padding:10px 12px; }
  .kv .k { font-size:11px; text-transform:uppercase; letter-spacing:.7px; color:var(--dim); }
  .kv .v { font-size:14px; font-weight:600; margin-top:3px; word-break:break-word; }
  .lessons { max-height:260px; overflow:auto; margin-top:12px; border-top:1px solid var(--line); }
  .lessons div { padding:7px 2px; border-bottom:1px solid #1c222b; font-size:13px; display:flex; gap:10px; }
  .lessons span.n { color:var(--dim); font-variant-numeric:tabular-nums; min-width:26px; }
</style>
</head>
<body>

<?php if ($fresh): ?>

<div class="wrap narrow">
  <h1>Admin</h1>
  <p class="sub">Cookies sirf yahan se manage hoti hain.</p>

  <div class="card">
    <?php if ($error !== ''): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <input type="hidden" name="do" value="login">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required autofocus
             value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>">
      <div style="height:12px"></div>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required>
      <div class="row">
        <button type="submit" <?= $busy > 0 ? 'disabled' : '' ?>>Login</button>
        <a class="btn ghost" href="/">site</a>
      </div>
    </form>
    <?php if ($busy > 0): ?>
      <p class="hint">Bohat zyada ghalat koshishein — <?= (int)$busy ?> second baad.</p>
    <?php endif; ?>
  </div>
</div>

<?php else: ?>

<div class="wrap">
  <div class="top">
    <h1>Admin</h1>
    <span class="who"><?= htmlspecialchars($user['email']) ?></span>
    <span class="spacer"></span>
    <a class="btn ghost" href="/">site</a>
    <form method="post" style="margin:0">
      <input type="hidden" name="do" value="logout">
      <button class="ghost" type="submit">Logout</button>
    </form>
  </div>

  <div class="card">
    <h2>Status</h2>
    <div class="row" style="margin-top:0">
      <span id="s-backend" class="pill">backend…</span>
      <span id="s-cookie" class="pill">cookies…</span>
      <span id="s-ffmpeg" class="pill">ffmpeg…</span>
      <span id="s-php" class="pill">php…</span>
      <button class="ghost" id="recheck" type="button">Re-check</button>
    </div>
    <div class="kv" style="margin-top:14px">
      <div><div class="k">Cookie file</div><div class="v" id="k-file">—</div></div>
      <div><div class="k">Age</div><div class="v" id="k-age">—</div></div>
      <div><div class="k">Account</div><div class="v" id="k-user">—</div></div>
    </div>
  </div>

  <div class="card">
    <h2>Cookies</h2>
    <textarea id="cookies" spellcheck="false"
      placeholder="Skillshare cookies yahan paste karein — JSON export, Netscape cookies.txt, ya raw Cookie header"></textarea>
    <div class="row">
      <button id="save" type="button">Save</button>
      <button class="ghost" id="test" type="button">Test live</button>
      <button class="danger" id="clear" type="button">Clear</button>
      <span class="msg" id="cmsg"></span>
    </div>
    <p class="hint">
      Chrome: DevTools → Application → Cookies → skillshare.com → koi bhi request ka
      <code>Cookie</code> header copy karein. Save ke baad "Test live" chala kar dekhein ke
      <b>logged in</b> aata hai.
    </p>
  </div>

  <div class="card">
    <h2>Class tester</h2>
    <input id="url" type="text" spellcheck="false"
           placeholder="https://www.skillshare.com/en/classes/class-name/1234567890">
    <div class="row">
      <button id="probe" type="button">Check link</button>
      <span class="msg" id="umsg"></span>
    </div>
    <div id="lessonBox" class="lessons" hidden></div>
  </div>
</div>

<script>
(() => {
  const $ = (s) => document.querySelector(s);
  const msg = (el, text, kind) => { el.textContent = text; el.className = 'msg' + (kind ? ' ' + kind : ''); };

  const api = async (action, body) => {
    const res = await fetch('../api.php?a=' + encodeURIComponent(action), body ? {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    } : undefined);

    if (res.status === 401) {
      location.href = '/admin';
      throw new Error('login expired');
    }
    return res.json();
  };

  async function status() {
    try {
      const d = await api('health');
      const be = $('#s-backend');
      be.textContent = d.backend === 'python' ? 'TLS · python' : 'plain curl';
      be.className = 'pill ' + (d.backend === 'python' ? 'live' : 'warn');

      const ck = $('#s-cookie');
      const map = { live: ['live', 'cookies live'], missing: ['warn', 'cookies nahi'], blocked: ['bad', 'cloudflare blocked'], guest: ['warn', 'guest session'], check: ['warn', 'check failed'], error: ['bad', 'probe error'] };
      const [cls, txt] = map[d.cookies] || ['warn', 'cookies: ' + d.cookies];
      ck.textContent = txt;
      ck.className = 'pill ' + cls;

      const ff = $('#s-ffmpeg');
      ff.textContent = d.ffmpeg ? 'ffmpeg ok' : 'ffmpeg missing';
      ff.className = 'pill ' + (d.ffmpeg ? 'live' : 'warn');

      $('#s-php').textContent = 'php ' + d.php;

      $('#k-file').textContent = d.cookie_age === null ? 'nahi hai' : 'data/cookies.txt';
      $('#k-age').textContent = d.cookie_age === null ? '—' : fmtAge(d.cookie_age);
      $('#k-user').textContent = d.user || (d.cookies === 'live' ? 'logged in' : '—');
    } catch (e) {
      $('#s-backend').textContent = 'server se baat nahi hui';
      $('#s-backend').className = 'pill bad';
    }
  }

  const fmtAge = (s) => {
    if (s < 90) return s + ' sec';
    if (s < 5400) return Math.round(s / 60) + ' min';
    if (s < 172800) return Math.round(s / 3600) + ' hours';
    return Math.round(s / 86400) + ' days';
  };

  $('#recheck').onclick = status;

  $('#save').onclick = async () => {
    const raw = $('#cookies').value.trim();
    if (!raw) return msg($('#cmsg'), 'pehle cookies paste karein', 'bad');
    $('#save').disabled = true;
    msg($('#cmsg'), 'save ho rahi hain…');
    try {
      const d = await api('cookie', { cookies: raw });
      if (d.ok) {
        msg($('#cmsg'), d.cookies + ' cookies save ho gayi', 'ok');
        $('#cookies').value = '';
        status();
      } else {
        msg($('#cmsg'), d.error || 'save fail', 'bad');
      }
    } catch (e) {
      msg($('#cmsg'), 'network error', 'bad');
    } finally {
      $('#save').disabled = false;
    }
  };

  $('#test').onclick = async () => {
    $('#test').disabled = true;
    msg($('#cmsg'), 'live check chal raha hai…');
    try {
      const d = await api('cookie_test');
      if (d.ok) {
        msg($('#cmsg'), d.cookies === 'live'
          ? 'live · ' + (d.user || 'logged in session')
          : 'status: ' + d.cookies + (d.detail ? ' · ' + d.detail : ''), d.cookies === 'live' ? 'ok' : 'bad');
        status();
      } else {
        msg($('#cmsg'), d.error || 'test fail', 'bad');
      }
    } catch (e) {
      msg($('#cmsg'), 'network error', 'bad');
    } finally {
      $('#test').disabled = false;
    }
  };

  $('#clear').onclick = async () => {
    if (!confirm('cookies delete kar dein? sab visitors ka player band ho jayega.')) return;
    $('#clear').disabled = true;
    try {
      const d = await api('cookie_clear', {});
      msg($('#cmsg'), d.ok ? 'cookies clear ho gayi' : (d.error || 'clear fail'), d.ok ? 'ok' : 'bad');
      status();
    } catch (e) {
      msg($('#cmsg'), 'network error', 'bad');
    } finally {
      $('#clear').disabled = false;
    }
  };

  $('#probe').onclick = async () => {
    const url = $('#url').value.trim();
    if (!url) return msg($('#umsg'), 'link paste karein', 'bad');
    $('#probe').disabled = true;
    msg($('#umsg'), 'class resolve ho rahi hai…');
    $('#lessonBox').hidden = true;
    try {
      const d = await api('class', { url });
      if (!d.ok) {
        msg($('#umsg'), d.error || 'resolve fail', 'bad');
      } else {
        msg($('#umsg'), d.count + ' lessons · ' + d.title, 'ok');
        const box = $('#lessonBox');
        box.innerHTML = '';
        (d.lessons || []).forEach((l, i) => {
          const row = document.createElement('div');
          const n = document.createElement('span');
          n.className = 'n';
          n.textContent = (i + 1) + '.';
          const t = document.createElement('span');
          t.textContent = l.title + '  ·  ' + Math.round((l.duration || 0) / 60) + ' min';
          row.append(n, t);
          box.append(row);
        });
        box.hidden = false;
      }
    } catch (e) {
      msg($('#umsg'), 'network error', 'bad');
    } finally {
      $('#probe').disabled = false;
    }
  };

  status();
})();
</script>

<?php endif; ?>

</body>
</html>