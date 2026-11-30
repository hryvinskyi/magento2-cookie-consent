<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Magento\Framework\Event\ManagerInterface;

/**
 * Records every event dispatched, with its data
 */
class EventManagerFake implements ManagerInterface
{
    /**
     * @var list<array{name: string, data: array<mixed>}>
     */
    public array $dispatched = [];

    /**
     * @param string $eventName
     * @param array<mixed> $data
     * @return void
     */
    public function dispatch($eventName, array $data = [])
    {
        $this->dispatched[] = ['name' => (string) $eventName, 'data' => $data];
    }
}
