<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Client;

/**
 * The user agent as a record may keep it: valid UTF-8, no control characters, at most 255 bytes
 *
 * The header is text the caller chose, the only such text a record holds, so it is made safe to store before it is
 * a value: bytes that are not UTF-8 are replaced, control characters (line breaks, tabs, escape, the C1 range)
 * removed, surrounding spaces trimmed, and the rest cut to 255 bytes without splitting a character. It stays
 * client text after that: whatever shows or exports it escapes it there.
 */
class UserAgentText
{
    public const MAX_BYTES = 255;

    private const ENCODING = 'UTF-8';
    private const CONTROL = '/\p{Cc}/u';

    /**
     * The user agent made fit to keep
     *
     * @param string $userAgent the header as the caller sent it
     * @return string
     */
    public function clean(string $userAgent): string
    {
        $text = mb_scrub($userAgent, self::ENCODING);
        $text = trim((string) preg_replace(self::CONTROL, '', $text));

        return mb_strcut($text, 0, self::MAX_BYTES, self::ENCODING);
    }

    /**
     * Whether the text is a user agent a record may keep as it is
     *
     * @param string $userAgent
     * @return bool
     */
    public function isClean(string $userAgent): bool
    {
        return strlen($userAgent) <= self::MAX_BYTES
            && mb_check_encoding($userAgent, self::ENCODING)
            && preg_match(self::CONTROL, $userAgent) === 0;
    }
}
