<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Cache\Fixture;

use Magento\Framework\Cache\CacheConstants;
use Magento\Framework\Cache\Frontend\Decorator\Bare;

/**
 * The real cache frontend, except that a clean finds nothing to remove: what a backend answers once its tag index has
 * lost every entry, while reads, writes and removals by id work as they do
 */
class TagBlindFrontend extends Bare
{
    /**
     * @param string $mode
     * @param array<array-key, string> $tags
     * @return bool
     */
    public function clean($mode = CacheConstants::CLEANING_MODE_ALL, array $tags = [])
    {
        return true;
    }
}
