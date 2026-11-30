<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Magento\Framework\App\Cache\StateInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Switches a cache type on for one test, empty, and puts it back as it was found, emptied again
 *
 * A disabled type keeps nothing, so a test that needs a cache to keep an entry switches it on. Nothing the test
 * cached outlives it.
 */
class CacheTypeSwitch
{
    /**
     * @var bool
     */
    private bool $wasEnabled;

    /**
     * @param string $type
     */
    public function __construct(private readonly string $type)
    {
        $this->wasEnabled = self::state()->isEnabled($type);
        self::state()->setEnabled($type, true);
        self::typeList()->cleanType($type);
    }

    /**
     * Empty the type and put its state back
     *
     * @return void
     */
    public function restore(): void
    {
        self::typeList()->cleanType($this->type);
        self::state()->setEnabled($this->type, $this->wasEnabled);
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

    /**
     * The cache type list
     *
     * @return TypeListInterface
     */
    private static function typeList(): TypeListInterface
    {
        $typeList = Bootstrap::getObjectManager()->get(TypeListInterface::class);
        if (!$typeList instanceof TypeListInterface) {
            throw new \LogicException('The container does not resolve the cache type list.');
        }

        return $typeList;
    }
}
