<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface;

/**
 * Creates a banner's resolved wording
 *
 * @api
 */
interface BannerTextsFactoryInterface
{
    /**
     * The wording of one store view's banner
     *
     * @param string $title
     * @param string $message
     * @param string $acceptLabel
     * @param string $rejectLabel
     * @param string $chooseLabel
     * @param string $linkText
     * @param string $privacyUrl absolute, or empty for no link
     * @param string $renewalTitle
     * @param string $renewalMessage
     * @param string $signalNotice
     * @param string $savedMessage
     * @return BannerTextsInterface
     * @throws \InvalidArgumentException a text is empty
     */
    public function create(
        string $title,
        string $message,
        string $acceptLabel,
        string $rejectLabel,
        string $chooseLabel,
        string $linkText,
        string $privacyUrl,
        string $renewalTitle,
        string $renewalMessage,
        string $signalNotice,
        string $savedMessage
    ): BannerTextsInterface;
}
