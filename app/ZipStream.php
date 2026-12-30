<?php
declare(strict_types=1);

/**
 * Streaming ZIP writer (STORE entries, data descriptors, UTF-8 names).
 *
 * Videos are already compressed and can be gigabytes, so nothing is buffered:
 * bytes go from the source straight to the response while CRC32 and sizes are
 * tallied. ZIP64 structures are emitted when an entry or the archive crosses
 * the 4 GiB / 65535-entry limits.
 */
final class ZipStream
{
    private int $offset = 0;
    /** @var array<int,array<string,mixed>> */
    private array $central = [];
    private int $entries = 0;
    private int $dosTime;
    private int $dosDate;

    /** @param callable(string):void $write */
    public function __construct(private $write)
    {
        $now = getdate();
        $this->dosTime = (($now['hours'] & 0x1f) << 11) | (($now['minutes'] & 0x3f) << 5) | ((int)($now['seconds'] / 2) & 0x1f);
        $this->dosDate = ((max(1980, $now['year']) - 1980) << 9) | (($now['mon'] & 0x0f) << 5) | ($now['mday'] & 0x1f);
    }

    /**
     * Adds one file. $read returns the next chunk, or '' at EOF. $knownLength
     * is the source size when known (Content-Length); it only decides whether
     * the local header uses ZIP64. $close runs even when reading throws.
     *
     * @param callable():string $read
     */
    public function addReader(string $name, callable $read, ?callable $close = null, ?int $knownLength = null): void
    {
        $name = self::cleanName($name);
        $zip64 = $knownLength !== null && $knownLength >= 0xFFFFFFFF;
        $version = $zip64 ? 45 : 20;
        $flags = 0x0808; // bit 3: data descriptor follows, bit 11: UTF-8 name
        $localOffset = $this->offset;

        $extra = $zip64 ? pack('vv', 0x0001, 16) . pack('PP', 0, 0) : '';
        $sizeField = $zip64 ? 0xFFFFFFFF : 0;
        $this->emit(pack('VvvvvvVVVvv', 0x04034b50, $version, $flags, 0, $this->dosTime, $this->dosDate, 0, $sizeField, $sizeField, strlen($name), strlen($extra)) . $name . $extra);

        $ctx = hash_init('crc32b');
        $size = 0;
        try {
            while (true) {
                $chunk = $read();
                if ($chunk === '') {
                    break;
                }
                $size += strlen($chunk);
                if ($size > 0xFFFFFFFF && !$zip64) {
                    throw new RuntimeException('file 4GB se bara ho gaya');
                }
                hash_update($ctx, $chunk);
                $this->emit($chunk);
            }
        } finally {
            if ($close !== null) {
                $close();
            }
        }

        $crc = unpack('N', hash_final($ctx, true))[1];
        if ($zip64) {
            $this->emit(pack('VVPP', 0x08074b50, $crc, $size, $size));
        } else {
            $this->emit(pack('VVVV', 0x08074b50, $crc, $size, $size));
        }

        $this->central[] = [
            'name'   => $name,
            'flags'  => $flags,
            'crc'    => $crc,
            'size'   => $size,
            'offset' => $localOffset,
            'zip64'  => $zip64,
        ];
        $this->entries++;
    }

    public function addText(string $name, string $text): void
    {
        $len = strlen($text);
        $pos = 0;
        $this->addReader(
            $name,
            static function () use ($text, $len, &$pos): string {
                if ($pos >= $len) {
                    return '';
                }
                $chunk = substr($text, $pos, 65536);
                $pos += strlen($chunk);
                return $chunk;
            },
            null,
            $len
        );
    }

    public function finish(): void
    {
        $cdOffset = $this->offset;
        foreach ($this->central as $e) {
            $name = $e['name'];
            $size = $e['size'];
            $offset = $e['offset'];
            $extraData = '';
            $needZip64 = false;
            if ($size >= 0xFFFFFFFF) {
                $extraData .= pack('PP', $size, $size);
                $needZip64 = true;
                $sizeField = 0xFFFFFFFF;
            } else {
                $sizeField = $size;
            }
            if ($offset >= 0xFFFFFFFF) {
                $extraData .= pack('P', $offset);
                $needZip64 = true;
                $offsetField = 0xFFFFFFFF;
            } else {
                $offsetField = $offset;
            }
            $extra = $needZip64 ? pack('vv', 0x0001, strlen($extraData)) . $extraData : '';
            $version = ($e['zip64'] || $needZip64) ? 45 : 20;

            $this->emit(
                pack(
                    'VvvvvvvVVVvvvvvVV',
                    0x02014b50,
                    $version,
                    $version,
                    $e['flags'],
                    0,
                    $this->dosTime,
                    $this->dosDate,
                    $e['crc'],
                    $sizeField,
                    $sizeField,
                    strlen($name),
                    strlen($extra),
                    0,
                    0,
                    0,
                    0x81A40000,
                    $offsetField
                ) . $name . $extra
            );
        }
        $cdSize = $this->offset - $cdOffset;
        $entries = $this->entries;

        if ($entries <= 0xFFFF && $cdSize < 0xFFFFFFFF && $cdOffset < 0xFFFFFFFF) {
            $this->emit(pack('VvvvvVVv', 0x06054b50, 0, 0, $entries, $entries, $cdSize, $cdOffset, 0));
            return;
        }

        $zip64Offset = $this->offset;
        $this->emit(pack('VPvvVVPPPP', 0x06064b50, 44, 45, 45, 0, 0, $entries, $entries, $cdSize, $cdOffset));
        $this->emit(pack('VVPV', 0x07064b50, 0, $zip64Offset, 1));
        $this->emit(pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            min($entries, 0xFFFF),
            min($entries, 0xFFFF),
            min($cdSize, 0xFFFFFFFF),
            min($cdOffset, 0xFFFFFFFF),
            0
        ));
    }

    private function emit(string $bytes): void
    {
        if ($bytes === '') {
            return;
        }
        $this->offset += strlen($bytes);
        ($this->write)($bytes);
    }

    public static function cleanName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = preg_replace('~[\x00-\x1f<>:"|?*]+~', '', $name) ?? '';
        $parts = [];
        foreach (explode('/', $name) as $part) {
            $part = trim($part);
            if ($part === '' || $part === '.' || $part === '..') {
                continue;
            }
            $parts[] = $part;
        }
        return implode('/', $parts) ?: 'file.bin';
    }
}
