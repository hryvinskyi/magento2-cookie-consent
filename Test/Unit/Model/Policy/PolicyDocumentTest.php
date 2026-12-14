<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Policy;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyDocument;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyFields;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A policy written as the cached document reads back equal, its hash included; anything that is not exactly such a
 * document reads as nothing
 */
class PolicyDocumentTest extends TestCase
{
    private const HASH = '05960fc1c0713d47cd23ec37ad0ecbeda25d551bb4e34c93c2da14b3a6f4031f';

    public function testAPolicyReadsBackEqual(): void
    {
        $policy = $this->policy(ConsentModel::OptOut, 7, 86400);

        $document = $this->document()->write($policy);
        self::assertIsString($document);
        $read = $this->document()->read($document);

        self::assertNotNull($read);
        self::assertSame($this->shape($policy), $this->shape($read));
        self::assertSame(self::HASH, $read->getHash());
    }

    public function testAPolicyGrantingACategoryBeforeADecisionReadsBackGrantingIt(): void
    {
        $categories = new PolicyCategoryFactoryFake();
        $policy = (new PolicyFactoryFake())->create(ConsentModel::OptIn, 7, 86400, [
            $categories->create('necessary', true, 'Necessary', ''),
            $categories->create('statistics', false, 'Statistics', ''),
        ], self::HASH, ['statistics']);

        $document = $this->document()->write($policy);
        self::assertIsString($document);

        self::assertSame(['statistics'], $this->document()->read($document)?->getGrantedBeforeDecision());
    }

    public function testAPolicyWithoutAHashIsNotWritten(): void
    {
        self::assertNull($this->document()->write($this->policy(ConsentModel::OptIn, 1, 60, '')));
    }

    public function testTheDocumentIsTheVersionedShape(): void
    {
        $document = $this->document()->write($this->policy(ConsentModel::OptIn, 1, 31536000));
        self::assertIsString($document);

        self::assertSame(
            [
                'v' => 2,
                'hash' => self::HASH,
                'model' => 'opt_in',
                'revision' => 1,
                'lifetime' => 31536000,
                'categories' => [
                    ['code' => 'necessary', 'essential' => true, 'name' => 'Nötig', 'description' => 'Always / on'],
                    ['code' => 'statistics', 'essential' => false, 'name' => 'Statistics', 'description' => ''],
                ],
            ],
            json_decode($document, true)
        );
    }

    public function testTextThatIsNotUtf8IsNotWritten(): void
    {
        $categories = new PolicyCategoryFactoryFake();
        $policy = (new PolicyFactoryFake())->create(
            ConsentModel::OptIn,
            1,
            60,
            [$categories->create('necessary', true, "Broken \xFF", '')],
            self::HASH
        );

        self::assertNull($this->document()->write($policy));
    }

