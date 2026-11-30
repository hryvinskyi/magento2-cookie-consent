<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Api\RecordQueryFactoryInterface;

/**
 * Keeps an export's filters as JSON and turns them back into a record query
 *
 * Only the period bounds, the store view, the method and the test-mode choice are kept, each under a fixed key and
 * of a fixed type; the query's cursor and page size are not, since an export walks every matching record. Stored
 * filters that are not exactly that shape are refused rather than guessed at.
 */
class ExportFilters
{
    private const FROM = 'from';
    private const TO = 'to';
    private const STORE = 'store';
    private const METHOD = 'method';
    private const TEST = 'test';

    /**
     * @param RecordQueryFactoryInterface $queries
     */
    public function __construct(private readonly RecordQueryFactoryInterface $queries)
    {
    }

    /**
     * The JSON of a query's filters
     *
     * @param RecordQueryInterface $query
     * @return string
     */
    public function encode(RecordQueryInterface $query): string
    {
        return json_encode(
            [
                self::FROM => $query->getFrom(),
                self::TO => $query->getTo(),
                self::STORE => $query->getStoreId(),
                self::METHOD => $query->getMethod()?->value,
                self::TEST => $query->includesTest(),
            ],
            JSON_THROW_ON_ERROR
        );
    }

    /**
     * The query of stored filters, starting below a cursor
     *
     * @param string $json
     * @param int|null $before the last record id written; null to start with the newest record
     * @return RecordQueryInterface
     * @throws \UnexpectedValueException when the stored filters are not what this class writes
     */
    public function decode(string $json, ?int $before = null): RecordQueryInterface
    {
        try {
            $filters = json_decode($json, true, 2, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \UnexpectedValueException('The stored filters of an export are not JSON.');
        }
        if (!is_array($filters)) {
            throw new \UnexpectedValueException('The stored filters of an export are not an object.');
        }
        $test = $filters[self::TEST] ?? null;
        if (!is_bool($test)) {
            throw new \UnexpectedValueException('The stored filters of an export do not say whether tests count.');
        }
        $method = $this->nullableString($filters, self::METHOD);

        try {
            return $this->queries->create(
                RecordQueryInterface::MAX_LIMIT,
                $test,
                $this->nullableInt($filters, self::FROM),
                $this->nullableInt($filters, self::TO),
                $this->nullableInt($filters, self::STORE),
                $method === null
                    ? null
                    : (DecisionMethod::tryFrom($method)
                        ?? throw new \UnexpectedValueException('The stored filters of an export name no method.')),
                $before
            );
        } catch (\InvalidArgumentException) {
            throw new \UnexpectedValueException('The stored filters of an export are out of range.');
        }
    }

    /**
     * A filter that is a whole number or absent
     *
     * @param array<mixed> $filters
     * @param string $key
     * @return int|null
     */
    private function nullableInt(array $filters, string $key): ?int
    {
        $value = $filters[$key] ?? null;
        if ($value !== null && !is_int($value)) {
            throw new \UnexpectedValueException('A stored filter of an export is not a whole number.');
        }

        return $value;
    }

    /**
     * A filter that is a string or absent
     *
     * @param array<mixed> $filters
     * @param string $key
     * @return string|null
     */
    private function nullableString(array $filters, string $key): ?string
    {
        $value = $filters[$key] ?? null;
        if ($value !== null && !is_string($value)) {
            throw new \UnexpectedValueException('A stored filter of an export is not a string.');
        }

        return $value;
    }
}
