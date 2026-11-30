<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * German translations of the banner's built-in phrases for the second fixture store, written into the platform's
 * translation table
 *
 * The platform's translation table holds at most 255 characters per translation, so every wording here fits in
 * that; a longer one would be cut short when stored.
 *
 * The second fixture store is the one whose locale a test sets to German. The rows are written inside the test's
 * database transaction; the translation cache is cleaned after they are written, and a test cleans it again when it
 * ends, so no cached wording outlives them.
 */
class BannerPhrasesTranslation
{
    /**
     * Each built-in phrase's German wording, by the setting's path the phrase belongs to
     */
    public const GERMAN = [
        StoreBannerTexts::XML_PATH_TITLE => 'Wir verwenden Cookies',
        StoreBannerTexts::XML_PATH_MESSAGE => 'Notwendige Cookies sorgen dafür, dass der Shop funktioniert. Mit Ihrer '
            . 'Erlaubnis nutzen wir weitere Cookies für Einstellungen, Statistik und Angebote. Ihre Auswahl ändern Sie '
            . 'jederzeit unter „Cookie-Einstellungen“.',
        StoreBannerTexts::XML_PATH_ACCEPT => 'Alle akzeptieren',
        StoreBannerTexts::XML_PATH_REJECT => 'Alle ablehnen',
        StoreBannerTexts::XML_PATH_CHOOSE => 'Selbst auswählen',
        StoreBannerTexts::XML_PATH_LINK => 'Datenschutzerklärung',
        StoreBannerTexts::XML_PATH_RENEWAL_TITLE => 'Wir haben unsere Cookies aktualisiert',
        StoreBannerTexts::XML_PATH_RENEWAL_MESSAGE => 'Seit Ihrem letzten Besuch hat sich unsere Verwendung von '
            . 'Cookies geändert. Bitte prüfen Sie Ihre Auswahl. Bis dahin werden nur notwendige Cookies verwendet.',
        StoreBannerTexts::XML_PATH_SIGNAL_NOTICE => 'Ihr Browser hat uns gebeten, Sie nicht zu verfolgen. Es werden '
            . 'nur notwendige Cookies verwendet.',
        StoreBannerTexts::XML_PATH_SAVED => 'Ihre Auswahl ist gespeichert. Sie können sie jederzeit unter '
            . '„Cookie-Einstellungen“ ändern.',
    ];

    /**
     * Write every phrase's translation and clean the translation cache
     *
     * @return void
     */
    public static function write(): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        if (!$resource instanceof ResourceConnection) {
            throw new \LogicException('The container does not resolve the resource connection.');
        }
        $rows = [];
        foreach (StoreBannerTexts::PHRASES as $path => $phrase) {
            $rows[] = [
                'string' => $phrase,
                'store_id' => SecondStoreTranslation::storeId(),
                'translate' => self::GERMAN[$path],
                'locale' => SecondStoreTranslation::LOCALE,
                'crc_string' => crc32($phrase),
            ];
        }
        $resource->getConnection()->insertMultiple($resource->getTableName('translation'), $rows);
        SecondStoreTranslation::cleanCache();
    }
}
