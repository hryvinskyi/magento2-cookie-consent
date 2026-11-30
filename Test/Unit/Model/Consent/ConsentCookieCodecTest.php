<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Consent;

use Hryvinskyi\CookieConsent\Model\Consent\ConsentCookieCodec;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentStateFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The cookie value, version 1, against the shared codec vectors
 */
class ConsentCookieCodecTest extends TestCase
{
    /**
     * @var ConsentStateFactoryFake
     */
    private ConsentStateFactoryFake $states;

    /**
     * @var ConsentCookieCodec
     */
    private ConsentCookieCodec $codec;

    protected function setUp(): void
    {
        $this->states = new ConsentStateFactoryFake();
        $this->codec = new ConsentCookieCodec($this->states);
    }

    /**
     * @param string $value
     * @param array<mixed> $state
     */
    #[DataProvider('validValues')]
    public function testAValidValueDecodesToItsState(string $value, array $state): void
    {
        $decoded = $this->codec->decode($value);

        self::assertTrue($decoded->isDecided());
        self::assertSame(Vectors::string($state, 'id'), $decoded->getId());
        self::assertSame(Vectors::int($state, 'revision'), $decoded->getRevision());
        self::assertSame(Vectors::int($state, 'decidedAt'), $decoded->getDecidedAt());
        self::assertSame(Vectors::string($state, 'method'), $decoded->getMethod()?->value);
        self::assertSame(Vectors::strings($state, 'codes'), $decoded->getGrantedCodes());
    }

    /**
     * @param string $value
     * @param array<mixed> $state
     */
    #[DataProvider('validValues')]
    public function testAStateEncodesToItsValue(string $value, array $state): void
    {
        self::assertSame($value, $this->codec->encode(Vectors::state($state, $this->states)));
    }

    /**
     * @param string $value
     * @param array<mixed> $state
     */
    #[DataProvider('validValues')]
    public function testDecodingAnEncodedStateYieldsAnEqualState(string $value, array $state): void
    {
        $original = Vectors::state($state, $this->states);

        self::assertEquals($original, $this->codec->decode($this->codec->encode($original)));
    }

    #[DataProvider('invalidValues')]
    public function testAnInvalidValueIsUndecided(string $value): void
    {
        $decoded = $this->codec->decode($value);

        self::assertFalse($decoded->isDecided());
        self::assertNull($decoded->getId());
        self::assertNull($decoded->getRevision());
        self::assertNull($decoded->getDecidedAt());
        self::assertNull($decoded->getMethod());
        self::assertSame([], $decoded->getGrantedCodes());
    }

    public function testNoCookieIsUndecided(): void
    {
        self::assertFalse($this->codec->decode(null)->isDecided());
    }

    public function testAValueLongerThanAnyStateIsUndecidedBeforeItIsSplit(): void
    {
        $value = '1.3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90.7.1794528000.custom.' . str_repeat('a', 1200);

        self::assertFalse($this->codec->decode($value)->isDecided());
    }

    public function testAnUndecidedStateEncodesToAnEmptyValue(): void
    {
        self::assertSame('', $this->codec->encode($this->states->undecided()));
    }

    public function testAnUndecidedStateSurvivesTheRoundTrip(): void
    {
        $undecided = $this->states->undecided();

        self::assertEquals($undecided, $this->codec->decode($this->codec->encode($undecided)));
    }

    public function testTheVectorsCoverEnoughValues(): void
    {
        $vectors = Vectors::load('cookie-codec');

        self::assertGreaterThanOrEqual(6, count(Vectors::records($vectors, 'valid')));
        self::assertGreaterThanOrEqual(25, count(Vectors::strings($vectors, 'invalid')));
    }

    /**
     * @return array<string, array{0: string, 1: array<mixed>}>
     */
    public static function validValues(): array
    {
        $cases = [];
        foreach (Vectors::records(Vectors::load('cookie-codec'), 'valid') as $index => $case) {
            $cases['valid #' . $index] = [
                Vectors::string($case, 'value'),
                Vectors::map($case['state'] ?? null, 'state'),
            ];
        }

        return $cases;
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidValues(): array
    {
        $cases = [];
        foreach (Vectors::strings(Vectors::load('cookie-codec'), 'invalid') as $index => $value) {
            $cases['invalid #' . $index] = [$value];
        }

        return $cases;
    }
}
