<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Api\RecordQueryFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Psr\Clock\ClockInterface;

/**
 * Reads what the Records page's endpoints are asked: the filters of a list, a consent id, an export id
 *
 * Every endpoint takes the same names, from the query string of a read or the JSON body of a write:
 *
 * - `period`: `all` (or absent), `7d` (the last seven days up to now) or `today` (since midnight in the configured
 *   time zone);
 * - `store`: a storefront store view's id, or absent or empty for every store view;
 * - `method`: a decision method's code (`accept_all`, `custom`, `reject_all`, `gpc`, `withdraw`), or absent or empty
 *   for every method;
 * - `test`: `1` to list test-mode records too; absent, empty or `0` leaves them out;
 * - `before`: the cursor of the page before, a whole number of 1 or more; absent or empty for the newest records;
 * - `id`: a consent id, upper case lowered first, which must then be a lower-case UUID v4;
 * - `export`: an export's id, a whole number of 1 or more.
 *
 * Anything else is refused with a machine-readable reason, which the endpoint answers with status 400 and the page
 * words. A consent id is checked here, before any lookup, and never written into a refusal's message.
 */
class RecordsRequest
{
    public const PERIOD = 'period';
    public const STORE = 'store';
    public const METHOD = 'method';
    public const TEST = 'test';
    public const BEFORE = 'before';
    public const ID = 'id';
    public const EXPORT = 'export';

    public const PERIOD_ALL = 'all';
    public const PERIOD_WEEK = '7d';
    public const PERIOD_TODAY = 'today';

    public const UNKNOWN_PERIOD = 'unknown_period';
    public const UNKNOWN_STORE = 'unknown_store';
    public const UNKNOWN_METHOD = 'unknown_method';
    public const INVALID_CURSOR = 'invalid_cursor';
    public const INVALID_ID = 'invalid_id';
    public const UNKNOWN_EXPORT = 'unknown_export';

    /** The records one page of the list holds */
    public const PAGE_SIZE = 12;

    private const WEEK_SECONDS = 7 * 86400;

    /**
     * @param RecordQueryFactoryInterface $queries
     * @param StorefrontStoresInterface $storefrontStores
     * @param ConsentIdGrammar $consentIds
     * @param ClockInterface $clock
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        private readonly RecordQueryFactoryInterface $queries,
        private readonly StorefrontStoresInterface $storefrontStores,
        private readonly ConsentIdGrammar $consentIds,
        private readonly ClockInterface $clock,
        private readonly TimezoneInterface $timezone
    ) {
    }

    /**
     * The record query the filters ask for, one page of the list
     *
     * @param array<mixed> $params
     * @return RecordQueryInterface
     * @throws InvalidWizardRequestException
     */
    public function page(array $params): RecordQueryInterface
    {
        return $this->query($params, self::PAGE_SIZE, $this->before($params));
    }

    /**
     * The record query the filters ask for, without a cursor: what an export of them walks
     *
     * @param array<mixed> $params
     * @return RecordQueryInterface
     * @throws InvalidWizardRequestException
     */
    public function filters(array $params): RecordQueryInterface
    {
        return $this->query($params, RecordQueryInterface::MAX_LIMIT, null);
    }

    /**
     * The consent id asked about, upper case lowered
     *
     * @param array<mixed> $params
     * @return string
     * @throws InvalidWizardRequestException when it is not a UUID v4
     */
    public function consentId(array $params): string
    {
        $id = $params[self::ID] ?? null;
        $consentId = is_string($id) ? strtolower(trim($id)) : '';
        if (!$this->consentIds->isValid($consentId)) {
            throw new InvalidWizardRequestException(self::INVALID_ID, 'The records page is asked about no consent id.');
        }

        return $consentId;
    }

