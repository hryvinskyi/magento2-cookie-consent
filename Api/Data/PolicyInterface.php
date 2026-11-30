<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a store asks the visitor to agree to
 *
 * Holds the active categories only, at most 32, with distinct codes and exactly one essential category; its
 * revision is 1 to 999 999 999 and its lifetime positive. A policy that breaks any of these cannot be built.
 *
 * @api
 */
interface PolicyInterface
{
    /**
     * How an undecided visitor is treated
     *
     * @return ConsentModel
     */
    public function getModel(): ConsentModel;

    /**
     * The current revision; a consent given under another one no longer applies
     *
     * @return int
     */
    public function getRevision(): int;

    /**
     * How long a consent applies, in seconds
     *
     * @return int
     */
    public function getLifetime(): int;

    /**
     * The active categories, in display order
     *
     * @return list<PolicyCategoryInterface>
     */
    public function getCategories(): array;

    /**
     * The codes of the active categories, in display order
     *
     * @return list<string>
     */
    public function getCodes(): array;

    /**
     * The code of the one essential category
     *
     * @return string
     */
    public function getEssentialCode(): string;

    /**
     * The fingerprint of the policy content; empty until a snapshot gives it one
     *
     * @return string
     */
    public function getHash(): string;

    /**
     * Whether the policy holds an active category with this code
     *
     * @param string $code
     * @return bool
     */
    public function hasCode(string $code): bool;

    /**
     * Whether a consent state still applies at the given time
     *
     * True only for a decided state given under this revision, decided no more than five minutes after $now
     * and less than the lifetime before it.
     *
     * @param ConsentStateInterface $state
     * @param int $now unix seconds
     * @return bool
     */
    public function validates(ConsentStateInterface $state, int $now): bool;
}
