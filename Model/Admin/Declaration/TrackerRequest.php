<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterface;
use Hryvinskyi\CookieConsent\Api\TrackerDraftFactoryInterface;

/**
 * Reads what the Declaration page's tracker writes are asked: the tracker's id and the draft a body carries
 *
 * A save's body is `{"store", "id", "pattern", "kind", "category", "provider", "providerUrl", "purpose",
 * "retention"}`, with `id` null for a new tracker; a remove's is `{"store", "id"}`. A body of the wrong shape is
 * refused as `body`, a storage kind that does not exist as `unknown_kind`; the endpoint answers both with status 400.
 */
class TrackerRequest
{
    public const REASON_UNKNOWN_KIND = 'unknown_kind';

    private const ID = 'id';
    private const PATTERN = 'pattern';
    private const KIND = 'kind';
    private const CATEGORY = 'category';
    private const PROVIDER = 'provider';
    private const PROVIDER_URL = 'providerUrl';
    private const PURPOSE = 'purpose';
    private const RETENTION = 'retention';

    /**
     * @param TrackerDraftFactoryInterface $drafts
     */
    public function __construct(private readonly TrackerDraftFactoryInterface $drafts)
    {
    }

    /**
     * The id of the tracker a body names
     *
     * @param array<mixed> $body
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function id(array $body): int
    {
        $id = $body[self::ID] ?? null;
        if (!is_int($id) || $id < 1) {
            $this->refuseBody('needs "id" as a tracker id');
        }

        return $id;
    }

    /**
     * The id of the tracker a body names, or null for a new tracker
     *
     * @param array<mixed> $body
     * @return int|null
     * @throws InvalidWizardRequestException
     */
    public function idOrNull(array $body): ?int
    {
        return ($body[self::ID] ?? null) === null ? null : $this->id($body);
    }

    /**
     * The draft a save's body carries
     *
     * @param array<mixed> $body
     * @return TrackerDraftInterface
     * @throws InvalidWizardRequestException
     */
    public function draft(array $body): TrackerDraftInterface
    {
        $kind = $this->text($body, self::KIND);
        $storageKind = StorageKind::tryFrom($kind) ?? throw new InvalidWizardRequestException(
            self::REASON_UNKNOWN_KIND,
            'The declaration request names a storage kind that does not exist.'
        );

        return $this->drafts->create(
            $this->text($body, self::PATTERN),
            $storageKind,
            $this->text($body, self::CATEGORY),
            $this->text($body, self::PROVIDER),
            $this->text($body, self::PROVIDER_URL),
            $this->text($body, self::PURPOSE),
            $this->text($body, self::RETENTION)
        );
    }

    /**
     * A text field of a body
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

        return $text;
    }

    /**
     * Refuse a request of the wrong shape
     *
     * @param string $problem
     * @return never
     * @throws InvalidWizardRequestException
     */
    private function refuseBody(string $problem): never
    {
        throw new InvalidWizardRequestException(
            InvalidWizardRequestException::REASON_BODY,
            'The declaration request ' . $problem . '.'
        );
    }
}
