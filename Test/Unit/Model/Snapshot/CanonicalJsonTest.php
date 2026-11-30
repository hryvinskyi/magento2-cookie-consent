<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Snapshot;

use Hryvinskyi\CookieConsent\Model\Snapshot\CanonicalJson;
use Hryvinskyi\CookieConsent\Model\Snapshot\NonCanonicalValueException;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The same data always gives the same bytes; data without a single spelling is refused
 */
class CanonicalJsonTest extends TestCase
{
    public function testKeysAreSortedAtEveryDepth(): void
    {
        self::assertSame(
            '{"a":{"c":"x","d":true,"e":{"f":1,"g":2}},"b":1}',
            $this->json()->encode(['b' => 1, 'a' => ['e' => ['g' => 2, 'f' => 1], 'd' => true, 'c' => 'x']])
        );
    }

    public function testKeysAreSortedByByteOrder(): void
    {
        self::assertSame(
            '{"Z":3,"_":4,"a":2,"aa":5,"é":1}',
            $this->json()->encode(['é' => 1, 'aa' => 5, 'a' => 2, 'Z' => 3, '_' => 4])
        );
    }

    public function testListsKeepTheirOrder(): void
    {
        self::assertSame(
            '{"l":[3,1,2],"m":[{"b":1,"c":2},{"a":3}]}',
            $this->json()->encode(['m' => [['c' => 2, 'b' => 1], ['a' => 3]], 'l' => [3, 1, 2]])
        );
    }

    public function testAnEmptyArrayIsAList(): void
    {
        self::assertSame('{"e":[]}', $this->json()->encode(['e' => []]));
        self::assertSame('[]', $this->json()->encode([]));
    }

    public function testSlashesNonAsciiAndLineSeparatorsAreWrittenAsTheyAre(): void
    {
        $text = "a/b ü € 😀 \u{2028}\u{2029}";

        self::assertSame('{"t":"' . $text . '"}', $this->json()->encode(['t' => $text]));
    }

    public function testOnlyQuotesBackslashesAndControlCharactersAreEscaped(): void
    {
        self::assertSame(
            '["\"\\\\\b\t\n\f\r\u0001\u001f' . "\x7f" . '<>&\'"]',
            $this->json()->encode(["\"\\\x08\t\n\x0c\r\x01\x1f\x7f<>&'"])
        );
    }

    public function testTheSameDataInAnotherInsertionOrderGivesTheSameBytes(): void
    {
        $first = [
            'sections' => [
                'policy' => ['model' => 'opt_in', 'revision' => 2, 'categories' => [['code' => 'a', 'name' => 'A']]],
                'declaration' => ['x' => true],
            ],
            'v' => 1,
        ];
        $second = [
            'v' => 1,
            'sections' => [
                'declaration' => ['x' => true],
                'policy' => ['categories' => [['name' => 'A', 'code' => 'a']], 'revision' => 2, 'model' => 'opt_in'],
            ],
        ];

        self::assertSame($this->json()->encode($first), $this->json()->encode($second));
    }

    public function testAFixedInputHasAFixedHash(): void
    {
        $document = $this->json()->encode([
            'v' => 1,
            'sections' => [
                'policy' => [
                    'model' => 'opt_in',
                    'revision' => 7,
                    'lifetime' => 31536000,
                    'categories' => [
                        [
                            'code' => 'necessary',
                            'essential' => true,
                            'name' => 'Nötig',
                            'description' => 'Always / on',
                        ],
                        ['code' => 'statistics', 'essential' => false, 'name' => 'Statistics', 'description' => ''],
                    ],
                ],
            ],
        ]);

        self::assertSame(
            '{"sections":{"policy":{"categories":[{"code":"necessary","description":"Always / on","essential":true,'
            . '"name":"Nötig"},{"code":"statistics","description":"","essential":false,"name":"Statistics"}],'
            . '"lifetime":31536000,"model":"opt_in","revision":7}},"v":1}',
            $document
        );
        self::assertSame(
            '05960fc1c0713d47cd23ec37ad0ecbeda25d551bb4e34c93c2da14b3a6f4031f',
            (new SnapshotHash())->of($document)
        );
    }

    /**
     * @param array<mixed> $data
     */
    #[DataProvider('refused')]
    public function testDataWithoutASingleSpellingIsRefused(array $data, string $where): void
    {
        try {
            $this->json()->encode($data);
        } catch (NonCanonicalValueException $e) {
            self::assertStringContainsString($where, $e->getMessage());

            return;
        }

        self::fail('The data was written.');
    }

    /**
     * @return array<string, array{0: array<mixed>, 1: string}>
     */
    public static function refused(): array
    {
        return [
            'a float' => [['a' => ['b' => 1.5]], '$.a.b'],
            'a float without a fraction' => [['a' => 1.0], '$.a'],
            'a null' => [['a' => [1, null]], '$.a[1]'],
            'a string that is not UTF-8' => [['a' => "broken \xFF"], '$.a'],
            'a key that is not UTF-8' => [["k\xFF" => 1], '$'],
            'a key that is not a string in an object' => [['a' => [0 => 'x', 'y' => 'z']], '$.a'],
            'a list with a gap' => [['a' => [1 => 'x']], '$.a'],
            'an object' => [['a' => new \stdClass()], '$.a'],
        ];
    }

    private function json(): CanonicalJson
    {
        return new CanonicalJson();
    }
}
