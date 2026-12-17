<?php

namespace App\Services\Blockchain;

/**
 * Canonical JSON encoder.
 *
 * WHY THIS EXISTS (defense note):
 * A hash is only useful if the same data always produces the same bytes.
 * PHP's json_encode keeps keys in insertion order, and MySQL's JSON column
 * type re-orders keys when it saves them. Either could turn identical data
 * into a different string and therefore a different SHA-256 hash, making an
 * honest chain look tampered.
 *
 * Canonical form used everywhere in ChainVote:
 *   - object keys sorted alphabetically (recursively)
 *   - lists keep their order
 *   - no extra whitespace
 *   - slashes and unicode not escaped
 */
final class CanonicalJson
{
    public const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    public static function encode(mixed $value): string
    {
        return json_encode(self::normalize($value), self::FLAGS);
    }

    /**
     * Decode a canonical string back into PHP arrays.
     */
    public static function decode(string $json): mixed
    {
        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    private static function normalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(self::normalize(...), $value);
        }

        ksort($value, SORT_STRING);

        foreach ($value as $key => $item) {
            $value[$key] = self::normalize($item);
        }

        return $value;
    }
}
