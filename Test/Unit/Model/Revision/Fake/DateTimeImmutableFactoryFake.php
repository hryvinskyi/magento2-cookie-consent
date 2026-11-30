<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Revision\Fake;

/**
 * Stands in for the generated factory of PHP's DateTimeImmutable: builds the date from the arguments it is given, as
 * the container would, and keeps every array it was handed
 *
 * Load it only after GeneratedDateFactoryStandIn::standInForDateFactory() ran.
 */
class DateTimeImmutableFactoryFake extends \DateTimeImmutableFactory
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $created = [];

    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data = []): \DateTimeImmutable
    {
        $this->created[] = $data;
        $datetime = $data['datetime'] ?? 'now';

        return new \DateTimeImmutable(is_string($datetime) ? $datetime : 'now');
    }
}
