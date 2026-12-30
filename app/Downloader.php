<?php
declare(strict_types=1);

/**
 * Byte delivery for everything the app hands to a browser.
 *
 * Three shapes:
 *   mp4()      - proxies the muxed Cloudflare MP4, Range passthrough, resumable
 *   quality()  - remuxes one HLS rendition + its audio through ffmpeg as a
 *                fragmented MP4 streamed straight to the client (no temp files)
 *   subtitle() - serves a VTT track, optionally converted to SRT
 */
final class Downloader
{
    private const FFMPEG_ARGS = [
        '-hide_banner',
        '-nostdin',
        '-loglevel', 'error',
    ];

    public function __construct(private Http $http)
    {
    }

    /** ffmpeg is optional: without it only the muxed best-quality path is offered. */
    public static function ffmpegPath(): ?string
    {
        $configured = (string)(Store::config()['ffmpeg'] ?? 'ffmpeg');

        foreach ([$configured, 'ffmpeg'] as $candidate) {
            if ($candidate === '') {
                continue;
            }
            if (is_file($candidate)) {
                return $candidate;
            }
            if (!function_exists('exec')) {
                return null;
            }
            $lines = [];
            $code = 1;
            @exec(escapeshellarg($candidate) . ' -version 2>&1', $lines, $code);
            if ($code === 0) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Streams the signed CDN MP4 through, forwarding Range so downloads resume
     * and so a 2 GB lecture costs no disk and no memory.
     */
    public function mp4(string $url, string $filename): never
    {
        $safe = $this->safeName($filename, 'mp4');
        $url = $this->resolve($url);

        $headers = [
            'Referer: https://www.skillshare.com/',
            'Origin: https://www.skillshare.com',
            'Accept: */*',
            'Accept-Encoding: identity',
            'User-Agent: ' . Http::UA,
        ];

        $range = (string)($_SERVER['HTTP_RANGE'] ?? '');
        if ($range !== '' && preg_match('~^bytes=\d*-\d*$~', $range)) {
            $headers[] = 'Range: ' . $range;
        }

        // a single-threaded worker must not stay pinned pushing bytes into a
        // socket nobody is reading after the tab closes
        ignore_user_abort(false);
        @set_time_limit(0);

        $started = false;
        $streaming = false;
        $status = 200;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 0,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$started, &$streaming, &$status, $safe): int {
                $trim = trim($line);

                if (preg_match('~^HTTP/\d(?:\.\d)?\s+(\d{3})~', $trim, $m)) {
                    $status = (int)$m[1];
                    return strlen($line);
                }

                if ($started) {
                    return strlen($line);
                }

                $ok = $status >= 200 && $status < 300;
                if (stripos($trim, 'content-type:') === 0) {
                    $type = trim(substr($trim, 13));
                    if ($type !== '' && $ok) {
                        header('Content-Type: ' . $type);
                    }
                    return strlen($line);
                }

                if (stripos($trim, 'content-length:') === 0) {
                    if ($ok) {
                        header('Content-Length: ' . trim(substr($trim, 15)));
                    }
                    return strlen($line);
                }

                if (stripos($trim, 'content-range:') === 0) {
                    if ($ok) {
                        header('Content-Range: ' . trim(substr($trim, 14)));
                    }
                    return strlen($line);
                }

                if (stripos($trim, 'accept-ranges:') === 0) {
                    if ($ok) {
                        header('Accept-Ranges: bytes');
                    }
                    return strlen($line);
                }

                if ($trim === '' && !$started) {
                    $started = true;
                    $streaming = $ok;
                    http_response_code($ok ? $status : 502);
                    if ($ok) {
                        header('Content-Disposition: attachment; filename="' . $safe . '"');
                        header('Cache-Control: no-store');
                        header('X-Accel-Buffering: no');
                    }
                }

                return strlen($line);
            },
            CURLOPT_NOPROGRESS        => false,
            CURLOPT_XFERINFOFUNCTION  => static fn(): int => connection_aborted() ? 1 : 0,
            CURLOPT_WRITEFUNCTION     => function ($ch, string $chunk) use (&$streaming): int {
                if (!$streaming) {
                    return strlen($chunk);
                }
                echo $chunk;
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                @flush();
                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if (!$streaming) {
            error_log('mp4 proxy failed: status ' . $status . ' ' . $error);
            http_response_code(502);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'CDN se file nahi aayi (HTTP ' . $status . ')']);
        } elseif ($ok === false || $errno !== 0) {
            error_log('mp4 proxy cut: ' . $error);
        }

        exit;
    }

