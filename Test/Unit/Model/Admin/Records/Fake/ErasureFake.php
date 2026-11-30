<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentHistoryErasureInterface;
use Hryvinskyi\CookieConsent\Api\Exception\HistoryTooLongException;

/**
 * The erasure of a consent id's history over a fixed length: counted and erased as given, or refused as too long
 */
class ErasureFake implements ConsentHistoryErasureInterface
{
    /**
     * @var list<string>
     */
    public array $counted = [];

    /**
     * @var list<string>
     */
    public array $erased = [];

    public function __construct(public int $length = 3, public bool $tooLong = false)
    {
    }

    public function count(string $consentId): int
    {
        $this->counted[] = $consentId;
        if ($this->tooLong) {
            throw new HistoryTooLongException(self::BOUND);
        }

        return $this->length;
    }

    public function erase(string $consentId): int
    {
        $this->erased[] = $consentId;
        if ($this->tooLong) {
            throw new HistoryTooLongException(self::BOUND);
        }

        return $this->length;
    }
}
