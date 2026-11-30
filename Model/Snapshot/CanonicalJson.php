<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

/**
 * Writes data as canonical JSON: the same data always gives the same bytes
 *
 * The rules:
 * - only integers, strings, booleans, lists and maps; a float (it has no single spelling), a null and an object
 *   are refused;
 * - every string, and every map key, is UTF-8, or it is refused;
 * - a PHP array whose keys are 0, 1, 2… in order is a list and keeps its order (an empty array is an empty list);
 *   any other array is a map, every key of which must be a string, and its keys are sorted by byte order, at
 *   every depth;
 * - no whitespace between tokens;
 * - `/`, every non-ASCII character and the line and paragraph separators are written as they are; a string escapes
 *   only `"`, `\` and the control characters below U+0020 — `\b`, `\t`, `\n`, `\f`, `\r` in their short form, the
 *   others as `\u00xx` with lower-case hexadecimal digits.
 *
 * This class is the only place that decides the bytes of a snapshot; the hash is always taken of its output.
 */
class CanonicalJson
{
    private const FLAGS = JSON_THROW_ON_ERROR
        | JSON_UNESCAPED_SLASHES
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_LINE_TERMINATORS;

    /**
     * The canonical bytes of the data
     *
     * @param array<mixed> $data
     * @return string
     * @throws NonCanonicalValueException
     */
    public function encode(array $data): string
    {
        $canonical = $this->canonical($data, '$');
        try {
            return json_encode($canonical, self::FLAGS);
        } catch (\JsonException $e) {
            throw new NonCanonicalValueException('The data cannot be written as JSON: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * The value with every map sorted, or a refusal
     *
     * @param mixed $value
     * @param string $path where the value sits, for the message
     * @return int|string|bool|array<mixed>
     * @throws NonCanonicalValueException
     */
    private function canonical(mixed $value, string $path): int|string|bool|array
    {
        if (is_array($value)) {
            return array_is_list($value) ? $this->list($value, $path) : $this->map($value, $path);
        }
        if (is_int($value) || is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return $this->text($value, $path);
        }

        throw new NonCanonicalValueException(
            'The value at ' . $path . ' is a ' . get_debug_type($value) . ', which canonical JSON does not hold.'
        );
    }

    /**
     * A list in its own order
     *
     * @param list<mixed> $values
     * @param string $path
     * @return list<mixed>
     * @throws NonCanonicalValueException
     */
    private function list(array $values, string $path): array
    {
        $canonical = [];
        foreach ($values as $index => $value) {
            $canonical[] = $this->canonical($value, $path . '[' . $index . ']');
        }

        return $canonical;
    }

    /**
     * A map with string keys, sorted by byte order
     *
     * @param array<mixed> $values
     * @param string $path
     * @return array<string, mixed>
     * @throws NonCanonicalValueException
     */
    private function map(array $values, string $path): array
    {
        $canonical = [];
        foreach ($values as $key => $value) {
            if (!is_string($key)) {
                throw new NonCanonicalValueException('A key at ' . $path . ' is not a string.');
            }
            $this->text($key, $path);
            $canonical[$key] = $this->canonical($value, $path . '.' . $key);
        }
        ksort($canonical, SORT_STRING);

        return $canonical;
    }

    /**
     * A string that is UTF-8, or a refusal
     *
     * @param string $value
     * @param string $path
     * @return string
     * @throws NonCanonicalValueException
     */
    private function text(string $value, string $path): string
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new NonCanonicalValueException('A string at ' . $path . ' is not UTF-8.');
        }

        return $value;
    }
}