    /**
     * The export asked about
     *
     * @param array<mixed> $params
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function exportId(array $params): int
    {
        $exportId = $this->positive($params[self::EXPORT] ?? null);
        if ($exportId === null) {
            throw new InvalidWizardRequestException(self::UNKNOWN_EXPORT, 'The records page names no export.');
        }

        return $exportId;
    }

    /**
     * The query of the filters, at a page size and below a cursor
     *
     * @param array<mixed> $params
     * @param int $limit
     * @param int|null $before
     * @return RecordQueryInterface
     * @throws InvalidWizardRequestException
     */
    private function query(array $params, int $limit, ?int $before): RecordQueryInterface
    {
        return $this->queries->create(
            $limit,
            $this->includesTest($params),
            $this->from($params),
            null,
            $this->storeId($params),
            $this->method($params),
            $before
        );
    }

    /**
     * Where the period starts, in unix seconds; null for every record
     *
     * @param array<mixed> $params
     * @return int|null
     * @throws InvalidWizardRequestException
     */
    private function from(array $params): ?int
    {
        $period = $params[self::PERIOD] ?? null;
        if ($period === null || $period === '' || $period === self::PERIOD_ALL) {
            return null;
        }
        $now = $this->clock->now()->getTimestamp();
        if ($period === self::PERIOD_WEEK) {
            return max(0, $now - self::WEEK_SECONDS);
        }
        if ($period === self::PERIOD_TODAY) {
            return max(0, $this->timezone->date($now)->setTime(0, 0)->getTimestamp());
        }

        throw new InvalidWizardRequestException(
            self::UNKNOWN_PERIOD,
            'The records page offers every record, the last 7 days or today.'
        );
    }

    /**
     * The store view asked about; null for every store view
     *
     * @param array<mixed> $params
     * @return int|null
     * @throws InvalidWizardRequestException
     */
    private function storeId(array $params): ?int
    {
        $store = $params[self::STORE] ?? null;
        if ($store === null || $store === '') {
            return null;
        }
        $storeId = is_string($store) && ctype_digit($store) ? (int) $store : $store;
        if (!is_int($storeId) || !$this->storefrontStores->has($storeId)) {
            throw new InvalidWizardRequestException(
                self::UNKNOWN_STORE,
                'The records page is asked about a store view that has no storefront.'
            );
        }

        return $storeId;
    }

    /**
     * The decision method asked about; null for every method
     *
     * @param array<mixed> $params
     * @return DecisionMethod|null
     * @throws InvalidWizardRequestException
     */
    private function method(array $params): ?DecisionMethod
    {
        $method = $params[self::METHOD] ?? null;
        if ($method === null || $method === '') {
            return null;
        }

        return (is_string($method) ? DecisionMethod::tryFrom($method) : null)
            ?? throw new InvalidWizardRequestException(
                self::UNKNOWN_METHOD,
                'The records page is asked about a decision method it does not know.'
            );
    }

    /**
     * Whether test-mode records are listed too
     *
     * @param array<mixed> $params
     * @return bool
     */
    private function includesTest(array $params): bool
    {
        $test = $params[self::TEST] ?? null;

        return $test === true || $test === 1 || $test === '1';
    }

    /**
     * The cursor of the page asked for; null for the newest records
     *
     * @param array<mixed> $params
     * @return int|null
     * @throws InvalidWizardRequestException
     */
    private function before(array $params): ?int
    {
        $before = $params[self::BEFORE] ?? null;
        if ($before === null || $before === '') {
            return null;
        }

        return $this->positive($before)
            ?? throw new InvalidWizardRequestException(self::INVALID_CURSOR, 'The records page sent no cursor.');
    }

    /**
     * A whole number of 1 or more, given as a number or as digits; null when it is none
     *
     * @param mixed $value
     * @return int|null
     */
    private function positive(mixed $value): ?int
    {
        $number = is_string($value) && ctype_digit($value) ? (int) $value : $value;

        return is_int($number) && $number > 0 ? $number : null;
    }
}
