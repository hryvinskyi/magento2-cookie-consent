<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;
use Hryvinskyi\CookieConsent\Api\SnapshotSectionInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyFields;
use Hryvinskyi\CookieConsent\Model\Snapshot\CanonicalJson;
use Hryvinskyi\CookieConsent\Model\Snapshot\NonCanonicalValueException;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\PolicySection;
use Hryvinskyi\CookieConsent\Model\Snapshot\SectionPool;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotDocument;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyBuilderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\SnapshotContentFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\SnapshotSectionFake;
use PHPUnit\Framework\TestCase;

/**
 * The document holds every section under its code, sorted whatever the pool's order, with the hash of its bytes;
 * any failure makes the whole document unavailable
 */
class SnapshotDocumentTest extends TestCase
{
    private const STORE = 3;

    public function testSectionsAreSortedByCodeWhateverThePoolOrder(): void
    {
        $zeta = new SnapshotSectionFake('zeta', ['b' => 2, 'a' => [1, 'x']]);
        $alpha = new SnapshotSectionFake('alpha', ['flag' => true]);

        $content = $this->document([$zeta, $alpha])->forStore(self::STORE);

        self::assertSame(
            '{"sections":{"alpha":{"flag":true},"zeta":{"a":[1,"x"],"b":2}},"v":1}',
            $content->getDocument()
        );
        self::assertSame(hash('sha256', $content->getDocument()), $content->getHash());
        self::assertSame(
            $content->getDocument(),
            $this->document([$alpha, $zeta])->forStore(self::STORE)->getDocument()
        );
        self::assertSame([self::STORE, self::STORE], $zeta->builds);
    }

    public function testAPolicyHandedInFillsThePolicySectionWithTheSameBytesAndBuildsTheOthers(): void
    {
        $builder = new PolicyBuilderFake($this->policy('Statistics'));
        $other = new SnapshotSectionFake('declaration', ['trackers' => ['_ga']]);
        $document = $this->document([new PolicySection($builder, $this->fields()), $other]);

        $handedIn = $document->withPolicy(self::STORE, $this->policy('Statistics', str_repeat('e', 64)));

        self::assertSame([], $builder->builds, 'The policy handed in is not built again.');
        self::assertSame([self::STORE], $other->builds);
        self::assertSame($document->forStore(self::STORE)->getDocument(), $handedIn->getDocument());
        self::assertSame($document->forStore(self::STORE)->getHash(), $handedIn->getHash());
        self::assertNotSame(
            $handedIn->getHash(),
            $document->withPolicy(self::STORE, $this->policy('Analytics'))->getHash()
        );
    }

    public function testAPolicyHandedInIsLeftOutWhenThePoolHasNoPolicySection(): void
    {
        $content = $this->document([new SnapshotSectionFake('declaration', ['x' => 1])])
            ->withPolicy(self::STORE, $this->policy('Statistics'));

        self::assertSame('{"sections":{"declaration":{"x":1}},"v":1}', $content->getDocument());
    }

    public function testASectionThatThrowsBesideAPolicyHandedInMakesTheDocumentUnavailable(): void
    {
        $failure = new \RuntimeException('The source is down.');
        $document = $this->document([
            new PolicySection(new PolicyBuilderFake($this->policy('Statistics')), $this->fields()),
            new SnapshotSectionFake('declaration', [], $failure),
        ]);

        try {
            $document->withPolicy(self::STORE, $this->policy('Statistics'));
            self::fail('A document was built.');
        } catch (SnapshotUnavailableException $exception) {
            self::assertSame($failure, $exception->getPrevious());
        }
    }

    public function testASectionThatThrowsMakesTheDocumentUnavailable(): void
    {
        $failure = new \RuntimeException('The source is down.');
        $healthy = new SnapshotSectionFake('alpha', ['ok' => true]);

        $exception = $this->unavailable([$healthy, new SnapshotSectionFake('policy', [], $failure)]);

        self::assertSame($failure, $exception->getPrevious());
        self::assertSame(self::STORE, $exception->getStoreId());
        self::assertStringContainsString('"policy"', $exception->getMessage());
    }

    public function testContentWithoutACanonicalFormMakesTheDocumentUnavailable(): void
    {
        $exception = $this->unavailable([new SnapshotSectionFake('policy', ['share' => 0.5])]);

        self::assertInstanceOf(NonCanonicalValueException::class, $exception->getPrevious());
    }

    public function testAPoolWithoutSectionsHasNoDocument(): void
    {
        self::assertNull($this->unavailable([])->getPrevious());
    }

    /**
     * @param list<SnapshotSectionInterface> $sections
     */
    private function unavailable(array $sections): SnapshotUnavailableException
    {
        try {
            $this->document($sections)->forStore(self::STORE);
        } catch (SnapshotUnavailableException $exception) {
            return $exception;
        }

        self::fail('A document was built.');
    }

    /**
     * @param list<SnapshotSectionInterface> $sections
     */
    private function document(array $sections): SnapshotDocument
    {
        return new SnapshotDocument(
            new SectionPool(new CategoryCodeGrammar(), $sections),
            new CanonicalJson(),
            new SnapshotHash(),
            new SnapshotContentFactoryFake(),
            $this->fields()
        );
    }

    private function fields(): PolicyFields
    {
        return new PolicyFields(new PolicyFactoryFake(), new PolicyCategoryFactoryFake());
    }

    private function policy(string $statisticsName, string $hash = ''): PolicyInterface
    {
        $categories = new PolicyCategoryFactoryFake();

        return (new PolicyFactoryFake())->create(ConsentModel::OptIn, 3, 86400, [
            $categories->create('necessary', true, 'Necessary', ''),
            $categories->create('statistics', false, $statisticsName, 'Counted visits'),
        ], $hash);
    }
}
