<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;

/**
 * A rule source that returns what it was given, or throws what it was given, and records the stores it was asked for
 *
 * What it returns is deliberately not checked: a test hands it something that is not a list of rules to see the
 * rule set leave a misbehaving source out.
 */
class BlockingRuleSourceFake implements BlockingRuleSourceInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * @param string $code
     * @param array<mixed> $rules
     * @param \Throwable|null $failure thrown by rules() instead of returning
     */
    public function __construct(
        private readonly string $code,
        private readonly array $rules = [],
        private readonly ?\Throwable $failure = null
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function rules(int $storeId): array
    {
        $this->asked[] = $storeId;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        /** @var list<BlockingRuleDataInterface> $rules */
        $rules = $this->rules;

        return $rules;
    }
}
