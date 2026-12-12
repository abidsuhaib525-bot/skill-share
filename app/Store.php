<?php
declare(strict_types=1);

final class Store
{
    private static ?array $config = null;

    public static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }
        if (is_file(CONFIG_FILE)) {
            $raw = @file_get_contents(CONFIG_FILE);
            $cfg = $raw ? json_decode($raw, true) : null;
            if (is_array($cfg)) {
                return self::$config = $cfg;
            }
        }
        $cfg = [
            'backend'     => 'auto',
            'python'      => 'python',
            'impersonate' => 'chrome',
            'ffmpeg'      => 'ffmpeg',
            'proxy'       => null,
            'timeout'     => 40,
            'created'     => gmdate('c'),
        ];
        @file_put_contents(CONFIG_FILE, json_encode($cfg, JSON_PRETTY_PRINT), LOCK_EX);
        return self::$config = $cfg;
    }

    public static function saveConfig(array $cfg): void
    {
        $cfg['updated'] = gmdate('c');
        @file_put_contents(CONFIG_FILE, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
        self::$config = $cfg;
    }

    public static function clearCookies(): void
    {
        @unlink(COOKIE_FILE);
        if (defined('JAR_FILE')) {
            @unlink(JAR_FILE);
        }
        self::forget('cookie_status');
    }

    /**
     * Accepts either a raw "name=value; name2=value2" header or a Netscape
     * cookies.txt dump and rewrites both into data/cookies.txt.
     * Returns the number of cookies written.
     */
    public static function saveCookies(string $raw): int
    {
        $raw = trim($raw);
        if ($raw === '') {
            throw new RuntimeException('empty cookie payload');
        }

        $pairs = [];

        if (str_starts_with($raw, '[')) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                throw new RuntimeException('cookie JSON parse nahi hui');
            }
            foreach ($decoded as $c) {
                if (!is_array($c) || !isset($c['name'], $c['value'])) {
                    continue;
                }
                $pairs[(string)$c['name']] = [
                    'value'  => (string)$c['value'],
                    'domain' => (string)($c['domain'] ?? '.skillshare.com'),
                ];
            }
        } elseif (str_contains($raw, "\t")) {
            foreach (preg_split('/\r?\n/', $raw) as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $f = explode("\t", $line);
                if (count($f) < 7) {
                    continue;
                }
                $domain = $f[0];
                $name   = $f[5];
                $value  = $f[6];
                if ($name === '' || $name[0] === '#') {
                    continue;
                }
                $pairs[$name] = ['value' => $value, 'domain' => $domain];
            }
        } else {
            foreach (explode(';', $raw) as $chunk) {
                if (!str_contains($chunk, '=')) {
                    continue;
                }
                [$name, $value] = explode('=', $chunk, 2);
                $name = trim($name);
                if ($name === '') {
                    continue;
                }
                $pairs[$name] = ['value' => trim($value), 'domain' => '.skillshare.com'];
            }
        }

        if ($pairs === []) {
            throw new RuntimeException('no cookies parsed - paste the raw Cookie header or a Netscape cookies.txt');
        }

        $out = "# Netscape HTTP Cookie File\n# written " . gmdate('c') . "\n";
        $expiry = time() + 60 * 60 * 24 * 120;
        foreach ($pairs as $name => $meta) {
            $domain = $meta['domain'];
            if ($domain === '' || !str_contains($domain, '.')) {
                $domain = '.skillshare.com';
            }
            $out .= implode("\t", [
                $domain,
                'TRUE',
                '/',
                'TRUE',
                (string)$expiry,
                $name,
                $meta['value'],
            ]) . "\n";
        }

        @file_put_contents(COOKIE_FILE, $out, LOCK_EX);
        if (defined('JAR_FILE')) {
            @unlink(JAR_FILE);
        }
        self::$config = null;
        self::forget('cookie_status');

        return count($pairs);
    }

    public static function cookieHeader(): string
    {
        if (!is_file(COOKIE_FILE)) {
            return '';
        }
        $out = [];
        foreach (preg_split('/\r?\n/', (string)@file_get_contents(COOKIE_FILE)) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $f = explode("\t", $line);
            if (count($f) >= 7 && $f[5] !== '') {
                $out[] = $f[5] . '=' . $f[6];
            }
        }
        return implode('; ', $out);
    }

    public static function cookieUpdatedAt(): ?int
    {
        return is_file(COOKIE_FILE) ? (int)@filemtime(COOKIE_FILE) : null;
    }

    public static function put(string $key, mixed $data, int $ttl = 1800): string
    {
        $id = bin2hex(random_bytes(12));
        $file = CACHE_DIR . '/' . sha1($key . ':' . $id) . '.json';
        @file_put_contents($file, json_encode([
            'key' => $key,
            'id'  => $id,
            'ts'  => time(),
            'ttl' => $ttl,
            'data' => $data,
        ], JSON_UNESCAPED_SLASHES), LOCK_EX);
        return $id;
    }

    public static function get(string $key, string $id): mixed
    {
        $file = CACHE_DIR . '/' . sha1($key . ':' . $id) . '.json';
        if (!is_file($file)) {
            return null;
        }
        $j = json_decode((string)@file_get_contents($file), true);
        if (!is_array($j) || !isset($j['ts'])) {
            return null;
        }
        if ((time() - (int)$j['ts']) > (int)($j['ttl'] ?? 1800)) {
            @unlink($file);
            return null;
        }
        return $j['data'] ?? null;
    }

    public static function remember(string $key, int $ttl, callable $producer): mixed
    {
        $file = CACHE_DIR . '/m_' . sha1($key) . '.json';
        if (is_file($file)) {
            $j = json_decode((string)@file_get_contents($file), true);
            if (is_array($j) && isset($j['ts']) && (time() - (int)$j['ts']) < $ttl) {
                return $j['data'];
            }
        }
        $data = $producer();
        @file_put_contents($file, json_encode(['ts' => time(), 'data' => $data]), LOCK_EX);
        return $data;
    }

    public static function forget(string $key): void
    {
        @unlink(CACHE_DIR . '/m_' . sha1($key) . '.json');
    }

    public static function sweep(int $maxAge = 7200): int
    {
        $n = 0;
        foreach (glob(CACHE_DIR . '/*.json') ?: [] as $file) {
            if (time() - (int)@filemtime($file) > $maxAge) {
                @unlink($file);
                $n++;
            }
        }
        return $n;
    }
}