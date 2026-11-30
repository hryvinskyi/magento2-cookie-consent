<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Syntax;

use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;

/**
 * Patterns of a script or an embed address: `host` or `host/path-prefix`
 *
 * The pattern splits at its first `/`. The host is lower-cased, then must be labels of `[a-z0-9-]` joined by dots,
 * optionally led by `*.`, at most 253 characters with that lead; `*.` stands for one or more labels. The path, when
 * present, is a `/` followed by printable ASCII without `?`, `#` and `*`, at most 200 characters, kept as written
 * and matched as a case-sensitive prefix. Refused, in this order: an empty value, the host, the path.
 *
 * A subject is read in seven steps, the same in the storefront script, because an address the browser loads and
 * the rule does not recognise is a script that is not held back:
 * 1. every tab, line feed and carriage return is removed wherever it stands, then every leading and trailing
 *    character from U+0000 to U+0020 (the C0 controls and the space), as the URL standard does; one in the middle
 *    stays and is judged with the host or the path it lands in;
 * 2. what is left is longer than 2048 bytes: no match;
 * 3. each backslash becomes a slash;
 * 4. it starts with `http://`, `https://` (any letter case) or `//`, or matches nothing. The forms the URL
 *    standard resolves against the page (`https:host/x`, `https:/host/x`) are, on a page of the same scheme, a path
 *    on the store's own host, so reading them as a host would be wrong;
 * 5. the authority runs to the first `/`, `?` or `#`; everything up to its last `@` is dropped, then a trailing
 *    `:` with only digits after it, then one trailing dot;
 * 6. the host is lower-cased; an empty host, or one holding a character outside `[a-z0-9.-]`, matches nothing;
 * 7. the path runs from the end of the authority to the first `?` or `#`, and is `/` when empty.
 *
 * Of two patterns that both match, an exact host wins over a `*.` host; of two `*.` hosts the longer host pattern
 * wins; then the longer path prefix; the order the rules were given in settles what is left.
 */
class AddressRuleSyntax implements RuleSyntaxInterface
{
    private const WILDCARD_LEAD = '*.';
    private const MAX_HOST = 253;
    private const MAX_PATH = 200;
    private const MAX_SUBJECT = 2048;

    /** What is stripped from both ends of a subject: U+0000 to U+0020, in the range syntax of `trim()` */
    private const EDGE_CHARACTERS = "\x00..\x20";

    /** Labels of lower-case letters, digits and hyphens joined by dots, optionally led by `*.` */
    private const HOST = '/\A(?:\*\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)*\z/';

    /** A slash, then printable ASCII without `#` (0x23), `*` (0x2A) and `?` (0x3F) */
    private const PATH = '/\A\/[\x21\x22\x24-\x29\x2B-\x3E\x40-\x7E]*\z/';

    /** The address prefixes a subject may start with, compared without regard to letter case */
    private const SCHEMES = ['https://', 'http://', '//'];

    private const HOST_CHARACTERS = 'abcdefghijklmnopqrstuvwxyz0123456789.-';
    private const DIGITS = '0123456789';
    private const UPPER = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    private const LOWER = 'abcdefghijklmnopqrstuvwxyz';

    /**
     * @inheritDoc
     */
    public function normalize(string $value): string
    {
        if ($value === '') {
            throw new InvalidPatternException(InvalidPatternReason::Empty);
        }

        [$host, $path] = $this->split($value);
        $host = $this->lower($host);
        if (strlen($host) > self::MAX_HOST || preg_match(self::HOST, $host) !== 1) {
            throw new InvalidPatternException(InvalidPatternReason::Host);
        }
        if ($path !== '' && (strlen($path) > self::MAX_PATH || preg_match(self::PATH, $path) !== 1)) {
            throw new InvalidPatternException(InvalidPatternReason::Path);
        }

        return $host . $path;
    }

    /**
     * @inheritDoc
     */
    public function matches(string $pattern, string $subject): bool
    {
        $address = $this->read($subject);
        if ($address === null) {
            return false;
        }

        [$host, $path] = $address;
        [$patternHost, $patternPath] = $this->split($pattern);

        return $this->hostMatches($patternHost, $host) && str_starts_with($path, $patternPath);
    }

