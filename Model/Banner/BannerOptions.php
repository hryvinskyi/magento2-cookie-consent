<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

use Hryvinskyi\CookieConsent\Api\BannerColoursInterface;
use Hryvinskyi\CookieConsent\Api\BannerSettingsInterface;
use Hryvinskyi\CookieConsent\Api\BannerTextsInterface;

/**
 * Flattens a store view's banner settings, own colours and wording into the options the storefront UI modules
 * receive
 *
 * Wording that is not a setting — the trigger's label, a notice's buttons, a dialog's close button — is not an
 * option: the server-rendered templates hold it, translated.
 */
class BannerOptions implements BannerOptionsInterface
{
    /**
     * @param BannerSettingsInterface $settings
     * @param BannerTextsInterface $texts
     * @param BannerColoursInterface $colours
     */
    public function __construct(
        private readonly BannerSettingsInterface $settings,
        private readonly BannerTextsInterface $texts,
        private readonly BannerColoursInterface $colours
    ) {
    }

    /**
     * @inheritDoc
     *
     * @return array{
     *     look: string, layout: string, barPosition: string, corner: string, scheme: string, corners: string,
     *     buttons: string, accent: string, backgroundColour: string, textColour: string, buttonTextColour: string,
     *     trigger: string, zIndex: int, privacyUrl: string, textTitle: string, textMessage: string,
     *     textAccept: string, textReject: string, textChoose: string, textLink: string, textRenewalTitle: string,
     *     textRenewalMessage: string, textSignalNotice: string, textSaved: string
     * }
     */
    public function forStore(int $storeId): array
    {
        $texts = $this->texts->forStore($storeId);

        return [
            'look' => $this->settings->getLook($storeId)->value,
            'layout' => $this->settings->getLayout($storeId)->value,
            'barPosition' => $this->settings->getBarPosition($storeId)->value,
            'corner' => $this->settings->getCorner($storeId)->value,
            'scheme' => $this->settings->getColourScheme($storeId)->value,
            'corners' => $this->settings->getCorners($storeId)->value,
            'buttons' => $this->settings->getButtons($storeId)->value,
            'accent' => $this->settings->getAccent($storeId),
            'backgroundColour' => $this->colours->getBackground($storeId),
            'textColour' => $this->colours->getText($storeId),
            'buttonTextColour' => $this->colours->getButtonText($storeId),
            'trigger' => $this->settings->getTrigger($storeId)->value,
            'zIndex' => $this->settings->getStackingLevel($storeId),
            'privacyUrl' => $texts->getPrivacyUrl(),
            'textTitle' => $texts->getTitle(),
            'textMessage' => $texts->getMessage(),
            'textAccept' => $texts->getAcceptLabel(),
            'textReject' => $texts->getRejectLabel(),
            'textChoose' => $texts->getChooseLabel(),
            'textLink' => $texts->getLinkText(),
            'textRenewalTitle' => $texts->getRenewalTitle(),
            'textRenewalMessage' => $texts->getRenewalMessage(),
            'textSignalNotice' => $texts->getSignalNotice(),
            'textSaved' => $texts->getSavedMessage(),
        ];
    }
}
