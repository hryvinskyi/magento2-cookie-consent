<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentRecordSearchInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordPage;

/**
 * A record search that answers an empty page with the count the test gives, and keeps every query it was asked
 */
class RecordCountFake implements ConsentRecordSearchInterface
{
    /**
     * @var list<RecordQueryInterface>
     */
    public array $queries = [];

    public function __construct(public int $total = 0, public bool $capped = false)
    {
    }

    public function search(RecordQueryInterface $query): RecordPageInterface
    {
        $this->queries[] = $query;

        return new RecordPage([], $this->total, $this->capped);
    }
}
