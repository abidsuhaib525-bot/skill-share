<?php
declare(strict_types=1);

final class Http
{
    public const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private ?string $backend = null;
    private string $python;
    private string $impersonate;

    public function __construct(
        private string $cookieFile,
        private ?string $proxy = null,
        private int $timeout = 30,
    ) {
        $cfg = Store::config();
        $this->python = (string)($cfg['python'] ?? 'python');
        $this->impersonate = (string)($cfg['impersonate'] ?? 'chrome');
    }

    /**
     * python = curl_cffi with a Chrome TLS fingerprint (beats Cloudflare),
     * curl   = plain extension, only usable when nothing is challenging.
     */
    public function backend(): string
    {
        if ($this->backend !== null) {
            return $this->backend;
        }

        $pref = (string)(Store::config()['backend'] ?? 'auto');
        if ($pref === 'curl') {
            return $this->backend = 'curl';
        }
        if (!function_exists('exec')) {
            return $this->backend = 'curl';
        }

        $lines = [];
        $code = 1;
        @exec(escapeshellarg($this->python) . ' -c "import curl_cffi" 2>&1', $lines, $code);

        if ($code === 0) {
            return $this->backend = 'python';
        }
        if ($pref === 'python') {
            throw new RuntimeException('python + curl_cffi nahi mila: pip install curl_cffi');
        }
        return $this->backend = 'curl';
    }

    /**
     * @return array{status:int, headers:array<string,string>, body:string, url:string}
     */
    public function get(string $url, array $headers = [], int $maxBytes = 8_388_608): array
    {
        if ($this->backend() === 'python') {
            return $this->viaPython($url, $headers, $maxBytes);
        }
        return $this->viaCurl($url, $headers, $maxBytes);
    }

