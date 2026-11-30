<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\BannerTextsFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Model\Data\BannerTexts;

/**
 * Creates the real banner wording value, as the generated factory does
 */
class BannerTextsFactoryFake implements BannerTextsFactoryInterface
{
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
    ): BannerTextsInterface {
        return new BannerTexts(
            $title,
            $message,
            $acceptLabel,
            $rejectLabel,
            $chooseLabel,
            $linkText,
            $privacyUrl,
            $renewalTitle,
            $renewalMessage,
            $signalNotice,
            $savedMessage
        );
    }
}
