<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Data;

use Hryvinskyi\CookieConsent\Model\Data\TagManagement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A tag management is whole from the start: host names, lower-cased, each once, at least one, and a label
 */
class TagManagementTest extends TestCase
{
    public function testHostsAreLowerCasedAndKeptOnceInTheirOrder(): void
    {
        $management = new TagManagement(
            ['WWW.Example-Tags.net', 'cdn.example-tags.net', 'www.example-tags.net'],
            'Tag loader',
            'The tag loader passes the choice on.'
        );

        self::assertSame(['www.example-tags.net', 'cdn.example-tags.net'], $management->getHosts());
        self::assertSame('Tag loader', $management->getManagedBy());
        self::assertSame('The tag loader passes the choice on.', $management->getNote());
    }

    public function testTheNoteMayBeEmpty(): void
    {
        self::assertSame('', (new TagManagement(['tags.example'], 'Tag loader'))->getNote());
    }

    /**
     * @param array<mixed> $hosts
     */
    #[DataProvider('refused')]
    public function testWhatIsNotWholeIsRefused(array $hosts, string $managedBy): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TagManagement($hosts, $managedBy);
    }

    /**
     * @return array<string, array{0: array<mixed>, 1: string}>
     */
    public static function refused(): array
    {
        return [
            'no host' => [[], 'Tag loader'],
            'an address, not a host' => [['https://www.example-tags.net/'], 'Tag loader'],
            'a host with a path' => [['www.example-tags.net/gtm.js'], 'Tag loader'],
            'a host with a port' => [['www.example-tags.net:443'], 'Tag loader'],
            'a wildcard' => [['*.example-tags.net'], 'Tag loader'],
            'a space' => [['www.example tags.net'], 'Tag loader'],
            'an empty label of the host' => [['www..example-tags.net'], 'Tag loader'],
            'a label starting with a hyphen' => [['-tags.example'], 'Tag loader'],
            'a label of 64 characters' => [[str_repeat('a', 64) . '.example'], 'Tag loader'],
            'an empty host' => [[''], 'Tag loader'],
            'a host that is not a string' => [[42], 'Tag loader'],
            'an empty label' => [['www.example-tags.net'], ''],
        ];
    }
}
