<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Document\DecisionWording;
use Hryvinskyi\CookieConsent\Model\Document\RecordDocument;
use Hryvinskyi\CookieConsent\Model\Document\RecordSheet;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\DocumentPartsFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\PdfWriterFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\RecordDetailsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\SheetLineFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake\StoreFactsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake\RecordDetailFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * Making a record's document: the reader's locale and zone handed on, a writer of its own per document that starts
 * on a page and draws the sheet in order, and an unknown id refused before anything is drawn
 */
class RecordDocumentTest extends TestCase
{
    /**
     * @var DocumentPartsFactoryFake
     */
    private DocumentPartsFactoryFake $parts;

    /**
     * @var PdfWriterFactoryFake
     */
    private PdfWriterFactoryFake $writers;

    protected function setUp(): void
    {
        $this->parts = new DocumentPartsFactoryFake();
        $this->writers = new PdfWriterFactoryFake();
    }

    public function testTheSheetIsDrawnOnAWriterOfItsOwnAndItsBytesReturned(): void
    {
        $bytes = $this->document()->pdf(strtoupper(Ids::of(1)), 'de_DE', 'Europe/Berlin');

        self::assertSame('%PDF-recorded', $bytes);
        self::assertSame(['labels:de_DE', 'times:de_DE|Europe/Berlin'], $this->parts->readers);
        self::assertCount(1, $this->writers->writers);
        $calls = $this->writers->writers[0]->calls;
        self::assertSame('page', $calls[0]);
        self::assertSame('heading:Consent record', $calls[1]);
        self::assertSame('finish', $calls[count($calls) - 1]);
    }

    public function testEachDocumentHasItsOwnWriter(): void
    {
        $document = $this->document();

        $document->pdf(Ids::of(1), 'en_GB', 'UTC');
        $document->pdf(Ids::of(1), 'en_GB', 'UTC');

        self::assertCount(2, $this->writers->writers);
        self::assertNotSame($this->writers->writers[0], $this->writers->writers[1]);
    }

    public function testAnUnknownIdIsRefusedBeforeAnythingIsDrawn(): void
    {
        try {
            $this->document()->pdf(Ids::of(2), 'en_GB', 'UTC');
            self::fail('An unknown id has no document.');
        } catch (NoSuchEntityException) {
            self::assertSame([], $this->writers->writers);
        }
    }

    private function document(): RecordDocument
    {
        $details = new RecordDetailFactoryFake();
        $record = (new ConsentRecordFactoryFake())->create(
            Ids::of(1),
            1,
            str_repeat('a', 64),
            4,
            DecisionMethod::AcceptAll,
            ['necessary'],
            1794602515,
            1794602517,
            '',
            null,
            null,
            false,
            '/',
            DecisionSource::Banner
        );
        $detail = $details->detail(
            $record,
            true,
            [$details->category('necessary', 'Necessary', 'Needed.', true, true)],
            null,
            AskAgain::At,
            1826138515,
            1857760917,
            $details->shown(true, false, 'We use cookies', 'Message', ['A', 'R', 'C'], false, 0, 0),
            [$record]
        );

        return new RecordDocument(
            new RecordDetailsFake($detail),
            new RecordSheet(new SheetLineFactoryFake(), new DecisionWording(), new StoreFactsFake(), new ClockFake(1)),
            $this->parts,
            $this->writers
        );
    }
}
