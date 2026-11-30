<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Setup;

use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Setup\Patch\Data\EnableCacheType;
use Magento\Framework\App\Cache\StateInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The data patch switches the module's cache type on, as an upgrade that adds the type needs
 *
 * The type is switched off first and its state is put back afterwards, in memory and in the deployment
 * configuration the patch writes.
 */
class EnableCacheTypeTest extends TestCase
{
    public function testThePatchTurnsTheTypeOn(): void
    {
        $state = Bootstrap::getObjectManager()->get(StateInterface::class);
        self::assertInstanceOf(StateInterface::class, $state);
        $wasEnabled = $state->isEnabled(ConsentCache::TYPE_IDENTIFIER);
        $state->setEnabled(ConsentCache::TYPE_IDENTIFIER, false);

        try {
            $patch = Bootstrap::getObjectManager()->create(EnableCacheType::class);
            self::assertInstanceOf(EnableCacheType::class, $patch);
            $patch->apply();

            self::assertTrue($state->isEnabled(ConsentCache::TYPE_IDENTIFIER));
        } finally {
            $state->setEnabled(ConsentCache::TYPE_IDENTIFIER, $wasEnabled);
            $state->persist();
        }
    }
}
