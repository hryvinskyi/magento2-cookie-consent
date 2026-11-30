<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Harness;

use Magento\Framework\Interception\PluginListInterface;

/**
 * A plugin list with no plugins, so a generated interceptor calls its own class's method directly
 *
 * It replaces the plugin list of a released session manager, whose own list belongs to the discarded application.
 */
class NoPlugins implements PluginListInterface
{
    /**
     * @inheritDoc
     *
     * @param string $type
     * @param string $method
     * @param string|null $code
     * @return array<string, mixed>
     */
    public function getNext($type, $method, $code = null)
    {
        return [];
    }

    /**
     * @inheritDoc
     *
     * @param string $type
     * @param string $code
     * @return null
     */
    public function getPlugin($type, $code)
    {
        return null;
    }
}
