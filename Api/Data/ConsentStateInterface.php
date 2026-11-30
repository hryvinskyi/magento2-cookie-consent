<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a consent cookie says: undecided, or one decided consent
 *
 * It knows no policy: whether the decision still applies is the policy's question. An undecided state holds
 * nothing; a decided one holds a lower-case UUID v4, a revision of 1 to 999 999 999, a ten-digit decided time
 * and one to 32 distinct category codes, so the cookie codec can spell every state that exists.
 *
 * @api
 */
interface ConsentStateInterface
{
    /**
     * Whether the state holds a decision
     *
     * @return bool
     */
    public function isDecided(): bool;

    /**
     * The consent id, a lower-case UUID v4; null when undecided
     *
     * @return string|null
     */
    public function getId(): ?string;

    /**
     * The policy revision the consent was given under; null when undecided
     *
     * @return int|null
     */
    public function getRevision(): ?int;

    /**
     * When the decision was made, in unix seconds; null when undecided
     *
     * @return int|null
     */
    public function getDecidedAt(): ?int;

    /**
     * What the visitor did; null when undecided
     *
     * @return DecisionMethod|null
     */
    public function getMethod(): ?DecisionMethod;

    /**
     * The granted category codes in the order given; empty when undecided
     *
     * @return list<string>
     */
    public function getGrantedCodes(): array;
}
