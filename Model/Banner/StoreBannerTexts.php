<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

use Hryvinskyi\CookieConsent\Api\BannerTextsFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface as BannerTextsData;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Words a store view's banner: the text saved for the store view, else the built-in phrase in its language
 *
 * The configuration's own inheritance decides the saved text (store view, then website, then default). A saved
 * text is used with surrounding whitespace dropped; an empty or whitespace-only one, or a value that is not text,
 * falls through to the phrase. Only the phrases that a text actually falls through to are translated, in one call
 * for the store view; when every text is saved, the translator is not called.
 */
class StoreBannerTexts implements BannerTextsInterface
{
    public const XML_PATH_TITLE = 'hryvinskyi_cookie_consent/texts/title';
    public const XML_PATH_MESSAGE = 'hryvinskyi_cookie_consent/texts/message';
    public const XML_PATH_ACCEPT = 'hryvinskyi_cookie_consent/texts/accept';
    public const XML_PATH_REJECT = 'hryvinskyi_cookie_consent/texts/reject';
    public const XML_PATH_CHOOSE = 'hryvinskyi_cookie_consent/texts/choose';
    public const XML_PATH_LINK = 'hryvinskyi_cookie_consent/texts/link';
    public const XML_PATH_RENEWAL_TITLE = 'hryvinskyi_cookie_consent/texts/renewal_title';
    public const XML_PATH_RENEWAL_MESSAGE = 'hryvinskyi_cookie_consent/texts/renewal_message';
    public const XML_PATH_SIGNAL_NOTICE = 'hryvinskyi_cookie_consent/texts/signal_notice';
    public const XML_PATH_SAVED = 'hryvinskyi_cookie_consent/texts/saved';

    /**
     * The built-in phrase of each text, by its setting's path, in English: the source the translations key on
     */
    public const PHRASES = [
        self::XML_PATH_TITLE => 'We use cookies',
        self::XML_PATH_MESSAGE => 'Necessary cookies make the shop work. With your permission we also use cookies to '
            . 'remember your preferences, to see how the shop is used and to show you relevant offers. You can change '
            . 'your choice at any time under “Cookie settings”.',
        self::XML_PATH_ACCEPT => 'Accept all',
        self::XML_PATH_REJECT => 'Reject all',
        self::XML_PATH_CHOOSE => 'Let me choose',
        self::XML_PATH_LINK => 'Privacy policy',
        self::XML_PATH_RENEWAL_TITLE => 'We have updated our cookies',
        self::XML_PATH_RENEWAL_MESSAGE => 'Since your last visit our use of cookies has changed. Please review your '
            . 'choice. Until you do, only necessary cookies are in use.',
        self::XML_PATH_SIGNAL_NOTICE => 'Your browser asked us not to track you, so only necessary cookies are in use.',
        self::XML_PATH_SAVED => 'Your choice is saved. You can change it at any time under “Cookie settings”.',
    ];

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param PhraseTranslatorInterface $translator
     * @param PrivacyPageInterface $privacyPage
     * @param BannerTextsFactoryInterface $textsFactory
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly PhraseTranslatorInterface $translator,
        private readonly PrivacyPageInterface $privacyPage,
        private readonly BannerTextsFactoryInterface $textsFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): BannerTextsData
    {
        $saved = [];
        $fallThrough = [];
        foreach (self::PHRASES as $path => $phrase) {
            $saved[$path] = $this->saved($path, $storeId);
            if ($saved[$path] === '') {
                $fallThrough[] = $phrase;
            }
        }
        $wording = $fallThrough === [] ? [] : $this->translator->inStore($storeId, $fallThrough);

        $text = static function (string $path) use ($saved, $wording): string {
            $phrase = self::PHRASES[$path];

            return $saved[$path] !== '' ? $saved[$path] : ($wording[$phrase] ?? $phrase);
        };

        return $this->textsFactory->create(
            $text(self::XML_PATH_TITLE),
            $text(self::XML_PATH_MESSAGE),
            $text(self::XML_PATH_ACCEPT),
            $text(self::XML_PATH_REJECT),
            $text(self::XML_PATH_CHOOSE),
            $text(self::XML_PATH_LINK),
            $this->privacyPage->url($storeId),
            $text(self::XML_PATH_RENEWAL_TITLE),
            $text(self::XML_PATH_RENEWAL_MESSAGE),
            $text(self::XML_PATH_SIGNAL_NOTICE),
            $text(self::XML_PATH_SAVED)
        );
    }

    /**
     * The text saved for the store view, trimmed; empty when none is saved or it is not text
     *
     * @param string $path
     * @param int $storeId
     * @return string
     */
    private function saved(string $path, int $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($value) ? trim($value) : '';
    }
}
