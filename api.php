<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$action = (string)($_GET['a'] ?? $_POST['a'] ?? 'health');

// cookie management is the owner's alone
const ADMIN_ONLY = ['cookie', 'cookie_test', 'cookie_clear'];

// everything that spends the owner's session needs a signed-in visitor
const USER_REQUIRED = ['class', 'resolve', 'meta', 'play', 'sub', 'dl', 'zip_check', 'dl_zip', 'dl_res'];

try {
    if (in_array($action, ADMIN_ONLY, true)) {
        Admin::requireJson();
    }
    if (in_array($action, USER_REQUIRED, true)) {
        Users::requireJson();
    }

    $http = http_client();
    $resolver = new Resolver($http);
    $raw = file_get_contents('php://input') ?: '';
    $json = json_decode($raw, true);
    $in = is_array($json) ? $json : $_POST;

    $loadClass = static function (string $url) use ($resolver): array {
        $url = trim($url);
        if ($url === '' || $resolver->classId($url) === null) {
            throw new RuntimeException('class link samajh nahi aaya');
        }
        if (Store::cookieUpdatedAt() === null) {
            throw new RuntimeException('pehle cookies save karein');
        }
        return Store::remember('class2:' . md5($url), 600, static fn() => $resolver->classInfo($url));
    };

    switch ($action) {
        case 'health':
            $cookieAt = Store::cookieUpdatedAt();
            $status = $cookieAt === null ? 'missing' : 'set';
            $user = null;

            if ($cookieAt !== null) {
                try {
                    $probe = $http->get(
                        'https://www.skillshare.com/en/settings/profile',
                        ['Referer' => 'https://www.skillshare.com/'],
                        400 * 1024
                    );
                    $body = $probe['body'];
                    $blocked = $probe['status'] === 403 || stripos($body, 'Just a moment') !== false;

                    // the PHP session cookie is the real logged-in marker; the
                    // profile page renders for guests too, so it cannot decide
                    $hasSession = (bool)preg_match('~(?:^|;\s*)skillshare_user_=~', Store::cookieHeader());

                    if ($blocked) {
                        $status = 'blocked';
                    } elseif ($probe['status'] === 200 && $hasSession) {
                        $status = 'live';
                        if (preg_match('~([A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,})~', urldecode(Store::cookieHeader()), $m)) {
                            $user = $m[1];
                        }
                    } elseif ($probe['status'] === 200) {
                        $status = 'guest';
                    } else {
                        $status = 'check';
                    }
                } catch (Throwable) {
                    $status = 'error';
                }
            }

            json_out([
                'ok'         => true,
                'backend'    => $http->backend(),
                'cookies'    => $status,
                'cookie_age' => $cookieAt !== null ? time() - $cookieAt : null,
                'user'       => Admin::user() !== null ? $user : null,
                'ffmpeg'     => Downloader::ffmpegPath() !== null,
                'php'        => PHP_VERSION,
                'users'      => Admin::user() !== null ? Users::count() : null,
            ]);

        case 'cookie':
            $count = Store::saveCookies((string)($in['cookies'] ?? ''));
            Store::forget('cookie_status');
            json_out(['ok' => true, 'cookies' => $count]);

        case 'cookie_test':
            if (Store::cookieUpdatedAt() === null) {
                json_out(['ok' => true, 'cookies' => 'missing', 'user' => null, 'detail' => 'koi cookie file nahi']);
            }

            $probe = $http->get(
                'https://www.skillshare.com/en/settings/profile',
                ['Referer' => 'https://www.skillshare.com/'],
                400 * 1024
            );
            $blocked = $probe['status'] === 403 || stripos($probe['body'], 'Just a moment') !== false;
            $hasSession = (bool)preg_match('~(?:^|;\s*)skillshare_user_=~', Store::cookieHeader());
            $account = null;
            if (preg_match('~([A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,})~', urldecode(Store::cookieHeader()), $m)) {
                $account = $m[1];
            }

            $state = 'check';
            $detail = 'http ' . $probe['status'];
            if ($blocked) {
                $state = 'blocked';
                $detail = 'cloudflare ne rok diya — thodi der baad try karein';
            } elseif ($probe['status'] === 200 && $hasSession) {
                $state = 'live';
                $detail = 'logged in session mil gaya';
            } elseif ($probe['status'] === 200) {
                $state = 'guest';
                $detail = 'skillshare_user_ cookie nahi mili — dobara copy karein';
            }

            json_out([
                'ok'      => true,
                'cookies' => $state,
                'user'    => $account,
                'detail'  => $detail,
                'age'     => time() - (int)Store::cookieUpdatedAt(),
            ]);

        case 'cookie_clear':
            Store::clearCookies();
            json_out(['ok' => true, 'cookies' => 0]);

        case 'class':
        case 'resolve':
            $url = trim((string)($in['url'] ?? $_GET['url'] ?? ''));
            if ($url === '') {
                fail('link paste karein');
            }
            if (Store::cookieUpdatedAt() === null) {
                fail('pehle cookies save karein', 400, 'cookies');
            }

            $info = $loadClass($url);

            json_out([
                'ok'        => true,
                'title'     => $info['title'],
                'cover'     => $info['cover'],
                'count'     => count($info['lessons']),
                'lessons'   => $info['lessons'],
                'resources' => $info['resources'] ?? [],
                'hint'      => $info['lessons'] === []
                    ? 'Lesson list nahi mili - cookies logged-in account ki hain?'
                    : '',
            ]);

        case 'meta':
            $sid = (int)($_GET['sid'] ?? 0);
            if ($sid <= 0) {
                fail('lesson id missing');
            }

            $playback = Store::remember('stream:' . $sid, 900, fn() => $resolver->playback($sid));

            json_out([
                'ok'        => true,
                'ffmpeg'    => Downloader::ffmpegPath() !== null,
                'qualities' => array_map(
                    static fn(array $q): array => [
                        'height' => $q['height'],
                        'label'  => $q['label'],
                    ],
                    $playback['qualities']
                ),
                'subtitles' => array_map(
                    static fn(array $s): array => ['lang' => $s['lang'], 'name' => $s['name']],
                    $playback['subtitles']
                ),
            ]);

        case 'play':
            $sid = (int)($_GET['sid'] ?? 0);
            if ($sid <= 0) {
                fail('lesson id missing');
            }

            $playback = Store::remember('stream:' . $sid, 900, fn() => $resolver->playback($sid));

            // the signed Cloudflare URLs are public and CORS-open, so the browser
            // plays straight from the CDN: no server bandwidth, instant seeking,
            // adaptive quality. The token expires in about an hour.
            json_out([
                'ok'        => true,
                'hls'       => $playback['hls'],
                'mp4'       => $playback['mp4'],
                'qualities' => array_map(
                    static fn(array $q): array => ['height' => $q['height'], 'label' => $q['label']],
                    $playback['qualities']
                ),
                'subtitles' => array_map(
                    static fn(array $s): array => ['lang' => $s['lang'], 'name' => $s['name']],
                    $playback['subtitles']
                ),
            ]);

        case 'sub':
            $sid = (int)($_GET['sid'] ?? 0);
            $lang = (string)($_GET['lang'] ?? '');
            if ($sid <= 0 || $lang === '') {
                fail('sid aur lang chahiye');
            }

            $playback = Store::remember('stream:' . $sid, 900, fn() => $resolver->playback($sid));
            $vtt = $resolver->subtitleVtt($playback, $lang);
            if ($vtt === null) {
                fail('is language ka subtitle nahi mila', 404);
            }

            $name = (string)($_GET['n'] ?? ('lesson-' . $sid));
            (new Downloader($http))->subtitle(
            $vtt,
            $name . '.' . $lang,
            (string)($_GET['fmt'] ?? 'vtt'),
            ($_GET['inline'] ?? '') === '1',
        );
            exit;

        case 'dl':
            $sid = (int)($_GET['sid'] ?? 0);
            if ($sid <= 0) {
                fail('lesson id missing');
            }

            $name = (string)($_GET['n'] ?? ('lesson-' . $sid));
            $quality = (string)($_GET['q'] ?? 'best');
            $playback = Store::remember('stream:' . $sid, 900, fn() => $resolver->playback($sid));
            $downloader = new Downloader($http);

            if ($quality === '' || $quality === 'best') {
                $downloader->mp4($playback['mp4'], $name);
            }

            $height = (int)$quality;
            $rendition = null;
            foreach ($playback['qualities'] as $candidate) {
                if ($candidate['height'] === $height) {
                    $rendition = $candidate;
                    break;
                }
            }
            if ($rendition === null) {
                fail('ye quality available nahi', 404);
            }

            $downloader->quality($rendition, $playback['audio'], $name . ' [' . $rendition['label'] . ']');
            exit;

        case 'zip_check':
            $url = (string)($in['url'] ?? '');
            $mode = (string)($in['mode'] ?? 'nores');
            $q = (string)($in['q'] ?? 'best');
            if (!in_array($mode, ['withres', 'nores', 'res', 'lesson_res'], true)) {
                fail('mode galat');
            }
            if ($q !== '' && $q !== 'best' && !ctype_digit($q)) {
                fail('quality galat');
            }
            if ($q !== '' && $q !== 'best' && Downloader::ffmpegPath() === null) {
                fail('quality options ke liye ffmpeg chahiye');
            }
            $info = $loadClass($url);
            $lessons = $info['lessons'] ?? [];
            $resources = $info['resources'] ?? [];
            if (in_array($mode, ['withres', 'res', 'lesson_res'], true) && $resources === []) {
                fail('is class ke koi resources nahi mile - cookies login check karein');
            }
            if ($mode === 'lesson_res' && (int)($in['sid'] ?? 0) <= 0) {
                fail('lesson id missing');
            }
            if (!in_array($mode, ['res', 'lesson_res'], true) && $lessons === []) {
                fail('koi lesson nahi mili');
            }
            json_out([
                'ok'        => true,
                'mode'      => $mode,
                'lessons'   => count($lessons),
                'resources' => count($resources),
            ]);

        case 'dl_zip':
            $url = trim((string)($_GET['url'] ?? ''));
            $mode = (string)($_GET['mode'] ?? 'nores');
            $q = (string)($_GET['q'] ?? 'best');
            if ($q === '') {
                $q = 'best';
            }
            if (!in_array($mode, ['withres', 'nores'], true)) {
                fail('mode galat');
            }
            if ($q !== 'best' && !ctype_digit($q)) {
                fail('quality galat');
            }
            if ($q !== 'best' && Downloader::ffmpegPath() === null) {
                fail('quality options ke liye ffmpeg chahiye');
            }
            $info = $loadClass($url);
            $lessons = $info['lessons'] ?? [];
            $resources = $info['resources'] ?? [];
            if ($lessons === []) {
                fail('koi lesson nahi mili');
            }
            if ($mode === 'withres' && $resources === []) {
                fail('is class ke koi resources nahi mile');
            }

            $downloader = new Downloader($http);
            $root = $downloader->safeFolder((string)$info['title']);
            $items = [];
            foreach ($lessons as $i => $l) {
                $num = str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT);
                $name = $root . '/videos/' . $downloader->safeName($num . ' - ' . (string)$l['title'], 'mp4');
                $sid = (int)$l['id'];
                $items[] = [
                    'name' => $name,
                    'open' => static function () use ($resolver, $downloader, $sid, $q): array {
                        $playback = Store::remember('stream:' . $sid, 900, static fn() => $resolver->playback($sid));
                        if ($q === 'best') {
                            return $downloader->openHttpStream($playback['mp4']);
                        }
                        $height = (int)$q;
                        $rendition = null;
                        foreach ($playback['qualities'] as $candidate) {
                            if ((int)$candidate['height'] === $height) {
                                $rendition = $candidate;
                                break;
                            }
                        }
                        if ($rendition === null) {
                            throw new RuntimeException('quality ' . $height . 'p available nahi');
                        }
                        return $downloader->openFfmpegStream($rendition, $playback['audio'] ?? null);
                    },
                ];
            }
            if ($mode === 'withres') {
                $items = array_merge($items, $downloader->resourceItems($resources, $root . '/resources'));
            }
            $fname = $info['title'] . ($mode === 'withres' ? ' (with resources).zip' : ' (videos).zip');
            $downloader->zipBuild($fname, $items);
            exit;

        case 'dl_res':
            $url = trim((string)($_GET['url'] ?? ''));
            $sid = (int)($_GET['sid'] ?? 0);
            $info = $loadClass($url);
            $resources = $info['resources'] ?? [];
            if ($resources === []) {
                fail('is class ke koi resources nahi mile - cookies login check karein');
            }

            $downloader = new Downloader($http);
            $root = $downloader->safeFolder((string)$info['title']);
            $folder = $root . '/resources';
            $fname = $info['title'] . ' - resources.zip';
            if ($sid > 0) {
                $lesson = null;
                $ordinal = 1;
                foreach (($info['lessons'] ?? []) as $i => $l) {
                    if ((int)$l['id'] === $sid) {
                        $lesson = $l;
                        $ordinal = $i + 1;
                        break;
                    }
                }
                if ($lesson !== null) {
                    $resources = $resolver->resourcesForLesson($resources, $lesson, $ordinal);
                    $folder = $root . '/resources/' . $downloader->safeFolder((string)$lesson['title']);
                    $fname = $info['title'] . ' - ' . $lesson['title'] . ' - resources.zip';
                }
            }
            $items = $downloader->resourceItems($resources, $folder);
            if ($items === []) {
                fail('resources download nahi ho sake');
            }
            $downloader->zipBuild($fname, $items);
            exit;

        default:
            fail('unknown action', 404);
    }
} catch (RuntimeException $e) {
    fail($e->getMessage(), 400);
} catch (Throwable $e) {
    error_log('api: ' . $e->getMessage());
    fail('server error: ' . $e->getMessage(), 500);
}