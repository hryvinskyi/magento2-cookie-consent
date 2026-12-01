<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * The required part codes the global di.xml declares, in the order they are required
 */
class RequiredParts implements RequiredPartsInterface
{
    /**
     * @var list<string>
     */
    private readonly array $codes;

    /**
     * @param array<array-key,string> $codes the parts without which the composition root does not start
     */
    public function __construct(array $codes = [])
    {
        $this->codes = array_values($codes);
    }

    /**
     * @inheritDoc
     */
    public function missingFrom(array $codes): array
    {
        return array_values(array_diff($this->codes, $codes));
    }
}
