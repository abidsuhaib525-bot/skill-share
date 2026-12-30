<?php
declare(strict_types=1);

/**
 * Skillshare class + lesson resolution.
 *
 * The class page carries a `unitsData` JSON blob with every unit and session,
 * including per-lesson thumbnail URLs - so the full course listing (previews,
 * durations, ids) costs exactly one request.
 *
 * Per-lesson media comes from /sessions/<id>/stream, which returns signed
 * Cloudflare Stream manifests. Those manifests are the whole feature surface:
 *   - /downloads/default.mp4  -> muxed MP4, resumable, best quality
 *   - #EXT-X-STREAM-INF       -> per-resolution video renditions
 *   - TYPE=AUDIO              -> the audio rendition that pairs with them
 *   - TYPE=SUBTITLES          -> subtitle playlists (VTT, one per language)
 */
final class Resolver
{
    private const CLASS_RE  = '~skillshare\.com/(?:[a-z]{2}/)?classes/([a-z0-9\-]+)/(\d{6,})~i';
    private const LESSON_RE = '~skillshare\.com/(?:[a-z]{2}/)?classes/([a-z0-9\-]+)/(\d{6,})/(\d{6,})~i';

    public function __construct(private Http $http)
    {
    }

    public function isLessonUrl(string $url): bool
    {
        return (bool)preg_match(self::LESSON_RE, $url);
    }

    public function classId(string $url): ?string
    {
        return preg_match(self::CLASS_RE, $url, $m) ? $m[2] : null;
    }

    /**
     * @return array{title:string,cover:string,lessons:array<int,array<string,mixed>>}
     */
    public function classInfo(string $url): array
    {
        $res = $this->http->get(
            $this->normalize($url),
            ['Referer' => 'https://www.skillshare.com/'],
            6_000_000
        );

        if ($res['status'] === 403 || stripos($res['body'], 'Just a moment') !== false) {
            throw new RuntimeException('Cloudflare ne block kar diya - cookies refresh karein');
        }
        if ($res['status'] !== 200) {
            throw new RuntimeException('class page status ' . $res['status']);
        }

        $html = $res['body'];
        $base = $this->lessonBase($html, $url);
        $lessons = $this->lessonsFromUnits($html, $base);

        if ($lessons === []) {
            $lessons = $this->lessonsFromJson($html, $base);
        }

        $sku = $this->classId($url);
        $resources = $sku !== null ? $this->resources($sku) : [];

        return [
            'title'     => $this->titleOf($html) ?? 'Skillshare class',
            'cover'     => $this->coverOf($html),
            'lessons'   => $lessons,
            'resources' => $resources,
        ];
    }

