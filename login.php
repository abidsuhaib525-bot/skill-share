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
        $error = 'bohat zyada koshishein — ' . $blocked . ' second baad try karein';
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
        $error = 'email ya password ghalat hai';
        $blocked = Users::blockedFor();
    }
}

$signup = $mode === 'signup';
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
<link rel="stylesheet" href="/assets/ui.css?v=3">
<link rel="stylesheet" href="/assets/scrollfx.css?v=4">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%23061410'/><circle cx='16' cy='16' r='7' fill='%2300ff84'/></svg>">
</head>
<body class="ui">

<div class="auth">
  <aside class="side">
    <a class="brand" href="/"><span class="dot">C</span> Copyclass</a>

    <div>
      <h2>Ek link. Poora course.</h2>
      <p>Skillshare classes HD mein dekhein, subtitles ke saath, aur apne paas rakh lein.</p>

      <div class="mini">
        <div><span>✓</span> Koi Skillshare plan nahi chahiye</div>
        <div><span>✓</span> 1080p tak, player ke andar quality pick</div>
        <div><span>✓</span> Har lesson ki thumbnail, duration, download</div>
      </div>
    </div>

    <p class="tiny" style="color:var(--on-dark-muted)">Personal use · apni classes, apni marzi</p>
  </aside>

  <main class="form-side">
    <div class="box">

      <div class="tabs">
        <a class="<?= $signup ? '' : 'on' ?>" href="/login<?= $next !== '/app' ? '?next=' . urlencode($next) : '' ?>">Log in</a>
        <a class="<?= $signup ? 'on' : '' ?>" href="/signup<?= $next !== '/app' ? '?next=' . urlencode($next) : '' ?>">Sign up</a>
      </div>

      <h1><?= $signup ? 'Account banayein' : 'Wapas aa gaye' ?></h1>
      <p class="sub"><?= $signup ? '20 second lagta hai. Email ke ilawa kuch nahi.' : 'Login karein aur link paste karein.' ?></p>

      <?php if ($error !== ''): ?>
        <div class="alert bad"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" autocomplete="on">
        <input type="hidden" name="do" value="<?= $signup ? 'signup' : 'login' ?>">
        <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">

        <?php if ($signup): ?>
          <label class="field">
            <span>Naam</span>
            <input name="name" type="text" value="<?= htmlspecialchars($name) ?>" placeholder="Aapka naam" autocomplete="name">
          </label>
        <?php endif; ?>

        <label class="field">
          <span>Email</span>
          <input name="email" type="email" required value="<?= htmlspecialchars($email) ?>"
                 placeholder="aap@example.com" autocomplete="email" <?= $signup ? '' : 'autofocus' ?>>
        </label>

        <label class="field">
          <span>Password</span>
          <input name="password" type="password" required minlength="<?= $signup ? '8' : '1' ?>"
                 placeholder="<?= $signup ? 'kam az kam 8 characters' : '••••••••' ?>"
                 autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
        </label>

        <button class="btn btn-primary btn-block btn-lg" type="submit" <?= $blocked > 0 ? 'disabled' : '' ?>>
          <?= $signup ? 'Account banayein' : 'Log in' ?>
        </button>
      </form>

      <p class="foot-note">
        <?php if ($signup): ?>
          Pehle se account hai? <a href="/login">Log in</a>
        <?php else: ?>
          Naya hai? <a href="/signup">Free account banayein</a>
        <?php endif; ?>
        · <a href="/">landing page</a>
      </p>
    </div>
  </main>
</div>

<script src="/assets/vendor/gsap.min.js"></script>
<script src="/assets/pagefx.js"></script>
<script src="/assets/scrollfx.js?v=4"></script>
</body>
</html>