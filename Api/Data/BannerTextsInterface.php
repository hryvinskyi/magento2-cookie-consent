<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The wording a store view's banner shows and the address of its privacy policy, resolved and immutable
 *
 * Every text is the one a visitor of that store view reads: never empty, already in the store view's language. The
 * privacy policy address is absolute, or empty when the store links to no page.
 *
 * @api
 */
interface BannerTextsInterface
{
    /**
     * The banner's heading
     *
     * @return string
     */
    public function getTitle(): string;

    /**
     * The banner's message
     *
     * @return string
     */
    public function getMessage(): string;

    /**
     * The label of the button that accepts every category
     *
     * @return string
     */
    public function getAcceptLabel(): string;

    /**
     * The label of the button that refuses every category but the essential one
     *
     * @return string
     */
    public function getRejectLabel(): string;

    /**
     * The label of the button that opens the choice per category
     *
     * @return string
     */
    public function getChooseLabel(): string;

    /**
     * The text of the link to the privacy policy
     *
     * @return string
     */
    public function getLinkText(): string;

    /**
     * The absolute storefront address of the privacy policy page; empty when there is none to link to
     *
     * @return string
     */
    public function getPrivacyUrl(): string;

    /**
     * The heading shown in place of the title when the policy changed since the visitor's last choice
     *
     * @return string
     */
    public function getRenewalTitle(): string;

    /**
     * The message shown in place of the message when the policy changed since the visitor's last choice
     *
     * @return string
     */
    public function getRenewalMessage(): string;

    /**
     * The notice that the browser's privacy signal was applied as a refusal
     *
     * @return string
     */
    public function getSignalNotice(): string;

    /**
     * The confirmation that the visitor's choice is saved
     *
     * @return string
     */
    public function getSavedMessage(): string;
}
