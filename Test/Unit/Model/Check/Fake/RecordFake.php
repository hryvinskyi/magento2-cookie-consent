<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;

/**
 * A stored record with the fields the record check reads
 */
class RecordFake implements ConsentRecordInterface
{
    public function __construct(
        private readonly string $consentId,
        private readonly int $storeId = 1,
        private readonly int $revision = 3,
        private readonly bool $test = true
    ) {
    }

    public function getConsentId(): string
    {
        return $this->consentId;
    }

    public function getReplacesId(): ?string
    {
        return null;
    }

    public function getStoreId(): int
    {
        return $this->storeId;
    }

    public function getPolicyHash(): string
    {
        return str_repeat('a', 64);
    }

    public function getRevision(): int
    {
        return $this->revision;
    }

    public function getMethod(): DecisionMethod
    {
        return DecisionMethod::AcceptAll;
    }

    public function getGrantedCodes(): array
    {
        return ['necessary', 'marketing'];
    }

    public function getDecidedAt(): int
    {
        return 1767225600;
    }

    public function getRecordedAt(): int
    {
        return 1767225600;
    }

    public function getIp(): ?string
    {
        return null;
    }

    public function getUserAgent(): string
    {
        return '';
    }

    public function isTest(): bool
    {
        return $this->test;
    }

    public function getSource(): DecisionSource
    {
        return DecisionSource::Unknown;
    }

    public function getPage(): string
    {
        return '/';
    }

    public function sameDecisionAs(ConsentRecordInterface $other): bool
    {
        return false;
    }
}