    /**
     * Class attachments (worksheets, project files, presets) from the class
     * GraphQL field. Empty for guests or classes without resources; failures
     * degrade to an empty list so a class page never breaks over attachments.
     *
     * @return array<int,array{title:string,url:string,size:string,filename:string}>
     */
    public function resources(string $sku): array
    {
        try {
            $query = 'query ClassResources($sku: String!) { classBySKU(sku: $sku) { resources { title url formattedFileSize } } }';
            $res = $this->http->postJson(
                'https://www.skillshare.com/api/graphql',
                ['operationName' => 'ClassResources', 'query' => $query, 'variables' => ['sku' => $sku]],
                [],
                512 * 1024
            );
            if ($res['status'] !== 200) {
                return [];
            }
            $data = json_decode($res['body'], true);
            $list = $data['data']['classBySKU']['resources'] ?? null;
            if (!is_array($list)) {
                return [];
            }
            $out = [];
            foreach ($list as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $url = trim((string)($item['url'] ?? ''));
                if ($url === '') {
                    continue;
                }
                $path = (string)(parse_url($url, PHP_URL_PATH) ?? '');
                $file = rawurldecode(basename($path));
                $out[] = [
                    'title'    => trim((string)($item['title'] ?? '')) ?: $file ?: 'Resource',
                    'url'      => $url,
                    'size'     => trim((string)($item['formattedFileSize'] ?? '')),
                    'filename' => $file,
                ];
            }
            return $out;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Resources that belong to one lesson. Skillshare stores attachments at
     * class level, so match on lesson title or "Lesson N" markers and fall
     * back to every class resource when the teacher did not label them.
     *
     * @param array<int,array<string,mixed>> $resources
     * @param array<string,mixed>            $lesson
     * @return array<int,array<string,mixed>>
     */
    public function resourcesForLesson(array $resources, array $lesson, int $ordinal): array
    {
        if ($resources === []) {
            return [];
        }
        $title = mb_strtolower(trim((string)($lesson['title'] ?? '')), 'UTF-8');
        $nums = array_unique(array_filter([$ordinal, (int)($lesson['rank'] ?? 0)]));
        $matched = [];
        foreach ($resources as $res) {
            $resTitle = mb_strtolower((string)($res['title'] ?? ''), 'UTF-8');
            $hit = false;
            if (mb_strlen($title) >= 4 && str_contains($resTitle, $title)) {
                $hit = true;
            }
            if (!$hit) {
                foreach ($nums as $n) {
                    if ($n <= 0) {
                        continue;
                    }
                    if (preg_match('~\b(?:lesson|video|part|class)\s*#?\s*0*' . $n . '\b~i', $resTitle)
                        || preg_match('~^0*' . $n . '\s*[._\-)]~i', $resTitle)) {
                        $hit = true;
                        break;
                    }
                }
            }
            if ($hit) {
                $matched[] = $res;
            }
        }
        return $matched !== [] ? $matched : $resources;
    }

    /**
     * Everything playable/downloadable for one session, already absolute URLs.
     *
     * @return array{
     *   mp4:string,hls:string,dash:string,audio:?string,
     *   qualities:array<int,array{height:int,width:int,label:string,url:string}>,
     *   subtitles:array<int,array{lang:string,name:string,url:string}>
     * }
     */
    public function playback(int $sessionId): array
    {
        $res = $this->http->get(
            'https://www.skillshare.com/sessions/' . $sessionId . '/stream',
            [
                'Referer' => 'https://www.skillshare.com/',
                'Accept'  => 'application/json, text/plain, */*',
            ],
            512 * 1024
        );

        if ($res['status'] === 403 || stripos($res['body'], 'Just a moment') !== false) {
            throw new RuntimeException('Cloudflare ne block kar diya - cookies refresh karein');
        }
        if ($res['status'] === 401 || $res['status'] === 400 || $res['status'] === 404) {
            throw new RuntimeException('Is lesson ka access nahi - account mein active plan chahiye');
        }

        $data = json_decode($res['body'], true);
        if (!is_array($data) || !isset($data['streams']) || !is_array($data['streams'])) {
            throw new RuntimeException('stream response samajh nahi aaya');
        }

        $hls = '';
        $dash = '';
        foreach ($data['streams'] as $stream) {
            $type = (string)($stream['type'] ?? '');
            $link = (string)($stream['url'] ?? '');
            if ($type === 'hls') {
                $hls = $link;
            } elseif ($type === 'dash') {
                $dash = $link;
            }
        }

        if ($hls === '') {
            throw new RuntimeException('koi playable stream nahi mila');
        }

        // the signed token lives in the path; [root] addresses downloads/ and manifest/
        $root = explode('/manifest/', $hls)[0];

        $master = $this->master($hls);

        return [
            'mp4'       => $root . '/downloads/default.mp4',
            'hls'       => $hls,
            'dash'      => $dash,
            'audio'     => $master['audio'],
            'qualities' => $master['qualities'],
            'subtitles' => $master['subtitles'],
        ];
    }

    /**
     * Parses the HLS master playlist into renditions, audio and subtitle tracks.
     *
     * @return array{audio:?string,qualities:array<int,array<string,mixed>>,subtitles:array<int,array<string,mixed>>}
     */
    private function master(string $hls): array
    {
        $res = $this->fetchText($hls);
        if ($res === null) {
            return ['audio' => null, 'qualities' => [], 'subtitles' => []];
        }

        $lines = preg_split('~\r?\n~', $res) ?: [];
        $qualities = [];
        $audio = null;
        $subs = [];

        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, '#EXT-X-STREAM-INF:')) {
                $attrs = self::attrs(substr($line, 18));
                $uri = '';
                for ($j = $i + 1; $j < $count; $j++) {
                    $next = trim($lines[$j]);
                    if ($next === '' || str_starts_with($next, '#')) {
                        continue;
                    }
                    $uri = $next;
                    break;
                }
                if ($uri === '' || !isset($attrs['RESOLUTION'])) {
                    continue;
                }
                if (!preg_match('~^(\d+)x(\d+)$~', $attrs['RESOLUTION'], $mm)) {
                    continue;
                }
                $width = (int)$mm[1];
                $height = (int)$mm[2];
                $qualities[$height] = [
                    'height' => $height,
                    'width'  => $width,
                    'label'  => self::label($height),
                    'url'    => self::abs($hls, $uri),
                ];
                continue;
            }

            if (str_starts_with($line, '#EXT-X-MEDIA:')) {
                $attrs = self::attrs(substr($line, 13));
                $type = $attrs['TYPE'] ?? '';
                $uri = $attrs['URI'] ?? '';
                if ($uri === '') {
                    continue;
                }

                if ($type === 'AUDIO' && $audio === null) {
                    $audio = self::abs($hls, $uri);
                } elseif ($type === 'SUBTITLES') {
                    $lang = (string)($attrs['LANGUAGE'] ?? '');
                    if ($lang === '') {
                        continue;
                    }
                    $subs[] = [
                        'lang' => $lang,
                        'name' => (string)($attrs['NAME'] ?? $lang),
                        'url'  => self::abs($hls, $uri),
                    ];
                }
            }
        }

