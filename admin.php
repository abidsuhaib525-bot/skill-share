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

$user  = Admin::user();
$fresh = $user === null;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $fresh ? 'Admin login' : 'Admin' ?> · Copyclass</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/ui.css?v=6">
<style>
  body.ui { background: var(--wash); padding: 0 0 70px; }
  .shell.narrow { max-width: 420px; padding-top: 9vh; }
  .panel { background: var(--paper); border: 1px solid var(--line); border-radius: var(--radius); padding: 22px; margin-bottom: 16px; box-shadow: var(--shadow-sm); }
  .panel > h2 { margin: 0 0 14px; font-size: .74rem; text-transform: uppercase; letter-spacing: .09em; color: var(--muted); font-weight: 800; }
  .panel textarea {
    width: 100%; min-height: 116px; padding: 12px 13px;
    background: #fff; color: var(--ink); border: 1px solid var(--line); border-radius: 12px;
    font: 12.5px/1.5 ui-monospace, "Cascadia Code", Consolas, monospace; outline: none; resize: vertical;
  }
  .panel textarea:focus { border-color: var(--green); box-shadow: 0 0 0 4px rgba(0, 197, 107, .13); }
  .panel input[type=text] {
    width: 100%; height: 48px; padding: 0 13px; background: #fff; color: var(--ink);
    border: 1px solid var(--line); border-radius: 12px; font: inherit; font-size: .95rem; outline: none;
  }
  .panel input[type=text]:focus { border-color: var(--green); box-shadow: 0 0 0 4px rgba(0, 197, 107, .13); }
  .row { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-top: 12px; }
  .msg { font-size: .85rem; font-weight: 600; color: var(--muted); }
  .msg.ok { color: var(--green-ink); }
  .msg.bad { color: #b0251b; }
  .btn.danger { background: #fff1f0; color: #a8261c; border: 1px solid #ffd7d3; font-weight: 800; }
  .btn.danger:hover { background: #ffe8e6; box-shadow: none; }
  .kv { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-top: 14px; }
  .kv > div { background: var(--wash); border: 1px solid var(--line-soft); border-radius: 12px; padding: 11px 13px; }
  .kv .k { font-size: .66rem; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); font-weight: 800; }
  .kv .v { font-size: .92rem; font-weight: 700; margin-top: 3px; word-break: break-word; }
  .lessons { max-height: 280px; overflow: auto; margin-top: 14px; border-top: 1px solid var(--line); }
  .lessons div { padding: 8px 2px; border-bottom: 1px solid var(--line-soft); font-size: .87rem; display: flex; gap: 10px; }
  .lessons span.n { color: var(--muted); font-variant-numeric: tabular-nums; min-width: 26px; }
  .head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
  .head h1 { font-size: 1.6rem; letter-spacing: -.04em; }
  .head .who { color: var(--muted); font-size: .85rem; font-weight: 600; }
  .hint { font-size: .8rem; color: var(--muted); margin-top: 10px; }
  .hint code { background: var(--wash); border: 1px solid var(--line-soft); border-radius: 5px; padding: 1px 5px; font-size: .95em; }
</style>
</head>
<body class="ui">

<?php if ($fresh): ?>

<div class="shell narrow">
  <div style="text-align:center;margin-bottom:22px">
    <a class="brand" href="/" style="justify-content:center"><span class="dot">C</span> Copyclass</a>
    <p class="tiny" style="margin-top:10px">Admin — cookies sirf yahan se manage hoti hain</p>
  </div>

  <div class="panel">
    <?php if ($error !== ''): ?><div class="alert bad"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="post" autocomplete="off">
      <input type="hidden" name="do" value="login">
      <label class="field">
        <span>Email</span>
        <input name="email" type="email" required autofocus value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>">
      </label>
      <label class="field">
        <span>Password</span>
        <input name="password" type="password" required>
      </label>
      <button class="btn btn-primary btn-block" type="submit" <?= $busy > 0 ? 'disabled' : '' ?>>Log in</button>
    </form>

    <?php if ($busy > 0): ?>
      <p class="hint">Bohat zyada ghalat koshishein — <?= (int)$busy ?> second baad.</p>
    <?php endif; ?>
  </div>

  <p class="tiny center"><a href="/">← landing page</a></p>
</div>

<?php else: ?>

<div class="shell" style="max-width:880px;padding-top:34px">

  <div class="head">
    <a class="brand" href="/"><span class="dot">C</span> Copyclass</a>
    <span class="who">admin · <?= htmlspecialchars($user['email']) ?></span>
    <span style="flex:1"></span>
    <a class="btn btn-ghost btn-sm" href="/">site</a>
    <form method="post" style="margin:0">
      <input type="hidden" name="do" value="logout">
      <button class="btn btn-ghost btn-sm" type="submit">Log out</button>
    </form>
  </div>

  <div class="panel">
    <h2>Status</h2>
    <div class="row" style="margin-top:0">
      <span id="s-backend" class="pill">backend…</span>
      <span id="s-cookie" class="pill">cookies…</span>
      <span id="s-ffmpeg" class="pill">ffmpeg…</span>
      <span id="s-php" class="pill">php…</span>
      <button class="btn btn-ghost btn-sm" id="recheck" type="button">Re-check</button>
    </div>
    <div class="kv">
      <div><div class="k">Cookie file</div><div class="v" id="k-file">—</div></div>
      <div><div class="k">Age</div><div class="v" id="k-age">—</div></div>
      <div><div class="k">Account</div><div class="v" id="k-user">—</div></div>
      <div><div class="k">Visitors</div><div class="v" id="k-users">—</div></div>
    </div>
  </div>

  <div class="panel">
    <h2>Cookies</h2>
    <textarea id="cookies" spellcheck="false"
      placeholder="Skillshare cookies yahan paste karein — JSON export, Netscape cookies.txt, ya raw Cookie header"></textarea>
    <div class="row">
      <button class="btn btn-primary" id="save" type="button">Save</button>
      <button class="btn btn-ghost" id="test" type="button">Test live</button>
      <button class="btn danger" id="clear" type="button">Clear</button>
      <span class="msg" id="cmsg"></span>
    </div>
    <p class="hint">
      Chrome: DevTools → Application → Cookies → skillshare.com → koi bhi request ka
      <code>Cookie</code> header copy karein. Save ke baad <b>Test live</b> chala kar dekhein ke
      <b>logged in</b> aata hai.
    </p>
  </div>

  <div class="panel">
    <h2>Class tester</h2>
    <input id="url" type="text" spellcheck="false"
           placeholder="https://www.skillshare.com/en/classes/class-name/1234567890">
    <div class="row">
      <button class="btn btn-primary" id="probe" type="button">Check link</button>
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

  const fmtAge = (s) => {
    if (s === null) return '—';
    if (s < 90) return s + ' sec';
    if (s < 5400) return Math.round(s / 60) + ' min';
    if (s < 172800) return Math.round(s / 3600) + ' hours';
    return Math.round(s / 86400) + ' days';
  };

  async function status() {
    try {
      const d = await api('health');
      const be = $('#s-backend');
      be.textContent = d.backend === 'python' ? 'TLS · python' : 'plain curl';
      be.className = 'pill ' + (d.backend === 'python' ? 'live' : 'warn');

      const ck = $('#s-cookie');
      const map = {
        live: ['live', 'cookies live'], missing: ['warn', 'cookies nahi'],
        blocked: ['bad', 'cloudflare blocked'], guest: ['warn', 'guest session'],
        check: ['warn', 'check failed'], error: ['bad', 'probe error'],
      };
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
      $('#k-users').textContent = d.users === undefined || d.users === null ? '—' : d.users;
    } catch (e) {
      $('#s-backend').textContent = 'server se baat nahi hui';
      $('#s-backend').className = 'pill bad';
    }
  }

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