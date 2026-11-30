<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * What the list of pages where nothing is held back may hold: one page path per line
 *
 * Lines are split on any line break and trimmed; a blank line is no path. A path starts with `/`, holds no `?`, no
 * `#`, no whitespace and no control character, and is at most 255 characters long. The list holds at most 50
 * distinct paths. The settings form refuses what this refuses, and the settings reader drops it, so a list that
 * reaches the configuration another way never holds anything else either.
 */
class SkipPathRules
{
    public const MAX_LENGTH = 255;
    public const MAX_PATHS = 50;

    /** A query or fragment mark, any whitespace, any control character */
    private const FORBIDDEN = '/[?#\s\p{Cc}]/u';

    /**
     * The trimmed, non-blank lines of a stored or submitted list, in their order, duplicates included
     *
     * Each line is keyed by its number in the value, counted from 1 with blank lines.
     *
     * @param mixed $value
     * @return array<int, string>
     */
    public function lines(mixed $value): array
    {
        if (!is_string($value)) {
            return [];
        }

        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $value) ?: [] as $index => $line) {
            $line = trim($line);
            if ($line !== '') {
                $lines[$index + 1] = $line;
            }
        }

        return $lines;
    }

    /**
     * Why a trimmed line is not a page path; null when it is one
     *
     * @param string $line
     * @return SkipPathProblem|null
     */
    public function problem(string $line): ?SkipPathProblem
    {
        if (!mb_check_encoding($line, 'UTF-8') || preg_match(self::FORBIDDEN, $line) !== 0) {
            return SkipPathProblem::Character;
        }
        if (!str_starts_with($line, '/')) {
            return SkipPathProblem::Start;
        }
        if (mb_strlen($line, 'UTF-8') > self::MAX_LENGTH) {
            return SkipPathProblem::Length;
        }

        return null;
    }
}
