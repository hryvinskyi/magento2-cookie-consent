<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture;

use Magento\Framework\App\Cache\StateInterface;
use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\CacheConstants;
use Magento\PageCache\Model\Cache\Type as PageCacheType;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Switches the built-in full-page cache on for one test, empty, and puts it back as it was found, emptied again
 *
 * The page cache is emptied through its storage, not by its tag: in this installation a clean by the cache type's
 * tag leaves pages stored by earlier runs in place, and a page served from the cache does not reach the response
 * a controller test reads, so a stale page would hide the one the test renders.
 */
class PageCacheSwitch
{
    /**
     * @var bool
     */
    private bool $wasEnabled;

    public function __construct()
    {
        $this->wasEnabled = self::state()->isEnabled(PageCacheType::TYPE_IDENTIFIER);
        self::state()->setEnabled(PageCacheType::TYPE_IDENTIFIER, true);
        self::empty();
    }

    /**
     * Switch the page cache off for the rest of the test; restore() still puts back the state it was found in
     *
     * @return void
     */
    public function off(): void
    {
        self::state()->setEnabled(PageCacheType::TYPE_IDENTIFIER, false);
    }

    /**
     * Empty the page cache and put its state back
     *
     * @return void
     */
    public function restore(): void
    {
        self::empty();
        self::state()->setEnabled(PageCacheType::TYPE_IDENTIFIER, $this->wasEnabled);
    }

    /**
     * Remove every stored page
     *
     * @return void
     */
    private static function empty(): void
    {
        $pool = Bootstrap::getObjectManager()->get(FrontendPool::class);
        if (!$pool instanceof FrontendPool) {
            throw new \LogicException('The container does not resolve the cache frontend pool.');
        }
        $pool->get(PageCacheType::TYPE_IDENTIFIER)->clean(CacheConstants::CLEANING_MODE_ALL);
    }

    /**
     * The cache state
     *
     * @return StateInterface
     */
    private static function state(): StateInterface
    {
        $state = Bootstrap::getObjectManager()->get(StateInterface::class);
        if (!$state instanceof StateInterface) {
            throw new \LogicException('The container does not resolve the cache state.');
        }

        return $state;
    }
}
