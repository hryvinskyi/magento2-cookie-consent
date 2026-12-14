<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Which categories a store allows a visitor who has not chosen yet, read for one store
 *
 * The setting is read as configured and trusted no further: whether a code names an active, non-essential category
 * is the policy's to decide.
 *
 * @api
 */
interface GrantedBeforeDecisionSettingsInterface
{
    /**
     * The configured category codes, each once, in the order configured, empty ones left out
     *
     * @param int $storeId
     * @return list<string>
     */
    public function getGrantedBeforeDecision(int $storeId): array;
}
