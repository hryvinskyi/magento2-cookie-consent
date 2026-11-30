<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationRequest;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A write's body is read field by field; a field of the wrong shape answers as a bad body, and a store view without a
 * storefront as an unknown store
 */
class DeclarationRequestTest extends TestCase
{
    public function testReadsEveryFieldOfAWellFormedBody(): void
    {
        $body = [
            'store' => 2,
            'code' => 'marketing',
            'name' => 'Werbung',
            'offered' => false,
            'codes' => ['necessary', 'marketing'],
        ];

        self::assertSame(2, $this->request()->store($body));
        self::assertSame('marketing', $this->request()->code($body));
        self::assertSame('Werbung', $this->request()->text($body, 'name'));
        self::assertFalse($this->request()->offered($body));
        self::assertSame(['necessary', 'marketing'], $this->request()->codes($body));
    }

    public function testTheDefaultTextsAreAlwaysAScope(): void
    {
        self::assertSame(0, (new DeclarationRequest(new StorefrontStoresFake([])))->store(['store' => 0]));
    }

    public function testAStoreViewWithoutAStorefrontIsAnUnknownStore(): void
    {
        $this->assertRefused(DeclarationRequest::UNKNOWN_STORE, fn () => $this->request()->store(['store' => 9]));
    }

    /**
     * @return array<string, array{0: callable(DeclarationRequest): mixed}>
     */
    public static function malformed(): array
    {
        return [
            'store as text' => [static fn (DeclarationRequest $request): int => $request->store(['store' => '2'])],
            'no store' => [static fn (DeclarationRequest $request): int => $request->store([])],
            'empty code' => [static fn (DeclarationRequest $request): string => $request->code(['code' => ''])],
            'name as a number' => [
                static fn (DeclarationRequest $request): string => $request->text(['name' => 5], 'name'),
            ],
            'offered as text' => [
                static fn (DeclarationRequest $request): bool => $request->offered(['offered' => 'yes']),
            ],
            'codes as a map' => [
                static fn (DeclarationRequest $request): array => $request->codes(['codes' => ['a' => 'necessary']]),
            ],
            'a code as a number' => [
                static fn (DeclarationRequest $request): array => $request->codes(['codes' => ['necessary', 3]]),
            ],
        ];
    }

    /**
     * @param callable(DeclarationRequest): mixed $read
     */
    #[DataProvider('malformed')]
    public function testAFieldOfTheWrongShapeIsABadBody(callable $read): void
    {
        $this->assertRefused(InvalidWizardRequestException::REASON_BODY, fn () => $read($this->request()));
    }

    private function assertRefused(string $reason, callable $read): void
    {
        try {
            $read();
            self::fail('The body was read.');
        } catch (InvalidWizardRequestException $refusal) {
            self::assertSame($reason, $refusal->getReason());
        }
    }

    private function request(): DeclarationRequest
    {
        return new DeclarationRequest(new StorefrontStoresFake([1, 2]));
    }
}
