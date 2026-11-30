<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentRecordHistoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;

/**
 * Answers every consent id with the history the test gives; records every id asked for
 */
class HistoryFake implements ConsentRecordHistoryInterface
{
    /**
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @param list<ConsentRecordInterface> $history
     */
    public function __construct(public array $history = [])
    {
    }

    public function chainOf(string $consentId): array
    {
        $this->asked[] = $consentId;

        return $this->history;
    }
}
