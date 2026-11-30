<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cache\Type;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\Frontend\Decorator\TagScope;

/**
 * Cache type "Cookie Consent": the consent policy and cookie declaration of each store, cleaned on its own from
 * Cache Management
 *
 * Every entry the module's cache storage keeps is valid only under the generation stored at GENERATION_ID. Cleaning
 * the whole type, as Cache Management does, also removes that entry by its id, so every entry of the type is stale
 * afterwards even where the backend's tag index lost track of an entry and the tag clean leaves it in place.
 */
class ConsentCache extends TagScope
{
    /**
     * Cache type code, unique among all cache types
     */
    public const TYPE_IDENTIFIER = 'hryvinskyi_cookie_consent';

    /**
     * Tag every entry of the type carries, which scopes cleaning to the type
     */
    public const CACHE_TAG = 'HRYVINSKYI_COOKIE_CONSENT';

    /**
     * The id of the entry holding the generation every other entry of the type is valid under
     */
    public const GENERATION_ID = 'hryvinskyi_cookie_consent_generation';

    /**
     * Cleaning mode that removes every entry; the value every cache frontend of Magento 2.4 accepts, whichever class
     * of the platform names it
     */
    private const CLEANING_MODE_ALL = 'all';

    /**
     * @param FrontendPool $cacheFrontendPool
     */
    public function __construct(FrontendPool $cacheFrontendPool)
    {
        parent::__construct($cacheFrontendPool->get(self::TYPE_IDENTIFIER), self::CACHE_TAG);
    }

    /**
     * Clean as the tag scope does; cleaning the whole type also drops the generation, which outdates every entry
     *
     * @param string $mode
     * @param string[] $tags
     * @return bool
     */
    public function clean($mode = self::CLEANING_MODE_ALL, array $tags = [])
    {
        $cleaned = parent::clean($mode, $tags);
        if ($mode === self::CLEANING_MODE_ALL) {
            $this->remove(self::GENERATION_ID);
        }

        return $cleaned;
    }
}