    /**
     * Cookie-free GET for already-signed CDN URLs (Cloudflare Stream manifests,
     * thumbnails, VTT files). No TLS impersonation needed: the token in the path
     * is the credential, and nothing is grading the fingerprint.
     *
     * @return array{status:int, headers:array<string,string>, body:string, url:string}
     */
    public function plain(string $url, array $headers = [], int $maxBytes = 1_048_576): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('curl extension missing');
        }

        $ch = curl_init();
        $respHeaders = [];
        $body = '';
        $truncated = false;

        $lines = [];
        foreach (array_merge(['Accept' => '*/*', 'User-Agent' => self::UA], $headers) as $k => $v) {
            $lines[] = $k . ': ' . $v;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_ENCODING       => '',
            CURLOPT_HTTPHEADER     => $lines,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$respHeaders): int {
                $p = strpos($line, ':');
                if ($p !== false && !str_starts_with($line, 'HTTP/')) {
                    $respHeaders[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION  => function ($ch, string $chunk) use (&$body, &$truncated, $maxBytes): int {
                if (strlen($body) + strlen($chunk) > $maxBytes) {
                    $body .= substr($chunk, 0, max(0, $maxBytes - strlen($body)));
                    $truncated = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);

        curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $final = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        return [
            'status'  => $status,
            'headers' => $respHeaders,
            'body'    => $body,
            'url'     => $final !== '' ? $final : $url,
        ];
    }

    /**
     * JSON POST through the same Chrome-fingerprinted helper, so cookie auth
     * works against Skillshare's GraphQL endpoint.
     *
     * @return array{status:int, headers:array<string,string>, body:string, url:string}
     */
    public function postJson(string $url, array $payload, array $headers = [], int $maxBytes = 2_097_152): array
    {
        $bodyFile = CACHE_DIR . '/pyb_' . bin2hex(random_bytes(6)) . '.json';
        @file_put_contents($bodyFile, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}');
        try {
            $headers = array_merge([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Origin' => 'https://www.skillshare.com',
                'Referer' => 'https://www.skillshare.com/',
            ], $headers);
            if ($this->backend() === 'python') {
                return $this->viaPython($url, $headers, $maxBytes, 'POST', $bodyFile);
            }
            return $this->viaCurl($url, $headers, $maxBytes, 'POST', $bodyFile);
        } finally {
            @unlink($bodyFile);
        }
    }

    private function viaPython(string $url, array $headers, int $maxBytes, string $method = 'GET', ?string $bodyFile = null): array
    {
        $outFile = CACHE_DIR . '/py_' . bin2hex(random_bytes(6)) . '.json';

        $cmd = escapeshellarg($this->python)
            . ' ' . escapeshellarg(APP_ROOT . '/helper/fetch.py')
            . ' --url ' . escapeshellarg($url)
            . ' --out ' . escapeshellarg($outFile)
            . ' --cookies ' . escapeshellarg($this->cookieFile)
            . ' --referer ' . escapeshellarg((string)($headers['Referer'] ?? 'https://www.skillshare.com/'))
            . ' --impersonate ' . escapeshellarg($this->impersonate)
            . ' --max-bytes ' . $maxBytes
            . ' --headers ' . escapeshellarg(json_encode($headers, JSON_UNESCAPED_SLASHES) ?: '{}')
            . ' --method ' . escapeshellarg($method)
            . ($bodyFile !== null ? ' --data-file ' . escapeshellarg($bodyFile) : '')
            . ' --timeout ' . max(10, $this->timeout);

        $lines = [];
        $code = 1;
        @exec($cmd . ' 2>&1', $lines, $code);

        $raw = is_file($outFile) ? (string)@file_get_contents($outFile) : '';
        @unlink($outFile);

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new RuntimeException('fetch helper fail: ' . substr(implode(' ', $lines), 0, 300));
        }
        if (empty($data['ok'])) {
            throw new RuntimeException('fetch helper: ' . (string)($data['error'] ?? 'unknown'));
        }

        return [
            'status'  => (int)($data['status'] ?? 0),
            'headers' => is_array($data['headers'] ?? null) ? $data['headers'] : [],
            'body'    => (string)($data['body'] ?? ''),
            'url'     => (string)($data['url'] ?? $url),
        ];
    }

    private function viaCurl(string $url, array $headers, int $maxBytes, string $method = 'GET', ?string $bodyFile = null): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('curl extension bhi nahi hai - pip install curl_cffi');
        }

        $ch = curl_init();
        $respHeaders = [];
        $body = '';
        $truncated = false;

        $lines = [];
        foreach (array_merge([
            'Accept'          => 'text/html,application/json,application/xhtml+xml,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'User-Agent'      => self::UA,
        ], $headers) as $k => $v) {
            $lines[] = $k . ': ' . $v;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 8,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_ENCODING       => '',
            CURLOPT_HTTPHEADER     => $lines,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_COOKIEJAR      => defined('JAR_FILE') ? JAR_FILE : $this->cookieFile,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$respHeaders): int {
                $p = strpos($line, ':');
                if ($p !== false && !str_starts_with($line, 'HTTP/')) {
                    $respHeaders[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION  => function ($ch, string $chunk) use (&$body, &$truncated, $maxBytes): int {
                if (strlen($body) + strlen($chunk) > $maxBytes) {
                    $body .= substr($chunk, 0, max(0, $maxBytes - strlen($body)));
                    $truncated = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);

        if ($this->proxy) {
            curl_setopt($ch, CURLOPT_PROXY, $this->proxy);
        }

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyFile !== null ? (string)@file_get_contents($bodyFile) : '');
        }

        curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $final = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        if ($errno !== 0 && !$truncated) {
            throw new RuntimeException('network: ' . $error);
        }

        return [
            'status'  => $status,
            'headers' => $respHeaders,
            'body'    => $body,
            'url'     => $final !== '' ? $final : $url,
        ];
    }

    public static function absolute(string $base, string $ref): string
    {
        if (preg_match('~^https?://~i', $ref)) {
            return $ref;
        }
        $p = parse_url($base);
        if (!is_array($p) || !isset($p['scheme'], $p['host'])) {
            return $ref;
        }
        $origin = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        if (str_starts_with($ref, '//')) {
            return $p['scheme'] . ':' . $ref;
        }
        if (str_starts_with($ref, '/')) {
            return $origin . $ref;
        }
        $dir = rtrim(dirname($p['path'] ?? '/'), '/\\');
        return $origin . ($dir === '' ? '' : $dir) . '/' . $ref;
    }
}