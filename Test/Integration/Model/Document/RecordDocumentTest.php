<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Document;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\RecordDocumentInterface;
use Hryvinskyi\CookieConsent\Model\Document\DocumentPartsFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Document\StoreFactsInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\CanonicalJson;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotRowsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\SeededRecords;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A record's document through the real container: the PDF library's document from its generated factory, the
 * platform's Unicode font, the admin dictionary of the reader's locale and the platform's date formatter
 *
 * The record is made under a copy of the default store's snapshot whose banner speaks German and whose privacy
 * notice speaks Greek; the copy and the record are rolled back with the test's transaction. The font draws text
 * as UTF-16 code units, which is how the store's words are found in the bytes.
 */
#[DbIsolation(true)]
#[AppArea('adminhtml')]
class RecordDocumentTest extends TestCase
{
    private const TITLE = 'Wir verwenden Cookies';
    private const MESSAGE = 'Notwendige Cookies sorgen dafür, dass der Shop funktioniert.';
    private const NOTICE = 'Χρησιμοποιούμε μόνο τα απαραίτητα cookies.';
    /** 13 November 2026, 20:41:55 UTC */
    private const WINTER = 1794602515;

    public function testARecordWithGermanAndGreekStoreTextsIsAPdfTheLibraryReadsBack(): void
    {
        $storeId = $this->defaultStoreId();
        $hash = $this->snapshotSpeaking($storeId);
        $seeded = new SeededRecords();
        $banner = $seeded->write(null, $storeId, DecisionMethod::AcceptAll, policyHash: $hash);
        $signal = $seeded->write($banner, $storeId, DecisionMethod::PrivacySignal, policyHash: $hash);

        foreach ([$banner => self::TITLE, $signal => 'Χρησιμοποιούμε'] as $id => $word) {
            $bytes = $this->documents()->pdf($id, 'de_DE', 'Europe/Berlin');

            self::assertStringStartsWith('%PDF-', $bytes);
            self::assertGreaterThanOrEqual(1, $this->pageCount($bytes));
            self::assertStringContainsString($this->drawn($word), $bytes, 'The store\'s text is drawn as text.');
            self::assertStringNotContainsString(
                $this->drawn('Integration agent'),
                $bytes,
                'The user agent stays off the sheet.'
            );
        }
    }

    public function testAnUnknownIdHasNoDocument(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->documents()->pdf(Records::newId(), 'en_US', 'UTC');
    }

    public function testTheReadersLabelsAndTimesComeFromThePlatform(): void
    {
        $parts = self::service(DocumentPartsFactoryInterface::class);
        $labels = $parts->labels('en_US');
        $times = $parts->times('en_GB', 'Europe/Berlin');

        self::assertSame('On 13 November 2026', $labels->translate('On %1', [$times->date(self::WINTER)]));
        self::assertSame('On %2', $labels->translate('On %1', ['%2']), 'An argument is put in as written.');
        self::assertSame('13 November 2026, 21:41:55', $times->dateTime(self::WINTER));
        self::assertSame('UTC+1', $times->offset(self::WINTER));
    }

    public function testTheStoreViewIsDescribedAndADeletedOneIsNot(): void
    {
        $facts = self::service(StoreFactsInterface::class);
        $storeId = $this->defaultStoreId();

        self::assertNotNull($facts->storeName($storeId));
        self::assertSame('Default Store View', $facts->viewName($storeId));
        self::assertNotNull($facts->viewLocale($storeId));
        self::assertNull($facts->storeName(999999));
        self::assertNull($facts->viewName(999999));
        self::assertNull($facts->viewLocale(999999));
    }

    /**
     * Store a copy of the store's snapshot whose banner and notice speak German and Greek; its hash
     *
     * @param int $storeId
     * @return string
     */
    private function snapshotSpeaking(int $storeId): string
    {
        $snapshots = self::service(PolicySnapshotStoreInterface::class);
        $rows = self::service(SnapshotRowsInterface::class);
        $stored = $rows->find($storeId, $snapshots->ensure($storeId));
        self::assertNotNull($stored);
        $data = json_decode($stored['document'], true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertIsArray($data['sections'] ?? null);
        $banner = is_array($data['sections']['banner'] ?? null) ? $data['sections']['banner'] : [];
        $banner['texts'] = [
            'title' => self::TITLE,
            'message' => self::MESSAGE,
            'signalNotice' => self::NOTICE,
            'accept' => 'Alle akzeptieren',
            'reject' => 'Alle ablehnen',
            'choose' => 'Selbst auswählen',
        ];
        $data['sections']['banner'] = $banner;
        $document = self::service(CanonicalJson::class)->encode($data);
        $hash = self::service(SnapshotHash::class)->of($document);
        $rows->add($storeId, $hash, $stored['revision'], $document);

        return $hash;
    }

    /**
     * How many pages the PDF library reads back from the bytes; it takes its source by reference
     *
     * @param string $bytes
     * @return int
     */
    private function pageCount(string $bytes): int
    {
        return count(\Zend_Pdf::parse($bytes)->pages);
    }

    /**
     * The bytes the embedded font's text runs hold for a text
     *
     * @param string $text
     * @return string
     */
    private function drawn(string $text): string
    {
        return mb_convert_encoding($text, 'UTF-16BE', 'UTF-8');
    }

    private function defaultStoreId(): int
    {
        return (int) self::service(StoreManagerInterface::class)->getStore('default')->getId();
    }

    private function documents(): RecordDocumentInterface
    {
        return self::service(RecordDocumentInterface::class);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
