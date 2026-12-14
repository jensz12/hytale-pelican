<?php

namespace Jensz12\HytaleCurseForge\Support;

/**
 * CurseForge identifies files by a 32-bit MurmurHash2 (seed 1) of their bytes, leaving out
 * tabs, line feeds, carriage returns and spaces.
 */
final class CurseForgeFingerprint
{
    private const M = 0x5BD1E995;

    public static function of(string $data): int
    {
        $data = str_replace(["\t", "\n", "\r", ' '], '', $data);
        $length = strlen($data);

        $hash = (1 ^ $length) & 0xFFFFFFFF;

        $blocks = intdiv($length, 4);

        // unpack in slices so a large file doesn't turn into one huge array
        for ($offset = 0; $offset < $blocks; $offset += 16384) {
            $count = min(16384, $blocks - $offset);

            foreach (unpack("V$count", $data, $offset * 4) as $k) {
                $k = self::mul($k, self::M);
                $k ^= $k >> 24;
                $k = self::mul($k, self::M);

                $hash = self::mul($hash, self::M) ^ $k;
            }
        }

        $tail = $blocks * 4;

        switch ($length & 3) {
            case 3:
                $hash ^= ord($data[$tail + 2]) << 16;
                // no break
            case 2:
                $hash ^= ord($data[$tail + 1]) << 8;
                // no break
            case 1:
                $hash ^= ord($data[$tail]);
                $hash = self::mul($hash, self::M);
        }

        $hash ^= $hash >> 13;
        $hash = self::mul($hash, self::M);
        $hash ^= $hash >> 15;

        return $hash;
    }

    /**
     * 32-bit multiplication without overflowing PHP's 64-bit signed integers.
     */
    private static function mul(int $a, int $b): int
    {
        return (($a * ($b & 0xFFFF)) + ((($a * ($b >> 16)) & 0xFFFF) << 16)) & 0xFFFFFFFF;
    }
}
