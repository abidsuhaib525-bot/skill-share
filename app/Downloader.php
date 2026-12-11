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
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$started, &$status, $safe): int {
                $trim = trim($line);

                if (preg_match('~^HTTP/\d(?:\.\d)?\s+(\d{3})~', $trim, $m)) {
                    $status = (int)$m[1];
                    return strlen($line);
                }

                if (stripos($trim, 'content-type:') === 0) {
                    $type = trim(substr($trim, 13));
                    if ($type !== '') {
                        header('Content-Type: ' . $type);
                    }
                    return strlen($line);
                }

                if (stripos($trim, 'content-length:') === 0) {
                    header('Content-Length: ' . trim(substr($trim, 15)));
                    return strlen($line);
                }

                if (stripos($trim, 'content-range:') === 0) {
                    header('Content-Range: ' . trim(substr($trim, 14)));
                    return strlen($line);
                }

                if (stripos($trim, 'accept-ranges:') === 0) {
                    header('Accept-Ranges: bytes');
                    return strlen($line);
                }

                if ($trim === '' && !$started) {
                    $started = true;
                    http_response_code($status >= 200 && $status < 400 ? $status : 502);
                    header('Content-Disposition: attachment; filename="' . $safe . '"');
                    header('Cache-Control: no-store');
                    header('X-Accel-Buffering: no');
                }

                return strlen($line);
            },
            CURLOPT_NOPROGRESS        => false,
            CURLOPT_XFERINFOFUNCTION  => static fn(): int => connection_aborted() ? 1 : 0,
            CURLOPT_WRITEFUNCTION     => function ($ch, string $chunk): int {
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

        if (($ok === false || $errno !== 0) && !$started) {
            error_log('mp4 proxy failed: ' . $error);
            http_response_code(502);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'CDN se file nahi aayi: ' . $error]);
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