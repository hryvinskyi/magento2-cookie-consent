<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;

/**
 * Keeps what advisors said in the suggestion table, answers which advisors are due by the due rule, and keeps the
 * day each suggestion declared without a person was declared on
 */
class SuggestionStore implements SuggestionStoreInterface, AutoDeclarationLogInterface
{
    /**
     * @param SuggestionRowsInterface $rows
     * @param DueRule $dueRule
     */
    public function __construct(
        private readonly SuggestionRowsInterface $rows,
        private readonly DueRule $dueRule
    ) {
    }

    /**
     * @inheritDoc
     */
    public function dueAdvisors(int $observationId, array $maxAttempts, string $today): array
    {
        $asked = [];
        foreach ($this->rows->asked($observationId) as $row) {
            $asked[$row['advisor']] = $row;
        }

        $due = [];
        foreach ($maxAttempts as $advisor => $limit) {
            if ($this->dueRule->isDue($asked[$advisor] ?? null, $limit, $today)) {
                $due[] = $advisor;
            }
        }

        return $due;
    }

    /**
     * @inheritDoc
     */
    public function record(int $observationId, string $advisor, string $day, ?SuggestionInterface $suggestion): void
    {
        $this->rows->record(
            $observationId,
            $advisor,
            $day,
            $suggestion === null ? null : [
                'category_code' => $suggestion->getCategoryCode(),
                'pattern' => $suggestion->getPattern(),
                'provider' => $suggestion->getProvider(),
                'provider_url' => $suggestion->getProviderUrl(),
                'purpose' => $suggestion->getPurpose(),
                'retention' => $suggestion->getRetention(),
                'confidence' => $suggestion->getConfidence(),
                'is_estimated' => $suggestion->isEstimated(),
            ]
        );
    }

    /**
     * @inheritDoc
     */
    public function stamp(int $observationId, string $advisor, string $day): void
    {
        $this->rows->markAutoDeclared($observationId, $advisor, $day);
    }

    /**
     * @inheritDoc
     */
    public function countOn(string $day): int
    {
        return $this->rows->countAutoDeclaredOn($day);
    }

    /**
     * @inheritDoc
     */
    public function inTransaction(): bool
    {
        return $this->rows->inTransaction();
    }
}
