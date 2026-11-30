<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

/**
 * The spelling of the page a record keeps: a path, and only a path
 *
 * It starts with `/` and holds no `?`, no `#` and no control character, in at most 255 bytes of valid UTF-8. A query
 * string or a fragment can carry personal data — an e-mail address, a token, a search — so whatever a browser sends,
 * a record never keeps more than the path. The one statement of the rule: the decision parser keeps a page only when
 * it holds, and a record refuses a page that does not.
 */
class PagePath
{
    public const MAX_BYTES = 255;

    private const PATH = '/\A\/[^?#\p{Cc}]*\z/u';

    /**
     * Whether the text is a page's path as a record keeps it
     *
     * @param string $page
     * @return bool
     */
    public function isValid(string $page): bool
    {
        return strlen($page) <= self::MAX_BYTES && preg_match(self::PATH, $page) === 1;
    }
}
