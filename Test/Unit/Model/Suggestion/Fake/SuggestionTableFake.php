<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionRowsInterface;

/**
 * The suggestion table in memory, written the way the resource's one statement writes it: the attempt and the day
 * always, the suggestion only while the row holds none
 *
 * @phpstan-import-type SuggestionColumns from SuggestionRowsInterface
 * @phpstan-type FakeRow array{
 *     attempts: int,
 *     last_asked_on: string|null,
 *     has_suggestion: bool,
 *     suggestion: SuggestionColumns|null
 * }
 */
class SuggestionTableFake implements SuggestionRowsInterface
{
    /**
     * Observation id → advisor → row
     *
     * @var array<int, array<string, FakeRow>>
     */
    public array $rows = [];

    /**
     * Every record call, in order: observation id, advisor, day, whether it carried a suggestion
     *
     * @var list<array{0: int, 1: string, 2: string, 3: bool}>
     */
    public array $records = [];

    /**
     * Whether the connection holds an open transaction
     *
     * @var bool
     */
    public bool $transaction = false;

    /**
     * Every day stamped as the day a suggestion was declared without a person, by observation id and advisor
     *
     * @var array<int, array<string, string>>
     */
    public array $autoDeclaredOn = [];

    /**
     * Every call that read or wrote the day of automatic declaration, in order: the method and its day
     *
     * @var list<array{0: string, 1: string}>
     */
    public array $autoDeclaredCalls = [];

    /**
     * The next record call throws this, once
     *
     * @var \Throwable|null
     */
    public ?\Throwable $failNext = null;

    public function asked(int $observationId): array
    {
        $asked = [];
        foreach ($this->rows[$observationId] ?? [] as $advisor => $row) {
            $asked[] = [
                'advisor' => (string) $advisor,
                'attempts' => $row['attempts'],
                'last_asked_on' => $row['last_asked_on'],
                'has_suggestion' => $row['has_suggestion'],
            ];
        }

        return $asked;
    }

    public function suggestions(int $observationId): array
    {
        $suggestions = [];
        foreach ($this->rows[$observationId] ?? [] as $advisor => $row) {
            if ($row['has_suggestion'] && $row['suggestion'] !== null) {
                $suggestions[] = ['advisor' => (string) $advisor] + $row['suggestion'];
            }
        }

        return $suggestions;
    }

    public function record(int $observationId, string $advisor, string $day, ?array $suggestion): void
    {
        if ($this->failNext !== null) {
            $failure = $this->failNext;
            $this->failNext = null;
            throw $failure;
        }
        $this->records[] = [$observationId, $advisor, $day, $suggestion !== null];
        $row = $this->rows[$observationId][$advisor]
            ?? ['attempts' => 0, 'last_asked_on' => null, 'has_suggestion' => false, 'suggestion' => null];
        $row['attempts'] = min($row['attempts'] + 1, 65535);
        $row['last_asked_on'] = $day;
        if (!$row['has_suggestion'] && $suggestion !== null) {
            $row['has_suggestion'] = true;
            $row['suggestion'] = $suggestion;
        }
        $this->rows[$observationId][$advisor] = $row;
    }

    public function markAutoDeclared(int $observationId, string $advisor, string $day): void
    {
        $this->autoDeclaredCalls[] = ['mark', $day];
        if (isset($this->rows[$observationId][$advisor])) {
            $this->autoDeclaredOn[$observationId][$advisor] = $day;
        }
    }

    public function countAutoDeclaredOn(string $day): int
    {
        $this->autoDeclaredCalls[] = ['count', $day];
        $count = 0;
        foreach ($this->autoDeclaredOn as $advisors) {
            $count += count(array_keys($advisors, $day, true));
        }

        return $count;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }

    /**
     * Store a row as an earlier run would have left it
     *
     * @param SuggestionColumns|null $suggestion
     */
    public function put(
        int $observationId,
        string $advisor,
        int $attempts,
        ?string $lastAskedOn,
        ?array $suggestion = null
    ): void {
        $this->rows[$observationId][$advisor] = [
            'attempts' => $attempts,
            'last_asked_on' => $lastAskedOn,
            'has_suggestion' => $suggestion !== null,
            'suggestion' => $suggestion,
        ];
    }
}
