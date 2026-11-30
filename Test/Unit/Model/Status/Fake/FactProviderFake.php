<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactProviderInterface;
use Hryvinskyi\CookieConsent\Model\Status\StatusFact;

/**
 * Answers the facts the test sets, or throws when the test says it fails
 */
class FactProviderFake implements StatusFactProviderInterface
{
    /**
     * @var list<int|null>
     */
    public array $asked = [];

    /**
     * @param array<string, string> $facts code → value, each labelled by its code
     * @param bool $fails
     */
    public function __construct(private readonly array $facts = [], private readonly bool $fails = false)
    {
    }

    /**
     * @param int|null $storeId
     * @return list<StatusFactInterface>
     */
    public function facts(?int $storeId): array
    {
        $this->asked[] = $storeId;
        if ($this->fails) {
            throw new \RuntimeException('The provider broke.');
        }
        $facts = [];
        foreach ($this->facts as $code => $value) {
            $facts[] = new StatusFact($code, ucfirst($code), $value);
        }

        return $facts;
    }
}
