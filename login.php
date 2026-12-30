<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$mode = ($_GET['mode'] ?? '') === 'signup' || basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) === 'signup' ? 'signup' : 'login';
$next = (string)($_GET['next'] ?? '/app');
if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
    $next = '/app';
}

if (Users::current() !== null) {
    header('Location: ' . $next, true, 303);
    exit;
}

$error = '';
$blocked = Users::blockedFor();
$email = '';
$name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = (string)($_POST['do'] ?? 'login');
    $email = trim((string)($_POST['email'] ?? ''));
    $name  = trim((string)($_POST['name'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');

    if ($blocked > 0) {
        $error = 'Bohat zyada koshishein — ' . $blocked . ' second baad try karein.';
    } elseif ($do === 'signup') {
        $mode = 'signup';
        try {
            Users::register($name, $email, $pass);
            header('Location: ' . $next, true, 303);
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    } else {
        $mode = 'login';
        if (Users::login($email, $pass)) {
            header('Location: ' . $next, true, 303);
            exit;
        }
        $error = 'Email ya password ghalat hai.';
        $blocked = Users::blockedFor();
    }
}

$signup = $mode === 'signup';
$qs = $next !== '/app' ? '?next=' . urlencode($next) : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $signup ? 'Sign up' : 'Log in' ?> · Copyclass</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/ui.css?v=6">
<link rel="stylesheet" href="/assets/scrollfx.css?v=5">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%2307150f'/><circle cx='16' cy='16' r='7' fill='%2300ff84'/></svg>">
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

<div class="auth">
  <aside class="side">
    <a class="brand" href="/"><span class="dot">C</span> Copyclass</a>

    <div class="side-mid">
      <h2>Ek link.<br>Poora course.</h2>
      <p>Skillshare class ka URL daalein — HD playback, subtitles aur download, sab ek jagah.</p>

      <div class="courselist" aria-hidden="true">
        <div class="cl-head"><span>Python for Beginners</span><em>27 lessons</em></div>
        <div class="cl-row">
          <span class="cl-thumb">03</span>
          <span class="cl-t"><b>Lists &amp; tuples</b><small>6:08 · 1080p</small></span>
          <span class="cl-state">✓</span>
        </div>
        <div class="cl-row is-now">
          <span class="cl-thumb"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
          <span class="cl-t"><b>Loops</b><small>4:12 · abhi chal raha hai</small></span>
          <span class="cl-state">▶</span>
        </div>
        <div class="cl-row">
          <span class="cl-thumb">05</span>
          <span class="cl-t"><b>Functions</b><small>5:40 · 1080p</small></span>
          <span class="cl-state">↓</span>
        </div>
      </div>
    </div>

    <p class="tiny">Personal use · apni classes, apni marzi</p>
  </aside>

  <main class="form-side">
    <header class="form-top">
      <a class="brand" href="/"><span class="dot">C</span> Copyclass</a>
      <a class="back" href="/">← Wapas site par</a>
    </header>

    <div class="box">
      <nav class="tabs" aria-label="Account">
        <a class="<?= $signup ? '' : 'on' ?>" href="/login<?= $qs ?>"<?= $signup ? '' : ' aria-current="page"' ?>>Log in</a>
        <a class="<?= $signup ? 'on' : '' ?>" href="/signup<?= $qs ?>"<?= $signup ? ' aria-current="page"' : '' ?>>Sign up</a>
      </nav>

      <h1><?= $signup ? 'Naya account.' : 'Wapas aa gaye.' ?></h1>
      <p class="sub"><?= $signup ? '20 second lagta hai — bas email aur ek password.' : 'Login karein aur apna Skillshare link paste karein.' ?></p>

      <?php if ($error !== ''): ?>
        <div class="alert bad" role="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" autocomplete="on" novalidate>
        <input type="hidden" name="do" value="<?= $signup ? 'signup' : 'login' ?>">
        <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">

        <?php if ($signup): ?>
          <div class="field">
            <label for="name">Naam</label>
            <input id="name" name="name" type="text" value="<?= htmlspecialchars($name) ?>" placeholder="Aapka naam" autocomplete="name" autofocus>
          </div>
        <?php endif; ?>

        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" required value="<?= htmlspecialchars($email) ?>"
                 placeholder="aap@example.com" autocomplete="email"<?= $signup ? '' : ' autofocus' ?>>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="pw">
            <input id="password" name="password" type="password" required minlength="<?= $signup ? '8' : '1' ?>"
                   placeholder="<?= $signup ? '8+ characters' : 'Apna password' ?>"
                   autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
            <button type="button" class="pw-toggle" id="pw-toggle" aria-controls="password" aria-pressed="false">Dikhao</button>
          </div>
        </div>

        <?php if ($signup): ?>
          <p class="hint" id="pw-hint">Kam az kam 8 characters.</p>
        <?php endif; ?>

        <button class="btn btn-primary btn-block btn-lg" type="submit"
                data-busy="<?= $signup ? 'Account ban raha hai…' : 'Login ho raha hai…' ?>" <?= $blocked > 0 ? 'disabled' : '' ?>>
          <?= $signup ? 'Account banayein' : 'Log in' ?>
        </button>
      </form>

      <p class="foot-note">
        <?php if ($signup): ?>
          Pehle se account hai? <a href="/login<?= $qs ?>">Log in karein</a>
        <?php else: ?>
          Naya hai? <a href="/signup<?= $qs ?>">Free account banayein</a>
        <?php endif; ?>
      </p>
    </div>
  </main>
</div>

<script>
(() => {
  const pw = document.getElementById('password');
  const tg = document.getElementById('pw-toggle');
  if (pw && tg) {
    tg.addEventListener('click', () => {
      const show = pw.type === 'password';
      pw.type = show ? 'text' : 'password';
      tg.textContent = show ? 'Chhupao' : 'Dikhao';
      tg.setAttribute('aria-pressed', String(show));
      pw.focus();
    });
  }

  const hint = document.getElementById('pw-hint');
  if (pw && hint) {
    const sync = () => {
      const ok = pw.value.length >= 8;
      hint.classList.toggle('ok', ok);
      hint.textContent = ok ? '8+ characters — theek hai.' : 'Kam az kam 8 characters.';
    };
    pw.addEventListener('input', sync);
  }

  const form = document.querySelector('.auth form');
  if (form) {
    form.addEventListener('submit', (e) => {
      if (!form.checkValidity()) {
        e.preventDefault();
        form.reportValidity();
        return;
      }
      const btn = form.querySelector('button[type=submit]');
      if (!btn) return;
      btn.disabled = true;
      btn.classList.add('is-busy');
      btn.textContent = btn.dataset.busy || '…';
    });
  }
})();
</script>
<script src="/assets/vendor/gsap.min.js"></script>
<script src="/assets/pagefx.js"></script>
<script src="/assets/scrollfx.js?v=5"></script>
</body>
</html>
