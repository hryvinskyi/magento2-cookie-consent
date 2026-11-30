<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;

/**
 * Translates the banner texts' built-in phrases in one call, for a store view or for the person asking
 */
class DefaultBannerTexts implements DefaultBannerTextsInterface
{
    private const ADMIN_STORE_ID = 0;

    /**
     * Each text's option key to its setting's path
     */
    public const PATHS = [
        'textTitle' => StoreBannerTexts::XML_PATH_TITLE,
        'textMessage' => StoreBannerTexts::XML_PATH_MESSAGE,
        'textAccept' => StoreBannerTexts::XML_PATH_ACCEPT,
        'textReject' => StoreBannerTexts::XML_PATH_REJECT,
        'textChoose' => StoreBannerTexts::XML_PATH_CHOOSE,
        'textLink' => StoreBannerTexts::XML_PATH_LINK,
        'textRenewalTitle' => StoreBannerTexts::XML_PATH_RENEWAL_TITLE,
        'textRenewalMessage' => StoreBannerTexts::XML_PATH_RENEWAL_MESSAGE,
        'textSignalNotice' => StoreBannerTexts::XML_PATH_SIGNAL_NOTICE,
        'textSaved' => StoreBannerTexts::XML_PATH_SAVED,
    ];

    /**
     * @param PhraseTranslatorInterface $translator
     */
    public function __construct(private readonly PhraseTranslatorInterface $translator)
    {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): array
    {
        $phrases = array_values(StoreBannerTexts::PHRASES);
        $wording = $storeId === self::ADMIN_STORE_ID
            ? $this->translator->inCurrentLocale($phrases)
            : $this->translator->inStore($storeId, $phrases);

        $texts = [];
        foreach (self::PATHS as $key => $path) {
            $phrase = StoreBannerTexts::PHRASES[$path];
            $texts[$key] = $wording[$phrase] ?? $phrase;
        }

        return $texts;
    }
}
