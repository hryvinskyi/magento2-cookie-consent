<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A visitor's consent as it applies now under a store's policy
 *
 * The question other modules ask before they store or read anything: they never see a cookie or a revision.
 * An undecided consent has no id, method or time, whatever the cookie said.
 *
 * @api
 */
interface ConsentInterface
{
    /**
     * Whether a decision exists that the policy still validates
     *
     * @return bool
     */
    public function isDecided(): bool;

    /**
     * Whether the category with this code is allowed; false for a code the policy does not hold
     *
     * @param string $categoryCode
     * @return bool
     */
    public function allows(string $categoryCode): bool;

    /**
     * Every allowed code, in the policy's order
     *
     * @return list<string>
     */
    public function getAllowedCodes(): array;

    /**
     * The consent id; null unless decided
     *
     * @return string|null
     */
    public function getId(): ?string;

    /**
     * What the visitor did; null unless decided
     *
     * @return DecisionMethod|null
     */
    public function getMethod(): ?DecisionMethod;

    /**
     * When the decision was made, in unix seconds; null unless decided
     *
     * @return int|null
     */
    public function getDecidedAt(): ?int;
}
