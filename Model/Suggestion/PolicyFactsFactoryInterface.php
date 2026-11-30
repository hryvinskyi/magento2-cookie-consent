<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * Creates the facts the suggestion policy decides from, fresh for one run or one question
 */
interface PolicyFactsFactoryInterface
{
    /**
     * Facts for this UTC day, with nothing read and nothing declared yet
     *
     * @param string $day YYYY-MM-DD
     * @return PolicyFacts
     */
    public function create(string $day): PolicyFacts;
}
