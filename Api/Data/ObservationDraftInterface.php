<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a person filled in to declare an observation: the tracker to create, and whether to hold back the host
 *
 * Immutable (see the draft factory, the only way to make one). The fields are not checked here: the tracker
 * rules check them when the tracker is saved, so a draft is held to exactly the rules every tracker is held to.
 *
 * @api
 */
interface ObservationDraftInterface
{
    /**
     * The code of the category a visitor must allow
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * The tracker's pattern; empty to declare exactly the observed name
     *
     * @return string
     */
    public function getPattern(): string;

    /**
     * Who sets the tracker; may be empty
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * The address of that provider's privacy page; may be empty
     *
     * @return string
     */
    public function getProviderUrl(): string;

    /**
     * What the tracker is for, the default text of every store view; may be empty
     *
     * @return string
     */
    public function getPurpose(): string;

    /**
     * How long the tracker is kept, the default text of every store view; may be empty
     *
     * @return string
     */
    public function getRetention(): string;

    /**
     * Whether to hold back scripts from the host that wrote the name until the category is allowed
     *
     * @return bool
     */
    public function holdsBackHost(): bool;
}
