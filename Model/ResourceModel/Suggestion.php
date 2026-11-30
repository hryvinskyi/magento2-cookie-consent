<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionRowsInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The suggestion table: one row per observation and advisor, keyed by both
 *
 * A row is written by one statement that inserts it or counts the attempt on the row that is there, and writes the
 * suggestion's columns only while the row holds none: a stored suggestion is never overwritten. The pattern column
 * is binary, as the tracker's, so a pattern keeps its case. Deleting an observation deletes its rows.
 *
 * The day a suggestion was declared without a person is read and written by its own two methods only, which only
 * automatic declaration calls: every other query names its columns.
 *
 * @phpstan-import-type AskedRow from SuggestionRowsInterface
 * @phpstan-import-type SuggestionRow from SuggestionRowsInterface
 */
class Suggestion extends AbstractDb implements SuggestionRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_suggestion';

    public const OBSERVATION_ID = 'observation_id';
    public const ADVISOR = 'advisor';
    public const ATTEMPTS = 'attempts';
    public const LAST_ASKED_ON = 'last_asked_on';
    public const HAS_SUGGESTION = 'has_suggestion';
    public const CATEGORY_CODE = 'category_code';
    public const PATTERN = 'pattern';
    public const PROVIDER = 'provider';
    public const PROVIDER_URL = 'provider_url';
    public const PURPOSE = 'purpose';
    public const RETENTION = 'retention';
    public const CONFIDENCE = 'confidence';
    public const IS_ESTIMATED = 'is_estimated';
    public const AUTO_DECLARED_ON = 'auto_declared_on';

    /**
     * The largest count the attempts column holds; the count stays there rather than overflowing
     */
    private const MAX_ATTEMPTS = 65535;

    /**
     * The columns that hold the suggestion itself, written only while the row holds none
     */
    private const SUGGESTION_COLUMNS = [
        self::CATEGORY_CODE,
        self::PATTERN,
        self::PROVIDER,
        self::PROVIDER_URL,
        self::PURPOSE,
        self::RETENTION,
        self::CONFIDENCE,
        self::IS_ESTIMATED,
    ];

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, self::OBSERVATION_ID);
    }

    /**
     * @inheritDoc
     */
    public function asked(int $observationId): array
    {
        $connection = $this->connection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from(
                    $this->getMainTable(),
                    [self::ADVISOR, self::ATTEMPTS, self::LAST_ASKED_ON, self::HAS_SUGGESTION]
                )
                ->where(self::OBSERVATION_ID . ' = ?', $observationId)
                ->order(self::ADVISOR . ' ASC')
        );

        $asked = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $lastAskedOn = $row[self::LAST_ASKED_ON] ?? null;
            $asked[] = [
                'advisor' => $this->stringOf($row[self::ADVISOR] ?? null),
                'attempts' => $this->intOf($row[self::ATTEMPTS] ?? null),
                'last_asked_on' => is_string($lastAskedOn) && $lastAskedOn !== '' ? $lastAskedOn : null,
                'has_suggestion' => $this->intOf($row[self::HAS_SUGGESTION] ?? null) === 1,
            ];
        }

        return $asked;
    }

    /**
     * @inheritDoc
     */
    public function suggestions(int $observationId): array
    {
        $connection = $this->connection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->getMainTable(), array_merge([self::ADVISOR], self::SUGGESTION_COLUMNS))
                ->where(self::OBSERVATION_ID . ' = ?', $observationId)
                ->where(self::HAS_SUGGESTION . ' = ?', 1)
                ->order(self::ADVISOR . ' ASC')
        );

        $suggestions = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $confidence = $row[self::CONFIDENCE] ?? null;
            $suggestions[] = [
                'advisor' => $this->stringOf($row[self::ADVISOR] ?? null),
                'category_code' => $this->stringOf($row[self::CATEGORY_CODE] ?? null),
                'pattern' => $this->stringOf($row[self::PATTERN] ?? null),
                'provider' => $this->stringOf($row[self::PROVIDER] ?? null),
                'provider_url' => $this->stringOf($row[self::PROVIDER_URL] ?? null),
                'purpose' => $this->stringOf($row[self::PURPOSE] ?? null),
                'retention' => $this->stringOf($row[self::RETENTION] ?? null),
                'confidence' => is_numeric($confidence) ? (float) $confidence : -1.0,
                'is_estimated' => $this->intOf($row[self::IS_ESTIMATED] ?? null) === 1,
            ];
        }

        return $suggestions;
    }

    /**
     * @inheritDoc
     */
    public function record(int $observationId, string $advisor, string $day, ?array $suggestion): void
    {
        $connection = $this->connection();
        $values = [
            self::OBSERVATION_ID => $observationId,
            self::ADVISOR => $advisor,
            self::ATTEMPTS => 1,
            self::LAST_ASKED_ON => $day,
            self::HAS_SUGGESTION => $suggestion === null ? 0 : 1,
            self::CATEGORY_CODE => $suggestion['category_code'] ?? null,
            self::PATTERN => $suggestion['pattern'] ?? null,
            self::PROVIDER => $suggestion['provider'] ?? null,
            self::PROVIDER_URL => $suggestion['provider_url'] ?? null,
            self::PURPOSE => $suggestion['purpose'] ?? null,
            self::RETENTION => $suggestion['retention'] ?? null,
            self::CONFIDENCE => $suggestion === null ? null : (string) $suggestion['confidence'],
            self::IS_ESTIMATED => $suggestion !== null && $suggestion['is_estimated'] ? 1 : 0,
        ];

        $attempts = $connection->quoteIdentifier(self::ATTEMPTS);
        $has = $connection->quoteIdentifier(self::HAS_SUGGESTION);
        $updates = [
            self::ATTEMPTS => $connection->getLeastSql([$attempts . ' + 1', (string) self::MAX_ATTEMPTS]),
            self::LAST_ASKED_ON => self::LAST_ASKED_ON,
        ];
        foreach (self::SUGGESTION_COLUMNS as $column) {
            $quoted = $connection->quoteIdentifier($column);
            $updates[$column] = $connection->getCheckSql($has . ' = 1', $quoted, 'VALUES(' . $quoted . ')');
        }
        // Assigned last: the assignments above read whether the row held a suggestion before this statement.
        $updates[self::HAS_SUGGESTION] = $connection->getGreatestSql([$has, 'VALUES(' . $has . ')']);

        $connection->insertOnDuplicate($this->getMainTable(), $values, $updates);
    }

    /**
     * @inheritDoc
     */
    public function markAutoDeclared(int $observationId, string $advisor, string $day): void
    {
        $this->connection()->update(
            $this->getMainTable(),
            [self::AUTO_DECLARED_ON => $day],
            [self::OBSERVATION_ID . ' = ?' => $observationId, self::ADVISOR . ' = ?' => $advisor]
        );
    }

    /**
     * @inheritDoc
     */
    public function countAutoDeclaredOn(string $day): int
    {
        $connection = $this->connection();

        return $this->intOf($connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), ['declared' => 'COUNT(*)'])
                ->where(self::AUTO_DECLARED_ON . ' = ?', $day)
        ));
    }

    /**
     * @inheritDoc
     */
    public function inTransaction(): bool
    {
        return $this->connection()->getTransactionLevel() > 0;
    }

    /**
     * The connection the suggestion table lives on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent suggestion table has no database connection.');
    }

    /**
     * A numeric column as an integer
     *
     * @param mixed $value
     * @return int
     */
    private function intOf(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * A text column as a string; null reads as empty
     *
     * @param mixed $value
     * @return string
     */
    private function stringOf(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
