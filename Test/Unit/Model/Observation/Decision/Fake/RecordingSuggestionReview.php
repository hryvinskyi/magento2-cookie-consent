<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionReviewInterface;

/**
 * The suggestion review, keeping every tracker it was asked to undo
 */
class RecordingSuggestionReview implements SuggestionReviewInterface
{
    /**
     * @var list<int>
     */
    public array $undone = [];

    public function accept(int $observationId, string $advisor): TrackerInterface
    {
        throw new \LogicException('Accepting is not a decision the inbox page takes.');
    }

    public function undo(int $trackerId): void
    {
        $this->undone[] = $trackerId;
    }

    public function explain(int $observationId): string
    {
        return self::VERDICT_NOT_WAITING;
    }
}