    /**
     * Remuxes a specific rendition (video playlist + audio playlist) with
     * `-c copy`, so the result keeps the exact source bitrate at that height.
     * Output is fragmented MP4 piped to the client: bytes start flowing in about
     * a second instead of after the whole file has been assembled.
     *
     * @param array{height:int,width:int,label:string,url:string} $rendition
     */
    public function quality(array $rendition, ?string $audio, string $filename): never
    {
        $ffmpeg = self::ffmpegPath();
        if ($ffmpeg === null) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'    => false,
                'error' => 'ffmpeg nahi mila - quality options ke liye ffmpeg chahiye',
            ]);
            exit;
        }

        $safe = $this->safeName($filename, 'mp4');

        ignore_user_abort(false);
        @set_time_limit(0);

        $args = array_merge([$ffmpeg], self::FFMPEG_ARGS, [
            '-headers', "Referer: https://www.skillshare.com/\r\n",
            '-i', $rendition['url'],
        ]);

        if ($audio !== null) {
            $args = array_merge($args, ['-i', $audio]);
        }

        $args = array_merge($args, ['-map', '0:v:0']);

        if ($audio !== null) {
            $args = array_merge($args, ['-map', '1:a:0']);
        }

        $args = array_merge($args, [
            '-c', 'copy',
            '-movflags', 'frag_keyframe+empty_moov+default_base_moof',
            '-f', 'mp4',
            'pipe:1',
        ]);

        // stderr goes to a file: a full stderr pipe would block ffmpeg and
        // stream_select on Windows pipe handles is unreliable, so stdout is read
        // in plain blocking mode instead
        $errFile = CACHE_DIR . '/ff_' . bin2hex(random_bytes(6)) . '.log';

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['file', $errFile, 'w'],
        ];

        $proc = @proc_open($args, $descriptors, $pipes);
        if (!is_resource($proc)) {
            @unlink($errFile);
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'ffmpeg start nahi hua']);
            exit;
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], true);

        http_response_code(200);
        header('Content-Type: video/mp4');
        header('Content-Disposition: attachment; filename="' . $safe . '"');
        header('Accept-Ranges: none');
        header('Cache-Control: no-store');
        header('X-Accel-Buffering: no');

        $sent = 0;

        while (!feof($pipes[1])) {
            $chunk = fread($pipes[1], 131072);
            if ($chunk === false) {
                break;
            }
            if ($chunk === '') {
                if (feof($pipes[1])) {
                    break;
                }
                continue;
            }

            echo $chunk;
            $sent += strlen($chunk);

            if (ob_get_level() > 0) {
                @ob_flush();
            }
            @flush();

            if (connection_aborted()) {
                @proc_terminate($proc, 9);
                break;
            }
        }

        @fclose($pipes[1]);
        @proc_close($proc);

        $stderr = is_file($errFile) ? (string)@file_get_contents($errFile) : '';
        @unlink($errFile);

        if ($sent === 0 && $stderr !== '') {
            error_log('ffmpeg empty output: ' . trim($stderr));
        }

        exit;
    }

    /** Serves a subtitle track as .vtt, or .srt when $format is "srt". */
    /**
     * $inline keeps the response playable by a <track> element. A track fetch
     * that arrives as Content-Disposition: attachment is discarded by the
     * browser and the track ends up in the error state.
     */
    public function subtitle(string $vttUrl, string $baseName, string $format, bool $inline = false): never
    {
        $res = $this->http->plain($vttUrl, ['Referer' => 'https://www.skillshare.com/'], 4_000_000);
        if ($res['status'] !== 200 || $res['body'] === '') {
            http_response_code(502);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'subtitle file nahi mili']);
            exit;
        }

        $body = $res['body'];
        $format = strtolower($format) === 'srt' ? 'srt' : 'vtt';

        if ($format === 'srt') {
            $body = self::toSrt($body);
        }

        $ext = $format === 'srt' ? 'srt' : 'vtt';
        $type = $format === 'srt' ? 'application/x-subrip; charset=utf-8' : 'text/vtt; charset=utf-8';

        header('Content-Type: ' . $type);
        header($inline
            ? 'Content-Disposition: inline; filename="' . $this->safeName($baseName, $ext) . '"'
            : 'Content-Disposition: attachment; filename="' . $this->safeName($baseName, $ext) . '"');
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-store');
        echo $body;
        exit;
    }

    private static function toSrt(string $vtt): string
    {
        $out = [];
        $index = 0;

        foreach (preg_split('~\r?\n~', $vtt) ?: [] as $line) {
            $trim = trim($line);

            if ($trim === '' || $trim === 'WEBVTT' || str_starts_with($trim, 'X-TIMESTAMP-MAP')
                || str_starts_with($trim, 'NOTE') || str_starts_with($trim, 'STYLE') || str_starts_with($trim, 'REGION')) {
                continue;
            }

            if (preg_match('~^\d{1,2}:\d{2}(?::\d{2})?[.,]\d{3}\s*-->\s*\d{1,2}:\d{2}(?::\d{2})?[.,]\d{3}~', $trim)) {
                $index++;
                $out[] = (string)$index;
                $out[] = preg_replace('~(\d)[.,](\d{3})~', '$1,$2', $trim);
                continue;
            }

            $out[] = $trim;
        }

        return implode("\r\n", $out) . "\r\n";
    }

    /**
     * Cloudflare answers /downloads/default.mp4 with a 302 to the actual signed
     * object. Resolving it up front keeps the browser response a clean 200/206
     * instead of a redirect with no body.
     */
    private function resolve(string $url): string
    {
        $headers = [
            'Referer: https://www.skillshare.com/',
            'Origin: https://www.skillshare.com',
            'Accept: */*',
            'User-Agent: ' . Http::UA,
        ];

        foreach (['HEAD', 'GET'] as $method) {
            $ch = curl_init($url);
            $opts = [
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_CONNECTTIMEOUT => 12,
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ];
            if ($method === 'HEAD') {
                $opts[CURLOPT_NOBODY] = true;
            } else {
                $opts[CURLOPT_RANGE] = '0-0';
                $opts[CURLOPT_WRITEFUNCTION] = static fn($c, string $b): int => strlen($b);
            }
            curl_setopt_array($ch, $opts);
            curl_exec($ch);
            $effective = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $errno = curl_errno($ch);
            curl_close($ch);

            if ($errno === 0 && $effective !== '' && $code >= 200 && $code < 400 && $effective !== $url) {
                return $effective;
            }
        }

        return $url;
    }

    /**
     * Opens a remote file as a readable stream (HTTP/CDN). Used by the ZIP
     * builder; the handle is pulled chunk by chunk so memory stays flat.
     *
     * @return array{stream:resource,length:?int,close:callable,type:string}
     */
    public function openHttpStream(string $url, array $headers = []): array
    {
        $host = strtolower((string)(parse_url($url, PHP_URL_HOST) ?? ''));
        $defaults = [
            'Referer'         => 'https://www.skillshare.com/',
            'Accept'          => '*/*',
            'Accept-Encoding' => 'identity',
            'User-Agent'      => Http::UA,
        ];
        if ($host === 'skillshare.com' || str_ends_with($host, '.skillshare.com')) {
            $cookie = Store::cookieHeader();
            if ($cookie !== '') {
                $defaults['Cookie'] = $cookie;
            }
        }

        $lines = [];
        foreach (array_merge($defaults, $headers) as $k => $v) {
            $lines[] = $k . ': ' . $v;
        }

        $ctx = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'header'          => implode("\r\n", $lines),
                'follow_location' => 1,
                'max_redirects'   => 6,
                'timeout'         => 25,
                'ignore_errors'   => true,
                'protocol_version' => 1.1,
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);

        $fp = @fopen($url, 'rb', false, $ctx);
        if (!is_resource($fp)) {
            throw new RuntimeException('source open nahi hua');
        }

        $status = 0;
        $resp = [];
        $rawHeaders = function_exists('http_get_last_response_headers')
            ? (http_get_last_response_headers() ?? [])
            : ($http_response_header ?? []);
        foreach ($rawHeaders as $line) {
            if (preg_match('~^HTTP/\d(?:\.\d)?\s+(\d{3})~', $line, $m)) {
                $status = (int)$m[1];
                $resp = [];
                continue;
            }
            $p = strpos($line, ':');
            if ($p !== false) {
                $resp[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
            }
        }

        if ($status !== 200 && $status !== 206) {
            @fclose($fp);
            throw new RuntimeException('source http ' . $status);
        }

        stream_set_timeout($fp, 60);
        $length = isset($resp['content-length']) && ctype_digit($resp['content-length'])
            ? (int)$resp['content-length']
            : null;

        return [
            'stream' => $fp,
            'length' => $length,
            'type'   => (string)($resp['content-type'] ?? ''),
            'close'  => static function () use ($fp): void {
                if (is_resource($fp)) {
                    @fclose($fp);
                }
            },
        ];
    }

    /**
     * Remuxes one rendition + audio through ffmpeg and exposes stdout as a
     * stream, so the ZIP builder can embed a specific quality without temp files.
     *
     * @param array{height:int,width:int,label:string,url:string} $rendition
     * @return array{stream:resource,length:null,close:callable,type:string}
     */
    public function openFfmpegStream(array $rendition, ?string $audio): array
    {
        $ffmpeg = self::ffmpegPath();
        if ($ffmpeg === null) {
            throw new RuntimeException('ffmpeg nahi mila');
        }

        $args = array_merge([$ffmpeg], self::FFMPEG_ARGS, [
            '-headers', "Referer: https://www.skillshare.com/\r\n",
            '-i', $rendition['url'],
        ]);
        if ($audio !== null) {
            $args = array_merge($args, ['-i', $audio]);
        }
        $args = array_merge($args, ['-map', '0:v:0']);
        if ($audio !== null) {
            $args = array_merge($args, ['-map', '1:a:0']);
        }
        $args = array_merge($args, [
            '-c', 'copy',
            '-movflags', 'frag_keyframe+empty_moov+default_base_moof',
            '-f', 'mp4',
            'pipe:1',
        ]);

        $errFile = CACHE_DIR . '/ffz_' . bin2hex(random_bytes(6)) . '.log';
        $proc = @proc_open($args, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['file', $errFile, 'w'],
        ], $pipes);
        if (!is_resource($proc)) {
            @unlink($errFile);
            throw new RuntimeException('ffmpeg start nahi hua');
        }
        @fclose($pipes[0]);
        stream_set_blocking($pipes[1], true);

        return [
            'stream' => $pipes[1],
            'length' => null,
            'type'   => 'video/mp4',
            'close'  => static function () use ($proc, $pipes, $errFile): void {
                if (is_resource($pipes[1])) {
                    @fclose($pipes[1]);
                }
                @proc_close($proc);
                @unlink($errFile);
            },
        ];
    }

    /**
     * Probe headers for a resource URL without downloading the body. Returns
     * status, content type, Content-Disposition filename and final URL so the
     * caller can tell files from HTML link pages (saved as .url shortcuts).
     *
     * @return array{status:int,type:string,disposition:string,url:string}
     */
    public function probe(string $url): array
    {
        if (!function_exists('curl_init')) {
            return ['status' => 0, 'type' => '', 'disposition' => '', 'url' => $url];
        }

        $resp = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 6,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_RANGE          => '0-0',
            CURLOPT_ENCODING       => '',
            CURLOPT_HTTPHEADER     => ['Referer: https://www.skillshare.com/', 'User-Agent: ' . Http::UA, 'Accept: */*'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$resp): int {
                if (preg_match('~^HTTP/\d(?:\.\d)?\s+(\d{3})~', $line, $m)) {
                    $resp = ['status' => (int)$m[1]];
                    return strlen($line);
                }
                $p = strpos($line, ':');
                if ($p !== false) {
                    $resp[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION  => static function ($ch, string $chunk): int {
                return 0; // headers already captured; drop the single byte body
            },
        ]);
        curl_exec($ch);
        $final = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        return [
            'status'      => (int)($resp['status'] ?? 0),
            'type'        => (string)($resp['content-type'] ?? ''),
            'disposition' => (string)($resp['content-disposition'] ?? ''),
            'url'         => $final !== '' ? $final : $url,
        ];
    }

    /**
     * Builds ZIP items for a resource list: downloadable files stream from
     * their URL, everything else becomes a .url shortcut carrying the link.
     *
     * @param array<int,array<string,mixed>> $resources
     * @return array<int,array{name:string,open:callable}>
     */
    public function resourceItems(array $resources, string $folder): array
    {
        $items = [];
        $used = [];

        foreach ($resources as $res) {
            $url = trim((string)($res['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $title = trim((string)($res['title'] ?? ''));
            $probe = $this->probe($url);
            $type = strtolower((string)$probe['type']);
            $downloadable = $probe['status'] >= 200 && $probe['status'] < 300
                && $type !== '' && !str_contains($type, 'text/html');

            if ($downloadable) {
                $disp = self::dispositionName($probe['disposition']);
                $urlName = rawurldecode(basename((string)(parse_url($probe['url'], PHP_URL_PATH) ?? '')));
                $name = $this->resourceFileName($title, $disp !== '' ? $disp : $urlName);
                $full = $this->uniqueName($folder, $name, $used);
                $items[] = [
                    'name' => $full,
                    'open' => function () use ($url): array {
                        return $this->openHttpStream($url);
                    },
                ];
                continue;
            }

            $shortcut = $this->safeFolder($title !== '' ? $title : 'resource') . '.url';
            $full = $this->uniqueName($folder, $shortcut, $used);
            $text = $url . "\n";
            $items[] = [
                'name' => $full,
                'open' => static function () use ($text): array {
                    $fp = fopen('php://temp', 'r+');
                    fwrite($fp, $text);
                    rewind($fp);
                    return [
                        'stream' => $fp,
                        'length' => strlen($text),
                        'type'   => 'text/plain',
                        'close'  => static function () use ($fp): void {
                            @fclose($fp);
                        },
                    ];
                },
            ];
        }

        return $items;
    }

    /**
     * Streams a ZIP straight to the client. Each item opens lazily; a source
     * that fails is skipped and recorded in _MISSING.txt at the archive root
     * so one dead lesson does not ruin a whole-class archive.
     *
     * @param array<int,array{name:string,open:callable}> $items
     */
    public function zipBuild(string $filename, array $items): never
    {
        @set_time_limit(0);
        ignore_user_abort(false);
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $safe = $this->safeName($filename, 'zip');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $safe . '"');
        header('Cache-Control: no-store');
        header('X-Accel-Buffering: no');
        header('Accept-Ranges: none');

        $zip = new ZipStream(static function (string $bytes): void {
            echo $bytes;
            @flush();
        });

        $failed = [];
        foreach ($items as $item) {
            if (connection_aborted()) {
                exit;
            }
            $name = (string)$item['name'];
            try {
                $src = ($item['open'])();
                $stream = $src['stream'] ?? null;
                if (!is_resource($stream)) {
                    throw new RuntimeException('source stream missing');
                }
                $close = $src['close'] ?? (static function () use ($stream): void {
                    @fclose($stream);
                });
                $length = isset($src['length']) && is_int($src['length']) ? $src['length'] : null;

                // probe the first chunk before writing a local header so a dead
                // ffmpeg process or empty response never leaves a 0-byte entry
                $first = @fread($stream, 131072);
                if ($first === false || $first === '') {
                    $close();
                    throw new RuntimeException('empty source');
                }
                $pending = $first;
                $read = static function () use (&$pending, $stream): string {
                    if ($pending !== null) {
                        $chunk = $pending;
                        $pending = null;
                        return $chunk;
                    }
                    $chunk = @fread($stream, 131072);
                    return $chunk === false ? '' : $chunk;
                };
                $zip->addReader($name, $read, $close, $length);
            } catch (Throwable $e) {
                error_log('zip item failed: ' . $name . ' :: ' . $e->getMessage());
                $failed[] = $name . ' - ' . $e->getMessage();
            }
        }

        if ($failed !== []) {
            $zip->addText('_MISSING.txt', "Ye files download nahi ho sakin:\n\n" . implode("\n", $failed) . "\n");
        }
        $zip->finish();
        exit;
    }

    private static function dispositionName(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (preg_match("~filename\\*=UTF-8''([^;]+)~i", $value, $m)) {
            return trim(rawurldecode($m[1]), "\"' ");
        }
        if (preg_match('~filename="([^"]+)"~i', $value, $m)) {
            return trim($m[1]);
        }
        if (preg_match('~filename=([^;]+)~i', $value, $m)) {
            return trim($m[1], "\"' ");
        }
        return '';
    }

    private function resourceFileName(string $title, string $sourceName): string
    {
        $ext = strtolower((string)pathinfo($sourceName, PATHINFO_EXTENSION));
        $ext = (string)preg_replace('~[^a-z0-9]~', '', $ext);
        $base = $title !== '' ? $title : (string)pathinfo($sourceName, PATHINFO_FILENAME);
        $base = $this->safeFolder($base);
        if ($ext !== '' && !preg_match('~\\.' . preg_quote($ext, '~') . '$~i', $base)) {
            $base .= '.' . $ext;
        }
        return mb_substr($base, 0, 140);
    }

    private function uniqueName(string $folder, string $name, array &$used): string
    {
        $ext = (string)pathinfo($name, PATHINFO_EXTENSION);
        $stem = $ext !== '' ? substr($name, 0, -strlen($ext) - 1) : $name;
        $candidate = $name;
        $i = 2;
        while (isset($used[mb_strtolower($folder . '/' . $candidate)])) {
            $candidate = $stem . ' (' . $i . ')' . ($ext !== '' ? '.' . $ext : '');
            $i++;
        }
        $used[mb_strtolower($folder . '/' . $candidate)] = true;
        return $folder . '/' . $candidate;
    }

    /** Folder-safe name without an extension: no slashes, control chars. */
    public function safeFolder(string $name): string
    {
        $name = preg_replace('~[^\p{L}\p{N}\-_ .()]+~u', '', $name) ?? '';
        $name = trim(preg_replace('~\s+~', ' ', $name) ?? '');
        if ($name === '' || $name === '.' || $name === '..') {
            $name = 'Class';
        }
        return mb_substr($name, 0, 100);
    }

    public function safeName(string $name, string $ext): string
    {
        $name = preg_replace('~[^\p{L}\p{N}\-_ .()]+~u', '', $name) ?? 'download';
        $name = trim(preg_replace('~\s+~', ' ', $name) ?? 'download');
        if ($name === '') {
            $name = 'download';
        }
        $ext = preg_replace('~[^a-z0-9]~i', '', $ext) ?: 'bin';
        if (!preg_match('~\.' . $ext . '$~i', $name)) {
            $name .= '.' . $ext;
        }
        return mb_substr($name, 0, 120);
    }
}