<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * The platform collaborators every configuration backend model is built with, as stand-ins that do nothing
 *
 * A backend model's checks run in its save hook, which only dispatches events through the context; nothing here
 * touches the database.
 */
trait BackendModelCollaborators
{
    /**
     * @return Context&MockObject
     */
    private function context(): Context
    {
        $context = $this->createMock(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createMock(ManagerInterface::class));

        return $context;
    }

    /**
     * @return Registry&MockObject
     */
    private function registry(): Registry
    {
        return $this->createMock(Registry::class);
    }

    /**
     * @return TypeListInterface&MockObject
     */
    private function cacheTypes(): TypeListInterface
    {
        return $this->createMock(TypeListInterface::class);
    }
}