        krsort($qualities);

        return [
            'audio'     => $audio,
            'qualities' => array_values($qualities),
            'subtitles' => $subs,
        ];
    }

    /** Absolute VTT URL for one subtitle track, resolved through its playlist. */
    public function subtitleVtt(array $playback, string $lang): ?string
    {
        $track = null;
        foreach ($playback['subtitles'] as $sub) {
            if (strcasecmp($sub['lang'], $lang) === 0) {
                $track = $sub;
                break;
            }
        }
        if ($track === null) {
            return null;
        }

        // the playlist holds one media entry; .vtt files are served directly
        $body = $this->fetchText($track['url']);
        if ($body === null) {
            return null;
        }

        foreach (preg_split('~\r?\n~', $body) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '' && !str_starts_with($line, '#')) {
                return self::abs($track['url'], $line);
            }
        }

        return null;
    }

    private function fetchText(string $url): ?string
    {
        try {
            $res = $this->http->plain($url, [
                'Referer' => 'https://www.skillshare.com/',
                'Accept'  => '*/*',
            ], 1_000_000);
            return $res['status'] === 200 ? $res['body'] : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** RFC 3986 reference resolution against a base URL. */
    public static function abs(string $base, string $rel): string
    {
        if (preg_match('~^https?://~i', $rel)) {
            return $rel;
        }

        $b = parse_url($base);
        if (!is_array($b) || !isset($b['scheme'], $b['host'])) {
            return $rel;
        }

        $scheme = $b['scheme'];
        $host   = $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');

        if (str_starts_with($rel, '//')) {
            return $scheme . ':' . $rel;
        }
        if (str_starts_with($rel, '/')) {
            return $scheme . '://' . $host . $rel;
        }

        $path = $b['path'] ?? '/';
        $dir = substr($path, 0, (int)strrpos($path, '/') + 1);
        if ($dir === '') {
            $dir = '/';
        }

        $segments = [];
        foreach (explode('/', $dir . $rel) as $seg) {
            if ($seg === '' || $seg === '.') {
                continue;
            }
            if ($seg === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $seg;
        }

        return $scheme . '://' . $host . '/' . implode('/', $segments);
    }

    /** @return array<string,string> */
    private static function attrs(string $line): array
    {
        $out = [];
        if (preg_match_all('~([A-Z0-9\-]+)=("[^"]*"|[^,]*)~', $line, $m, PREG_SET_ORDER)) {
            foreach ($m as $pair) {
                $out[$pair[1]] = trim($pair[2], '"');
            }
        }
        return $out;
    }

    private static function label(int $height): string
    {
        return match (true) {
            $height >= 2160 => '4K',
            $height >= 1440 => '1440p',
            $height >= 1080 => '1080p',
            $height >= 720  => '720p',
            $height >= 480  => '480p',
            $height >= 360  => '360p',
            default         => $height . 'p',
        };
    }

    private function normalize(string $url): string
    {
        if (!preg_match(self::CLASS_RE, $url, $m)) {
            throw new RuntimeException('skillshare class link samajh nahi aaya');
        }
        return 'https://www.skillshare.com/en/classes/' . $m[1] . '/' . $m[2];
    }

    private function lessonBase(string $html, string $url): string
    {
        $slug = 'class';
        $classId = '0';
        if (preg_match(self::CLASS_RE, $url, $m)) {
            $slug = $m[1];
            $classId = $m[2];
        }

        if (preg_match('~"(?:unenrolledUrl|classUrl)"\s*:\s*"https://www\.skillshare\.com/[a-z]{2}/classes/([a-z0-9\-]+)/(\d+)"~i', $html, $mm)) {
            $slug = $mm[1];
            $classId = $mm[2];
        }

        return 'https://www.skillshare.com/en/classes/' . $slug . '/' . $classId;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function lessonsFromUnits(string $html, string $base): array
    {
        $marker = strpos($html, '"unitsData"');
        if ($marker === false) {
            return [];
        }

        $start = strpos($html, '{', $marker);
        if ($start === false) {
            return [];
        }

        $blob = $this->braceSlice($html, $start, 2_000_000);
        if ($blob === null) {
            return [];
        }

        $decoded = json_decode($blob, true);
        if (!is_array($decoded) || !isset($decoded['units'])) {
            return [];
        }

        $out = [];
        foreach ($decoded['units'] as $unit) {
            $unitTitle = trim((string)($unit['title'] ?? ''));
            foreach (($unit['sessions'] ?? []) as $session) {
                $id = $session['id'] ?? null;
                if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
                    continue;
                }

                $thumbs = is_array($session['thumbnails'] ?? null) ? $session['thumbnails'] : [];
                $thumb = (string)($thumbs['large'] ?? $thumbs['medium'] ?? $thumbs['small'] ?? $thumbs['original'] ?? $session['video_mid_thumbnail_url'] ?? '');

                $out[] = [
                    'id'       => (int)$id,
                    'title'    => trim((string)($session['title'] ?? 'Lesson ' . $id)),
                    'unit'     => $unitTitle,
                    'duration' => (string)($session['videoLength'] ?? ''),
                    'seconds'  => (int)($session['videoLengthSeconds'] ?? 0),
                    'rank'     => (int)($session['displayRank'] ?? $session['rank'] ?? count($out) + 1),
                    'thumb'    => $thumb,
                    'url'      => $base . '/' . (int)$id,
                ];
            }
        }

        usort($out, static fn(array $a, array $b): int => $a['rank'] <=> $b['rank']);

        return $out;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function lessonsFromJson(string $html, string $base): array
    {
        $out = [];
        foreach ([
            '~"lessonId"\s*:\s*(\d+)[^}]{0,400}?"title"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"~',
            '~"id"\s*:\s*(\d{6,})[^}]{0,200}?"title"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"~',
        ] as $pattern) {
            if (!preg_match_all($pattern, $html, $matches, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($matches as $m) {
                $id = (int)$m[1];
                $out[$id] = [
                    'id'       => $id,
                    'title'    => trim(stripcslashes($m[2])),
                    'unit'     => '',
                    'duration' => '',
                    'seconds'  => 0,
                    'rank'     => count($out) + 1,
                    'thumb'    => '',
                    'url'      => $base . '/' . $id,
                ];
            }
        }

        return array_values($out);
    }

    private function braceSlice(string $text, int $start, int $maxLen): ?string
    {
        $depth = 0;
        $inString = false;
        $escaped = false;
        $len = strlen($text);
        $limit = min($len, $start + $maxLen);

        for ($i = $start; $i < $limit; $i++) {
            $ch = $text[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }
                continue;
            }

            if ($ch === '"') {
                $inString = true;
            } elseif ($ch === '{') {
                $depth++;
            } elseif ($ch === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($text, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    private function titleOf(string $html): ?string
    {
        if (preg_match('~<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)~i', $html, $m)
            || preg_match('~<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:title["\']~i', $html, $m)) {
            $t = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $t = preg_replace('~s*|s*Skillshares*$~i', '', $t) ?? $t;
            $t = trim(preg_split('~s*|s*~', $t)[0] ?? $t);
            if ($t !== '') {
                return $t;
            }
        }

        if (preg_match('~<title[^>]*>(.*?)</title>~is', $html, $m)) {
            $title = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $title = preg_split('~\s*\|\s*~', $title)[0] ?? $title;
            return $title !== '' ? $title : null;
        }

        return null;
    }

    private function coverOf(string $html): string
    {
        if (preg_match('~https://static\.skillshare\.com/uploads/project/[^"\'\\\\\s]+?cover_800_[^"\'\\\\\s]+?\.(?:jpg|jpeg|png)~i', $html, $m)) {
            return $m[0];
        }

        if (preg_match('~<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)~i', $html, $m)
            || preg_match('~<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']~i', $html, $m)) {
            return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return '';
    }
}