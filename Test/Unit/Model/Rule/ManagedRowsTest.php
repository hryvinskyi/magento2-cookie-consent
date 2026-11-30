<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Model\Data\TagManagement;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRows;
use Hryvinskyi\CookieConsent\Model\Rule\TagManagementSources;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TagManagementSourceFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * A row is managed by the first module, in pool order, that loads tags from a host one of its addresses covers, as
 * the storefront's rule matching reads the address
 */
class ManagedRowsTest extends TestCase
{
    private const STORE = 1;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->logger = new LoggerFake();
    }

    public function testARowWhoseAddressCoversAManagedHostIsManaged(): void
    {
        $tags = new TagManagement(['www.example-tags.net'], 'Tag loader', 'The tag loader passes the choice on.');
        $rows = $this->managedRows(['loader' => new TagManagementSourceFake([self::STORE => $tags])]);

        self::assertSame($tags, $rows->managementFor(['www.example-tags.net'], self::STORE));
        self::assertSame($tags, $rows->managementFor(['ads.example.com', '*.example-tags.net'], self::STORE));
    }

    public function testARowWhoseAddressesCoverNoManagedHostIsNotManaged(): void
    {
        $rows = $this->managedRows([
            'loader' => new TagManagementSourceFake([
                self::STORE => new TagManagement(['www.example-tags.net'], 'Tag loader'),
            ]),
        ]);

        self::assertNull($rows->managementFor(['ads.example.com', 'example-tags.net'], self::STORE));
        self::assertNull($rows->managementFor(['www.example-tags.net/gtm.js'], self::STORE));
        self::assertNull($rows->managementFor([], self::STORE));
    }

    public function testOnAStoreViewWithoutTagsNothingIsManaged(): void
    {
        $rows = $this->managedRows([
            'loader' => new TagManagementSourceFake([2 => new TagManagement(['www.example-tags.net'], 'Tag loader')]),
        ]);

        self::assertNull($rows->managementFor(['www.example-tags.net'], self::STORE));
    }

    public function testAnInlineScriptFragmentIsSkipped(): void
    {
        $tags = new TagManagement(['www.example-tags.net'], 'Tag loader');
        $rows = $this->managedRows(['loader' => new TagManagementSourceFake([self::STORE => $tags])]);

        self::assertNull($rows->managementFor(['window.tagQueue=[];', 'tagQueue.push('], self::STORE));
        self::assertSame($tags, $rows->managementFor(['tagQueue.push(', 'www.example-tags.net'], self::STORE));
    }

    public function testTheFirstManagementInPoolOrderWins(): void
    {
        $first = new TagManagement(['cdn.example-tags.net', 'www.example-tags.net'], 'First loader');
        $second = new TagManagement(['www.example-tags.net'], 'Second loader');
        $rows = $this->managedRows([
            'unrelated' => new TagManagementSourceFake([
                self::STORE => new TagManagement(['other.example'], 'Unrelated loader'),
            ]),
            'first' => new TagManagementSourceFake([self::STORE => $first]),
            'second' => new TagManagementSourceFake([self::STORE => $second]),
        ]);

        self::assertSame($first, $rows->managementFor(['www.example-tags.net'], self::STORE));
    }

    public function testASourceThatThrowsIsLeftOutAndLogged(): void
    {
        $tags = new TagManagement(['www.example-tags.net'], 'Tag loader');
        $rows = $this->managedRows([
            'broken' => new TagManagementSourceFake([], new \RuntimeException('The configuration cannot be read.')),
            'not a source' => new \stdClass(),
            'loader' => new TagManagementSourceFake([self::STORE => $tags]),
        ]);

        self::assertSame($tags, $rows->managementFor(['www.example-tags.net'], self::STORE));
        self::assertCount(2, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
        self::assertSame('broken', $this->logger->records[0]['context']['source']);
        self::assertSame('not a source', $this->logger->records[1]['context']['source']);
    }

    /**
     * @param array<string, mixed> $sources
     */
    private function managedRows(array $sources): ManagedRows
    {
        return new ManagedRows(new TagManagementSources($this->logger, $sources), new RulePatternFactoryFake());
    }
}
