<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

/**
 * The order in which several fakes saw things happen
 */
class EventJournal
{
    /**
     * @var list<string>
     */
    public array $events = [];

    /**
     * Note that something happened
     */
    public function note(string $event): void
    {
        $this->events[] = $event;
    }
}
