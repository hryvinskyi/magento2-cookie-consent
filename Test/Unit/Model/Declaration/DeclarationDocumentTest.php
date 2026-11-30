<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationDocument;
use Hryvinskyi\CookieConsent\Model\Declaration\TrackerFields;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationTrackerFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A declaration written as the cached document reads back equal; anything that is not exactly such a document
 * reads as nothing
 */
class DeclarationDocumentTest extends TestCase
{
    public function testADeclarationReadsBackEqual(): void
    {
        $declaration = self::declaration();

        $document = $this->document()->write($declaration);
        self::assertIsString($document);
        $read = $this->document()->read($document);

        self::assertNotNull($read);
        self::assertSame(self::shape($declaration), self::shape($read));
    }

    public function testTheDocumentIsTheVersionedShape(): void
    {
        $document = $this->document()->write(self::declaration());
        self::assertIsString($document);

        self::assertSame(
            [
                'v' => 1,
                'categories' => [
                    [
                        'code' => 'necessary',
                        'essential' => true,
                        'name' => 'Nötig',
                        'description' => 'Always / on',
                        'trackers' => [
                            [
                                'pattern' => 'form_key',
                                'kind' => 'cookie',
                                'provider' => 'Magento',
                                'providerUrl' => 'https://magento.example/privacy',
                                'purpose' => 'Protects <forms>',
                                'retention' => '1 day',
                            ],
                        ],
                    ],
                    [
                        'code' => 'statistics',
                        'essential' => false,
                        'name' => 'Statistics',
                        'description' => '',
                        'trackers' => [],
                    ],
                ],
            ],
            json_decode($document, true)
        );
    }

    public function testTextThatIsNotUtf8IsNotWritten(): void
    {
        $categories = new DeclarationCategoryFactoryFake();
        $declaration = (new DeclarationDataFactoryFake())->create([
            $categories->create('necessary', true, "Broken \xFF", '', []),
        ]);

        self::assertNull($this->document()->write($declaration));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformed(): array
    {
        $valid = self::validData();
        $tracker = $valid['categories'][0]['trackers'][0];
        $category = $valid['categories'][0];

        return [
            'not JSON' => ['{"v":1,'],
            'not an object' => ['[1,2]'],
            'another version' => [self::encode(['v' => 2] + $valid)],
            'no version' => [self::encode(['categories' => $valid['categories']])],
            'a key added' => [self::encode($valid + ['hash' => 'x'])],
            'categories as a map' => [self::encode(['v' => 1, 'categories' => ['a' => $category]])],
            'a category key missing' => [self::encodeCategory(array_diff_key($category, ['name' => 1]))],
            'a category key added' => [self::encodeCategory($category + ['active' => true])],
            'the essential flag as a number' => [self::encodeCategory(['essential' => 1] + $category)],
            'a code outside the grammar' => [self::encodeCategory(['code' => 'Not A Code'] + $category)],
            'trackers as a map' => [self::encodeCategory(['trackers' => ['x' => $tracker]] + $category)],
            'a tracker key missing' => [self::encodeTracker(array_diff_key($tracker, ['retention' => 1]))],
            'a tracker key added' => [self::encodeTracker($tracker + ['category' => 'necessary'])],
            'an unknown storage kind' => [self::encodeTracker(['kind' => 'flash'] + $tracker)],
            'a purpose as a number' => [self::encodeTracker(['purpose' => 5] + $tracker)],
            'a tracker that is a string' => [self::encodeCategory(['trackers' => ['form_key']] + $category)],
            'two categories with one code' => [
                self::encode(['v' => 1, 'categories' => [$category, $category]]),
            ],
            'too deep' => [self::encodeTracker(['purpose' => ['nested' => 'x']] + $tracker)],
        ];
    }

    #[DataProvider('malformed')]
    public function testAnythingThatIsNotExactlyADocumentReadsAsNothing(string $document): void
    {
        self::assertNull($this->document()->read($document));
    }

    public function testTheValidDataTheCasesAreMadeOfReadsBack(): void
    {
        self::assertNotNull($this->document()->read(self::encode(self::validData())));
    }

    private function document(): DeclarationDocument
    {
        return new DeclarationDocument(
            new TrackerFields(new DeclarationTrackerFactoryFake()),
            new DeclarationCategoryFactoryFake(),
            new DeclarationDataFactoryFake()
        );
    }

    private static function declaration(): DeclarationDataInterface
    {
        $categories = new DeclarationCategoryFactoryFake();

        return (new DeclarationDataFactoryFake())->create([
            $categories->create('necessary', true, 'Nötig', 'Always / on', [
                (new DeclarationTrackerFactoryFake())->create(
                    'form_key',
                    StorageKind::Cookie,
                    'Magento',
                    'https://magento.example/privacy',
                    'Protects <forms>',
                    '1 day'
                ),
            ]),
            $categories->create('statistics', false, 'Statistics', '', []),
        ]);
    }

    /**
     * @return array{v: int, categories: list<array{code: string, essential: bool, name: string,
     *     description: string, trackers: list<array<string, string>>}>}
     */
    private static function validData(): array
    {
        return [
            'v' => 1,
            'categories' => [
                [
                    'code' => 'necessary',
                    'essential' => true,
                    'name' => 'Necessary',
                    'description' => '',
                    'trackers' => [
                        [
                            'pattern' => 'form_key',
                            'kind' => 'cookie',
                            'provider' => 'Magento',
                            'providerUrl' => '',
                            'purpose' => 'Protects forms',
                            'retention' => '1 day',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<mixed> $category
     */
    private static function encodeCategory(array $category): string
    {
        return self::encode(['v' => 1, 'categories' => [$category]]);
    }

    /**
     * @param array<mixed> $tracker
     */
    private static function encodeTracker(array $tracker): string
    {
        $category = self::validData()['categories'][0];
        $category['trackers'] = [$tracker];

        return self::encodeCategory($category);
    }

    /**
     * @param array<mixed> $data
     */
    private static function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<array{0: string, 1: bool, 2: string, 3: string, 4: list<list<string>>}>
     */
    private static function shape(DeclarationDataInterface $declaration): array
    {
        $shape = [];
        foreach ($declaration->getCategories() as $category) {
            $shape[] = [
                $category->getCode(),
                $category->isEssential(),
                $category->getName(),
                $category->getDescription(),
                array_map(
                    static fn (DeclarationTrackerInterface $tracker): array => [
                        $tracker->getPattern(),
                        $tracker->getStorageKind()->value,
                        $tracker->getProvider(),
                        $tracker->getProviderUrl(),
                        $tracker->getPurpose(),
                        $tracker->getRetention(),
                    ],
                    $category->getTrackers()
                ),
            ];
        }

        return $shape;
    }
}
