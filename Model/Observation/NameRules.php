<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;

/**
 * What of a report may be stored: the name, the page path and the script host
 *
 * Everything a report carries is attacker-chosen text, so each part is judged here before anything is stored, and
 * what fails is never echoed back. The grammars are the ones the module already owns: a name is a tracker pattern
 * without a wildcard, so every stored name can be declared exactly as it was seen; an initiator is a host of the
 * address rule grammar, so a rule can name it.
 */
class NameRules
{
    private const WILDCARD = '*';
    private const MAX_PATH = 255;
    private const HOST_WILDCARD_LEAD = '*.';
    private const PATH_SEPARATOR = '/';

    /** A slash, then printable ASCII without the space, `#` (0x23) and `?` (0x3F) */
    private const PATHNAME = '/\A\/[\x21\x22\x24-\x3E\x40-\x7E]*\z/';

    /**
     * @param TrackerPatternFactoryInterface $patterns
     * @param RulePatternFactoryInterface $rulePatterns
     */
    public function __construct(
        private readonly TrackerPatternFactoryInterface $patterns,
        private readonly RulePatternFactoryInterface $rulePatterns
    ) {
    }

    /**
     * Whether the name could be declared exactly as it is
     *
     * That is 1 to 128 characters of the tracker-pattern alphabet, and no `*`, which could only ever be declared as a
     * wildcard.
     *
     * @param string $name
     * @return bool
     */
    public function isDeclarable(string $name): bool
    {
        if (str_contains($name, self::WILDCARD)) {
            return false;
        }

        try {
            return $this->patterns->create($name)->isExact();
        } catch (InvalidPatternException) {
            return false;
        }
    }

    /**
     * The path as it may be kept, or empty
     *
     * Only a pathname is kept: a `/` first, no query, no fragment, printable ASCII, at most 255 characters. Anything
     * else is kept as empty, since a query string can carry an e-mail address or a token.
     *
     * @param string $path
     * @return string
     */
    public function path(string $path): string
    {
        return strlen($path) <= self::MAX_PATH && preg_match(self::PATHNAME, $path) === 1 ? $path : '';
    }

    /**
     * The initiator as it may be kept, or empty
     *
     * Only one host of the address rule grammar is kept, lower-cased, without a wildcard and without a path.
     *
     * @param string $initiator
     * @return string
     */
    public function initiator(string $initiator): string
    {
        if ($initiator === '') {
            return '';
        }

        try {
            $host = $this->rulePatterns->create(RuleTarget::ScriptSrc, $initiator)->getValue();
        } catch (InvalidPatternException) {
            return '';
        }

        return str_starts_with($host, self::HOST_WILDCARD_LEAD) || str_contains($host, self::PATH_SEPARATOR)
            ? ''
            : $host;
    }
}
