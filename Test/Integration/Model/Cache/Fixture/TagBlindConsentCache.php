<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Cache\Fixture;

use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\Frontend\Decorator\TagScope;

/**
 * The module's cache type over the real frontend of the type, behind a frontend whose cleans find nothing: the type's
 * own behaviour runs, while the backend never removes an entry by tag
 */
class TagBlindConsentCache extends ConsentCache
{
    /**
     * @param FrontendPool $cacheFrontendPool
     */
    public function __construct(FrontendPool $cacheFrontendPool)
    {
        TagScope::__construct(
            new TagBlindFrontend($cacheFrontendPool->get(self::TYPE_IDENTIFIER)),
            self::CACHE_TAG
        );
    }
}
