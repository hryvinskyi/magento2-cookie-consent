<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What is known of a tracker a purpose is asked for, and nothing else
 *
 * It carries no visitor data, no value a cookie held, no page a name was seen on and no identifier of a stored row:
 * only the tracker's own facts as the admin screen holds them. Every field is data, never an instruction. Built
 * through Hryvinskyi\CookieConsent\Api\TextHelpDraftFactoryInterface; the name is never empty.
 *
 * @api
 */
interface TextHelpDraftInterface
{
    /**
     * The observed name, or the declared tracker's pattern
     *
     * @return string never empty
     */
    public function getName(): string;

    /**
     * Where the tracker keeps what it stores
     *
     * @return StorageKind
     */
    public function getStorageKind(): StorageKind;

    /**
     * Who sets it, as the screen holds it
     *
     * @return string empty when not known
     */
    public function getProvider(): string;

    /**
     * The host of the script that set it
     *
     * @return string empty when not known
     */
    public function getInitiatorHost(): string;

    /**
     * The code of the category it belongs to
     *
     * @return string empty when it has none yet
     */
    public function getCategoryCode(): string;

    /**
     * The purpose it already has in the default language
     *
     * @return string empty when it has none
     */
    public function getPurpose(): string;
}
