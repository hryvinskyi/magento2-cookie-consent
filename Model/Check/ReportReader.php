<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Reads a check report, as the agent sent it or as it was stored, into the one shape a run keeps
 *
 * Only the fields the report's stage takes are read; every other field, and every field the shape does not know, is
 * dropped. Each list is capped: 200 names of at most 255 bytes, 100 script or frame addresses, kept as scheme, host
 * and path with no query, fragment or credentials, 50 categories in a count. A name holding `=`, `;`, `,`, a space
 * or a control character is dropped, so a value cannot ride in under a name; nothing else of a cookie or a storage
 * entry has a field. A page is a path starting with `/`, cut at its query.
 *
 * @phpstan-import-type CheckObservation from CheckRun
 * @phpstan-import-type CheckCounts from CheckRun
 */
class ReportReader
{
    public const NAME_LIMIT = 200;
    public const NAME_BYTES = 255;
    public const ADDRESS_LIMIT = 100;
    public const CATEGORY_LIMIT = 50;
    public const PATH_BYTES = 255;

    /** The fields every stage reads */
    private const ALWAYS = ['stage', 'page', 'error'];

    private const NAME = '/^[^\x00-\x20\x7F=;,]{1,255}$/u';
    private const CODE = '/^[a-z][a-z0-9_]{0,63}$/';
    private const ERROR = '/^[a-z][a-z0-9_]{0,31}$/';
    private const CONSENT_ID = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
    private const METHOD = '/^[a-z][a-z_]{0,15}$/';
    private const HOST = '/^[a-z0-9-]+(?:\.[a-z0-9-]+)*$/';

    /**
     * @param AddressParts $addresses
     */
    public function __construct(private readonly AddressParts $addresses)
    {
    }

    /**
     * The report in the shape a run keeps
     *
     * @param array<mixed> $body
     * @param list<string> $fields the fields the stage takes besides the stage, the page and an error
     * @return CheckObservation
     */
    public function read(array $body, array $fields): array
    {
        $take = array_flip([...self::ALWAYS, ...$fields]);
        $value = static fn (string $field): mixed => isset($take[$field]) ? ($body[$field] ?? null) : null;
        $gated = $this->record($value('gated'));
        $consent = $this->record($value('consent'));

        return [
            'stage' => is_string($body['stage'] ?? null) ? $body['stage'] : '',
            'page' => $this->path($value('page')),
            'cookies' => $this->names($value('cookies')),
            'local' => $this->names($value('local')),
            'session' => $this->names($value('session')),
            'scripts' => $this->addresses($value('scripts')),
            'frames' => $this->addresses($value('frames')),
            'banner' => $value('banner') === true,
            'notice' => $value('notice') === true,
            'nav' => $this->path($value('nav')),
            'survivors' => $this->names($value('survivors')),
            'gated' => [
                'before' => $this->counts($gated['before'] ?? null),
                'after' => $this->counts($gated['after'] ?? null),
            ],
            'consent' => [
                'id' => $this->matching($consent['id'] ?? null, self::CONSENT_ID),
                'method' => $this->matching($consent['method'] ?? null, self::METHOD),
                'revision' => $this->count($consent['revision'] ?? null),
            ],
            'receipt' => $value('receipt') === true,
            'error' => $this->matching($value('error'), self::ERROR),
        ];
    }

    /**
     * An address as scheme, host and path; empty when it is not an `http` or `https` address
     *
     * @param string $address
     * @return string
     */
    public function address(string $address): string
    {
        $parts = $this->addresses->split($address);
        if ($parts === null) {
            return '';
        }
        $scheme = $parts['scheme'];
        if (($scheme !== 'http' && $scheme !== 'https') || preg_match(self::HOST, $parts['host']) !== 1) {
            return '';
        }
        $port = $parts['port'] !== '' ? ':' . $parts['port'] : '';
        $path = $parts['path'] === '' ? '/' : $parts['path'];

        return substr($scheme . '://' . $parts['host'] . $port . $path, 0, 2048);
    }

    /**
     * A page path: starting with `/` and not with `//`, cut at its query or fragment; empty otherwise
     *
     * @param mixed $value
     * @return string
     */
    public function path(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $path = (string) preg_replace('/[?#].*$/s', '', $value);
        if (!str_starts_with($path, '/') || str_starts_with($path, '//') || strlen($path) > self::PATH_BYTES
            || preg_match('/[\x00-\x20\x7F]/', $path) === 1
        ) {
            return '';
        }

        return $path;
    }

    /**
     * Distinct names, capped
     *
     * @param mixed $value
     * @return list<string>
     */
    private function names(mixed $value): array
    {
        $names = [];
        foreach ($this->strings($value) as $name) {
            if (count($names) >= self::NAME_LIMIT) {
                break;
            }
            if (preg_match(self::NAME, $name) === 1 && strlen($name) <= self::NAME_BYTES) {
                $names[$name] = $name;
            }
        }

        return array_values($names);
    }

    /**
     * Distinct addresses as scheme, host and path, capped
     *
     * @param mixed $value
     * @return list<string>
     */
    private function addresses(mixed $value): array
    {
        $addresses = [];
        foreach ($this->strings($value) as $raw) {
            if (count($addresses) >= self::ADDRESS_LIMIT) {
                break;
            }
            $address = $this->address($raw);
            if ($address !== '') {
                $addresses[$address] = $address;
            }
        }

        return array_values($addresses);
    }

    /**
     * Gated scripts and embeds counted by category code
     *
     * @param mixed $value
     * @return CheckCounts
     */
    private function counts(mixed $value): array
    {
        $counts = $this->record($value);

        return [
            'scripts' => $this->perCategory($counts['scripts'] ?? null),
            'embeds' => $this->perCategory($counts['embeds'] ?? null),
        ];
    }

    /**
     * A count by category code, codes that are not category codes dropped, capped
     *
     * @param mixed $value
     * @return array<string, int>
     */
    private function perCategory(mixed $value): array
    {
        $counts = [];
        foreach ($this->record($value) as $code => $count) {
            if (count($counts) >= self::CATEGORY_LIMIT) {
                break;
            }
            if (is_string($code) && preg_match(self::CODE, $code) === 1) {
                $counts[$code] = $this->count($count);
            }
        }

        return $counts;
    }

    /**
     * A non-negative count; zero for anything else
     *
     * @param mixed $value
     * @return int
     */
    private function count(mixed $value): int
    {
        return is_int($value) && $value > 0 ? min($value, 1000000) : 0;
    }

    /**
     * The value when it is text matching the pattern; empty otherwise
     *
     * @param mixed $value
     * @param string $pattern
     * @return string
     */
    private function matching(mixed $value, string $pattern): string
    {
        return is_string($value) && preg_match($pattern, $value) === 1 ? $value : '';
    }

    /**
     * The value as a map; empty when it is none
     *
     * @param mixed $value
     * @return array<mixed>
     */
    private function record(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * The text items of a list
     *
     * @param mixed $value
     * @return list<string>
     */
    private function strings(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_string'));
    }
}
