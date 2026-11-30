<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Model\Export\RecordBatchesInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;

/**
 * Records under the record ids the test gives, one per id, each with its id in its consent id and user agent
 *
 * Every call is kept with its cursor and size; a failure can be set for the call that should throw.
 */
class RecordBatchesFake implements RecordBatchesInterface
{
    /**
     * @var list<array{before: int|null, size: int, test: bool}>
     */
    public array $calls = [];

    /**
     * @param list<int> $ids
     * @param int|null $failOnCall the call, from 1, that throws
     */
    public function __construct(public array $ids, public ?int $failOnCall = null)
    {
    }

    public function batch(RecordQueryInterface $query, int $size): array
    {
        $before = $query->getBefore();
        $this->calls[] = ['before' => $before, 'size' => $size, 'test' => $query->includesTest()];
        if ($this->failOnCall === count($this->calls)) {
            throw new \UnexpectedValueException('A stored consent record names an unknown decision method.');
        }
        $ids = array_values(array_filter($this->ids, static fn (int $id): bool => $before === null || $id < $before));
        rsort($ids);
        $ids = array_slice($ids, 0, $size);
        $factory = new ConsentRecordFactoryFake();
        $records = [];
        foreach ($ids as $id) {
            $records[] = $factory->create(
                Ids::of($id),
                1,
                str_repeat('a', 64),
                1,
                DecisionMethod::AcceptAll,
                ['necessary'],
                1794528000,
                1794528000 + $id,
                'agent ' . $id
            );
        }

        return ['records' => $records, 'last' => $ids === [] ? null : $ids[array_key_last($ids)]];
    }
}
