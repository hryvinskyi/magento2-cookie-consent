<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\ObservationDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListQueryFactoryInterface;
use Magento\Framework\App\RequestInterface;

/**
 * Reads what the Observed page and its endpoints are asked
 *
 * The page's address and the list read the tab as an observation status (`waiting`, `declared`, `ignored`), the
 * search as `q`, the filter of names set without consent as `flagged=1`, and the list the rows to skip as `offset`.
 * The page opens on a tab it does not know as on the waiting names, so a stale link opens the page as it stands; the
 * list refuses one as `unknown_tab`, and an offset that is not a whole number as `offset`.
 *
 * A declaration's body is `{"id", "category", "pattern", "provider", "providerUrl", "purpose", "retention",
 * "holdBackHost"}`; a bulk declaration's `{"ids", "category"}`; an ignore's `{"ids"}`; a restore's `{"id"}`; an undo's
 * and a review's `{"tracker"}`. A body of the wrong shape is refused as `body`. Every refusal answers 400.
 */
class ObservedRequest
{
    public const REASON_UNKNOWN_TAB = 'unknown_tab';
    public const REASON_OFFSET = 'offset';

    /** The rows one read of the list holds */
    public const PAGE_SIZE = ObservationListQueryInterface::DEFAULT_LIMIT;

    /** The most observations one bulk act names */
    public const MAX_IDS = ObservationListQueryInterface::MAX_LIMIT;

    private const TAB = 'tab';
    private const SEARCH = 'q';
    private const FLAGGED = 'flagged';
    private const OFFSET = 'offset';
    private const FLAGGED_ON = '1';
    private const DIGITS = '/\A[0-9]{1,9}\z/';

    /**
     * @param ObservationListQueryFactoryInterface $queries
     * @param ObservationDraftFactoryInterface $drafts
     */
    public function __construct(
        private readonly ObservationListQueryFactoryInterface $queries,
        private readonly ObservationDraftFactoryInterface $drafts
    ) {
    }

    /**
     * The tab and the filter the page's address opens the page on
     *
     * @param RequestInterface $request
     * @return array{tab: ObservationStatus, flagged: bool}
     */
    public function start(RequestInterface $request): array
    {
        $tab = $request->getParam(self::TAB);

        return [
            'tab' => (is_string($tab) ? ObservationStatus::tryFrom($tab) : null) ?? ObservationStatus::Waiting,
            'flagged' => $request->getParam(self::FLAGGED) === self::FLAGGED_ON,
        ];
    }

    /**
     * The first page of a tab, filtered to the names set without consent when asked and the tab is the waiting one
     *
     * @param ObservationStatus $tab
     * @param bool $flagged
     * @return ObservationListQueryInterface
     */
    public function firstPage(ObservationStatus $tab, bool $flagged): ObservationListQueryInterface
    {
        return $this->queries->create($tab, '', 0, self::PAGE_SIZE, $flagged && $tab === ObservationStatus::Waiting);
    }

    /**
     * The page of the list a read asks for
     *
     * @param RequestInterface $request
     * @return ObservationListQueryInterface
     * @throws InvalidWizardRequestException
     */
    public function listQuery(RequestInterface $request): ObservationListQueryInterface
    {
        $tab = $request->getParam(self::TAB);
        $status = is_string($tab) ? ObservationStatus::tryFrom($tab) : null;
        if ($status === null) {
            throw new InvalidWizardRequestException(
                self::REASON_UNKNOWN_TAB,
                'The Observed list was asked for a tab that does not exist.'
            );
        }
        $search = $request->getParam(self::SEARCH);
        $offset = $request->getParam(self::OFFSET);
        $offset = $offset === null || $offset === '' ? '0' : $offset;
        if (!is_string($offset) || preg_match(self::DIGITS, $offset) !== 1) {
            throw new InvalidWizardRequestException(
                self::REASON_OFFSET,
                'The Observed list was asked for an offset that is not a whole number.'
            );
        }

        return $this->queries->create(
            $status,
            is_string($search) ? $search : '',
            (int) $offset,
            self::PAGE_SIZE,
            $status === ObservationStatus::Waiting && $request->getParam(self::FLAGGED) === self::FLAGGED_ON
        );
    }

    /**
     * The observation a body names as `id`
     *
     * @param array<mixed> $body
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function observationId(array $body): int
    {
        return $this->positive($body['id'] ?? null, 'needs "id" as an observation id');
    }

    /**
     * The observations a body names as `ids`: one to MAX_IDS of them, each once, in the order given
     *
     * @param array<mixed> $body
     * @return list<int>
     * @throws InvalidWizardRequestException
     */
    public function observationIds(array $body): array
    {
        $ids = $body['ids'] ?? null;
        if (!is_array($ids) || !array_is_list($ids) || $ids === [] || count($ids) > self::MAX_IDS) {
            $this->refuseBody('needs "ids" as a list of 1 to ' . self::MAX_IDS . ' observation ids');
        }
        $checked = [];
        foreach ($ids as $id) {
            $checked[] = $this->positive($id, 'needs "ids" as a list of observation ids');
        }

        return array_values(array_unique($checked));
    }

    /**
     * The tracker a body names as `tracker`
     *
     * @param array<mixed> $body
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function trackerId(array $body): int
    {
        return $this->positive($body['tracker'] ?? null, 'needs "tracker" as a tracker id');
    }

    /**
     * The category code a body names as `category`; whether it exists is the tracker rules' to say
     *
     * @param array<mixed> $body
     * @return string
     * @throws InvalidWizardRequestException
     */
    public function category(array $body): string
    {
        return $this->text($body, 'category');
    }

    /**
     * What a declaration's body filled in
     *
     * @param array<mixed> $body
     * @return ObservationDraftInterface
     * @throws InvalidWizardRequestException
     */
    public function draft(array $body): ObservationDraftInterface
    {
        $holdBack = $body['holdBackHost'] ?? null;
        if (!is_bool($holdBack)) {
            $this->refuseBody('needs "holdBackHost" as true or false');
        }

        return $this->drafts->create(
            $this->text($body, 'category'),
            $this->text($body, 'pattern'),
            $this->text($body, 'provider'),
            $this->text($body, 'providerUrl'),
            $this->text($body, 'purpose'),
            $this->text($body, 'retention'),
            $holdBack
        );
    }

    /**
     * A text field of a body, without surrounding whitespace
     *
     * @param array<mixed> $body
     * @param string $field
     * @return string
     * @throws InvalidWizardRequestException
     */
    private function text(array $body, string $field): string
    {
        $text = $body[$field] ?? null;
        if (!is_string($text)) {
            $this->refuseBody('needs "' . $field . '" as text');
        }

        return trim($text);
    }

    /**
     * A row id: a whole number of 1 or more
     *
     * @param mixed $value
     * @param string $problem
     * @return int
     * @throws InvalidWizardRequestException
     */
    private function positive(mixed $value, string $problem): int
    {
        if (!is_int($value) || $value < 1) {
            $this->refuseBody($problem);
        }

        return $value;
    }

    /**
     * Refuse a body of the wrong shape
     *
     * @param string $problem
     * @return never
     * @throws InvalidWizardRequestException
     */
    private function refuseBody(string $problem): never
    {
        throw new InvalidWizardRequestException(
            InvalidWizardRequestException::REASON_BODY,
            'The Observed request ' . $problem . '.'
        );
    }
}
