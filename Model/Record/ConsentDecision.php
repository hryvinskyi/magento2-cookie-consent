<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentDecisionInterface;

/**
 * The decision body of a request, hydrated by the web API through this constructor
 *
 * The web API hands the constructor the body's values by parameter name, and only those of a simple type: so the
 * parameter names are exactly the JSON keys, every parameter is a string, an integer or a list of strings, and
 * every one has a default — a field the body leaves out (or sends as null) is not passed at all, and a missing
 * required argument would fail the request with a server error instead of a refusal. Nothing here checks or
 * throws: the recorder parses these values and refuses what is wrong, naming the field.
 */
class ConsentDecision implements ConsentDecisionInterface
{
    /**
     * @param string $consentId
     * @param string|null $replacesId
     * @param string $method
     * @param string[] $codes
     * @param int $revision
     * @param int $decidedAt
     * @param string $policyHash
     * @param string $source
     * @param string $page
     */
    public function __construct(
        private readonly string $consentId = '',
        private readonly ?string $replacesId = null,
        private readonly string $method = '',
        private readonly array $codes = [],
        private readonly int $revision = 0,
        private readonly int $decidedAt = 0,
        private readonly string $policyHash = '',
        private readonly string $source = '',
        private readonly string $page = ''
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getConsentId(): string
    {
        return $this->consentId;
    }

    /**
     * @inheritDoc
     */
    public function getReplacesId(): ?string
    {
        return $this->replacesId;
    }

    /**
     * @inheritDoc
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * @inheritDoc
     */
    public function getCodes(): array
    {
        return $this->codes;
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function getDecidedAt(): int
    {
        return $this->decidedAt;
    }

    /**
     * @inheritDoc
     */
    public function getPolicyHash(): string
    {
        return $this->policyHash;
    }

    /**
     * @inheritDoc
     */
    public function getSource(): string
    {
        return $this->source;
    }

    /**
     * @inheritDoc
     */
    public function getPage(): string
    {
        return $this->page;
    }
}