    /**
     * An exact host before a `*.` host, of two `*.` hosts the longer, then the longer path prefix
     *
     * Two exact hosts that both match a subject are the same host, so comparing host lengths only ever separates
     * two `*.` hosts where it matters.
     *
     * @param string $first
     * @param string $second
     * @return int negative when the first pattern takes precedence, zero when neither does
     */
    public function compare(string $first, string $second): int
    {
        [$firstHost, $firstPath] = $this->split($first);
        [$secondHost, $secondPath] = $this->split($second);

        return str_starts_with($firstHost, self::WILDCARD_LEAD) <=> str_starts_with($secondHost, self::WILDCARD_LEAD)
            ?: strlen($secondHost) <=> strlen($firstHost)
            ?: strlen($secondPath) <=> strlen($firstPath);
    }

    /**
     * The host and the path of an address subject, or null when the subject is not one a rule can recognise
     *
     * @param string $subject
     * @return array{string, string}|null
     */
    private function read(string $subject): ?array
    {
        $address = trim(str_replace(["\t", "\n", "\r"], '', $subject), self::EDGE_CHARACTERS);
        if (strlen($address) > self::MAX_SUBJECT) {
            return null;
        }

        $rest = $this->afterScheme(str_replace('\\', '/', $address));
        if ($rest === null) {
            return null;
        }

        $end = strcspn($rest, '/?#');
        $authority = substr($rest, 0, $end);
        $after = substr($rest, $end);

        $at = strrpos($authority, '@');
        if ($at !== false) {
            $authority = substr($authority, $at + 1);
        }
        $authority = $this->withoutPort($authority);
        if (str_ends_with($authority, '.')) {
            $authority = substr($authority, 0, -1);
        }

        $host = $this->lower($authority);
        if ($host === '' || strspn($host, self::HOST_CHARACTERS) !== strlen($host)) {
            return null;
        }

        $path = substr($after, 0, strcspn($after, '?#'));

        return [$host, $path === '' ? '/' : $path];
    }

    /**
     * What follows an accepted scheme prefix, or null when the address starts with none
     *
     * @param string $address
     * @return string|null
     */
    private function afterScheme(string $address): ?string
    {
        $start = $this->lower(substr($address, 0, 8));
        foreach (self::SCHEMES as $scheme) {
            if (str_starts_with($start, $scheme)) {
                return substr($address, strlen($scheme));
            }
        }

        return null;
    }

    /**
     * The authority without a trailing `:` that only digits follow
     *
     * @param string $authority
     * @return string
     */
    private function withoutPort(string $authority): string
    {
        $colon = strrpos($authority, ':');
        if ($colon === false) {
            return $authority;
        }

        $port = substr($authority, $colon + 1);

        return strspn($port, self::DIGITS) === strlen($port) ? substr($authority, 0, $colon) : $authority;
    }

    /**
     * Whether a subject's host is the pattern's host, or for a `*.` host one or more labels in front of its rest
     *
     * @param string $patternHost
     * @param string $host
     * @return bool
     */
    private function hostMatches(string $patternHost, string $host): bool
    {
        if (!str_starts_with($patternHost, self::WILDCARD_LEAD)) {
            return $host === $patternHost;
        }

        $suffix = substr($patternHost, strlen(self::WILDCARD_LEAD) - 1);

        return strlen($host) > strlen($suffix) && str_ends_with($host, $suffix);
    }

    /**
     * The host and the path of a pattern: what precedes its first `/`, and the rest
     *
     * @param string $value
     * @return array{string, string}
     */
    private function split(string $value): array
    {
        $slash = strpos($value, '/');

        return $slash === false ? [$value, ''] : [substr($value, 0, $slash), substr($value, $slash)];
    }

    /**
     * ASCII letters lower-cased, every other byte kept, whatever the locale
     *
     * @param string $value
     * @return string
     */
    private function lower(string $value): string
    {
        return strtr($value, self::UPPER, self::LOWER);
    }
}
