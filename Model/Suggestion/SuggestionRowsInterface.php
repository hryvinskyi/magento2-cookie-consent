<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * The suggestion table: one row per observation and advisor, what that advisor said and how often it was asked
 *
 * @phpstan-type AskedRow array{advisor: string, attempts: int, last_asked_on: string|null, has_suggestion: bool}
 * @phpstan-type SuggestionColumns array{
 *     category_code: string,
 *     pattern: string,
 *     provider: string,
 *     provider_url: string,
 *     purpose: string,
 *     retention: string,
 *     confidence: float,
 *     is_estimated: bool
 * }
 * @phpstan-type SuggestionRow array{
 *     advisor: string,
 *     category_code: string,
 *     pattern: string,
 *     provider: string,
 *     provider_url: string,
 *     purpose: string,
 *     retention: string,
 *     confidence: float,
 *     is_estimated: bool
 * }
 */
interface SuggestionRowsInterface
{
    /**
     * How often each advisor was asked about the observation, when last, and whether it stored a suggestion
     *
     * @param int $observationId
     * @return list<AskedRow> one per advisor that was ever asked
     */
    public function asked(int $observationId): array;

    /**
     * The suggestions stored for the observation, one per advisor that proposed something
     *
     * @param int $observationId
     * @return list<SuggestionRow>
     */
    public function suggestions(int $observationId): array;

    /**
     * Record in one statement that the advisor was asked today, and store its suggestion if there is one
     *
     * The attempt counts once more and the day becomes the last one asked. The suggestion's columns are written
     * only while the row holds no suggestion yet: a stored suggestion is never overwritten.
     *
     * @param int $observationId
     * @param string $advisor
     * @param string $day the UTC day, YYYY-MM-DD
     * @param SuggestionColumns|null $suggestion
     * @return void
     */
    public function record(int $observationId, string $advisor, string $day, ?array $suggestion): void;

    /**
     * Stamp the day on the advisor's row for the observation: its suggestion was declared without a person
     *
     * @param int $observationId
     * @param string $advisor
     * @param string $day the UTC day, YYYY-MM-DD
     * @return void
     */
    public function markAutoDeclared(int $observationId, string $advisor, string $day): void;

    /**
     * How many rows carry this day as the day their suggestion was declared without a person
     *
     * @param string $day the UTC day, YYYY-MM-DD
     * @return int
     */
    public function countAutoDeclaredOn(string $day): int;

    /**
     * Whether a database transaction is open on the table's connection
     *
     * @return bool
     */
    public function inTransaction(): bool;
}
