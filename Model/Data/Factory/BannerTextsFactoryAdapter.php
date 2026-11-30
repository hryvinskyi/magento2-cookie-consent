<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Data\Factory;

use Hryvinskyi\CookieConsent\Api\BannerTextsFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterfaceFactory;

/**
 * Delegates to the generated factory of the banner wording contract
 */
class BannerTextsFactoryAdapter implements BannerTextsFactoryInterface
{
    /**
     * @param BannerTextsInterfaceFactory $generated
     */
    public function __construct(private readonly BannerTextsInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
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
    ): BannerTextsInterface {
        return $this->generated->create([
            'title' => $title,
            'message' => $message,
            'acceptLabel' => $acceptLabel,
            'rejectLabel' => $rejectLabel,
            'chooseLabel' => $chooseLabel,
            'linkText' => $linkText,
            'privacyUrl' => $privacyUrl,
            'renewalTitle' => $renewalTitle,
            'renewalMessage' => $renewalMessage,
            'signalNotice' => $signalNotice,
            'savedMessage' => $savedMessage,
        ]);
    }
}