    #[DataProvider('malformed')]
    public function testAMalformedDocumentReadsAsNothing(string $document): void
    {
        self::assertNull($this->document()->read($document));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformed(): array
    {
        $valid = self::valid();
        $category = ['code' => 'necessary', 'essential' => true, 'name' => 'Necessary', 'description' => ''];
        $granting = ['categories' => [
            $category,
            ['code' => 'statistics', 'essential' => false, 'name' => 'Statistics', 'description' => ''],
        ]] + $valid;

        return [
            'not JSON' => ['{"v":1,'],
            'a string' => ['"policy"'],
            'a number' => ['1'],
            'null' => ['null'],
            'an empty list' => ['[]'],
            'another version' => [self::json(['v' => 3] + $valid)],
            'the version as text' => [self::json(['v' => '2'] + $valid)],
            'the previous version, without a hash' => [
                self::json(['v' => 1] + array_diff_key($valid, ['hash' => true])),
            ],
            'no hash' => [self::json(array_diff_key($valid, ['hash' => true]))],
            'a hash in upper case' => [self::json(['hash' => strtoupper(self::HASH)] + $valid)],
            'a hash too short' => [self::json(['hash' => substr(self::HASH, 1)] + $valid)],
            'a hash that is not text' => [self::json(['hash' => 5] + $valid)],
            'a missing key' => [self::json(array_diff_key($valid, ['lifetime' => true]))],
            'a key too many' => [self::json($valid + ['store' => 1])],
            'an unknown model' => [self::json(['model' => 'opt_maybe'] + $valid)],
            'the revision as text' => [self::json(['revision' => '3'] + $valid)],
            'the lifetime as a fraction' => [self::json(['lifetime' => 1.5] + $valid)],
            'categories that are not a list' => [self::json(['categories' => ['a' => $category]] + $valid)],
            'a category that is not an object' => [self::json(['categories' => ['necessary']] + $valid)],
            'a category without a code' => [
                self::json(['categories' => [array_diff_key($category, ['code' => true])]] + $valid),
            ],
            'a category with a key too many' => [
                self::json(['categories' => [$category + ['active' => true]]] + $valid),
            ],
            'an essential flag that is not a boolean' => [
                self::json(['categories' => [['essential' => 1] + $category]] + $valid),
            ],
            'a name that is not text' => [self::json(['categories' => [['name' => 5] + $category]] + $valid)],
            'a code outside the grammar' => [
                self::json(['categories' => [['code' => 'Necessary!'] + $category]] + $valid),
            ],
            'no essential category' => [
                self::json(['categories' => [['essential' => false] + $category]] + $valid),
            ],
            'a revision of zero' => [self::json(['revision' => 0] + $valid)],
            'a granted list that is not a list' => [self::json(['granted_before_decision' => 'statistics'] + $granting)],
            'an empty granted list' => [self::json(['granted_before_decision' => []] + $granting)],
            'a granted code repeated' => [
                self::json(['granted_before_decision' => ['statistics', 'statistics']] + $granting),
            ],
            'a granted code that is not text' => [self::json(['granted_before_decision' => [5]] + $granting)],
            'a granted code the policy does not hold' => [
                self::json(['granted_before_decision' => ['marketing']] + $granting),
            ],
            'the essential category granted' => [self::json(['granted_before_decision' => ['necessary']] + $granting)],
            'nested too deep' => [self::json(['categories' => [['name' => ['deep' => ['x']]] + $category]] + $valid)],
        ];
    }

    public function testTheValidFixtureOfTheMalformedCasesReads(): void
    {
        self::assertNotNull($this->document()->read(self::json(self::valid())));
        self::assertNotNull($this->document()->read(self::json([
            'categories' => [
                ['code' => 'necessary', 'essential' => true, 'name' => 'Necessary', 'description' => ''],
                ['code' => 'statistics', 'essential' => false, 'name' => 'Statistics', 'description' => ''],
            ],
            'granted_before_decision' => ['statistics'],
        ] + self::valid())));
    }

    /**
     * @return array<string, mixed>
     */
    private static function valid(): array
    {
        return [
            'v' => 2,
            'hash' => self::HASH,
            'model' => 'opt_in',
            'revision' => 3,
            'lifetime' => 86400,
            'categories' => [
                ['code' => 'necessary', 'essential' => true, 'name' => 'Necessary', 'description' => ''],
            ],
        ];
    }

    /**
     * @param array<mixed> $data
     */
    private static function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    private function policy(
        ConsentModel $model,
        int $revision,
        int $lifetime,
        string $hash = self::HASH
    ): PolicyInterface {
        $categories = new PolicyCategoryFactoryFake();

        return (new PolicyFactoryFake())->create($model, $revision, $lifetime, [
            $categories->create('necessary', true, 'Nötig', 'Always / on'),
            $categories->create('statistics', false, 'Statistics', ''),
        ], $hash);
    }

    /**
     * @return array{0: string, 1: int, 2: int, 3: list<array{0: string, 1: bool, 2: string, 3: string}>}
     */
    private function shape(PolicyInterface $policy): array
    {
        return [
            $policy->getModel()->value,
            $policy->getRevision(),
            $policy->getLifetime(),
            array_map(
                static fn (PolicyCategoryInterface $category): array => [
                    $category->getCode(),
                    $category->isEssential(),
                    $category->getName(),
                    $category->getDescription(),
                ],
                $policy->getCategories()
            ),
        ];
    }

    private function document(): PolicyDocument
    {
        return new PolicyDocument(
            new PolicyFields(new PolicyFactoryFake(), new PolicyCategoryFactoryFake()),
            new SnapshotHash()
        );
    }
}
