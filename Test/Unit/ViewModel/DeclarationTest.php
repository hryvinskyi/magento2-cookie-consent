<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationReaderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationTrackerFactoryFake;
use Hryvinskyi\CookieConsent\ViewModel\Declaration;
use Magento\Framework\Escaper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The view model hands over the current store's declaration, links a provider only to an https address, and words
 * each storage kind
 */
class DeclarationTest extends TestCase
{
    public function testTheCategoriesAreTheCurrentStoresDeclaration(): void
    {
        $category = (new DeclarationCategoryFactoryFake())->create('necessary', true, 'Necessary', '', []);
        $reader = new DeclarationReaderFake((new DeclarationDataFactoryFake())->create([$category]));

        $categories = (new Declaration($reader, new RequestFake(7), new Escaper()))->categories();

        self::assertSame([$category], $categories);
        self::assertSame([7], $reader->asked);
    }

    public function testTheTemplateGetsTheEscaperItWasGiven(): void
    {
        $escaper = new Escaper();
        $viewModel = new Declaration(
            new DeclarationReaderFake((new DeclarationDataFactoryFake())->create([])),
            new RequestFake(1),
            $escaper
        );

        self::assertSame($escaper, $viewModel->escaper());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function addresses(): array
    {
        return [
            'an https address' => ['https://shop.example/privacy?a=1&b=2', 'https://shop.example/privacy?a=1&b=2'],
            'upper-case scheme' => ['HTTPS://shop.example/privacy', 'HTTPS://shop.example/privacy'],
            'plain http' => ['http://shop.example/privacy', ''],
            'a script address' => ['javascript:alert(1)', ''],
            'a data address' => ['data:text/html,<b>x</b>', ''],
            'protocol-relative' => ['//shop.example/privacy', ''],
            'no host' => ['https:///privacy', ''],
            'a relative path' => ['/privacy', ''],
            'empty' => ['', ''],
        ];
    }

    #[DataProvider('addresses')]
    public function testAProviderIsLinkedOnlyToAnHttpsAddress(string $address, string $link): void
    {
        self::assertSame($link, $this->viewModel()->providerLink($this->tracker('Shop', $address)));
    }

    public function testTheProviderCellShowsTheNameElseTheLinksAddressElseNothing(): void
    {
        $viewModel = $this->viewModel();

        self::assertSame('Shop', $viewModel->providerText($this->tracker('Shop', 'https://shop.example')));
        self::assertSame(
            'https://shop.example',
            $viewModel->providerText($this->tracker('', 'https://shop.example'))
        );
        self::assertSame('', $viewModel->providerText($this->tracker('', 'javascript:alert(1)')));
    }

    public function testEveryStorageKindIsWorded(): void
    {
        $labels = [];
        foreach (StorageKind::cases() as $kind) {
            $labels[$kind->value] = $this->viewModel()->storageLabel(
                (new DeclarationTrackerFactoryFake())->create('_x', $kind, '', '', '', '')
            );
        }

        self::assertSame(
            [
                'cookie' => 'Cookie',
                'local_storage' => 'Local storage',
                'session_storage' => 'Session storage',
                'indexed_db' => 'Browser database',
                'pixel' => 'Tracking pixel',
            ],
            $labels
        );
    }

    private function viewModel(): Declaration
    {
        return new Declaration(
            new DeclarationReaderFake((new DeclarationDataFactoryFake())->create([])),
            new RequestFake(1),
            new Escaper()
        );
    }

    private function tracker(string $provider, string $address): DeclarationTrackerInterface
    {
        return (new DeclarationTrackerFactoryFake())->create('_x', StorageKind::Cookie, $provider, $address, '', '');
    }
}
