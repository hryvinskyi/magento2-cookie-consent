<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Declaration;

use Hryvinskyi\CookieConsent\Api\CategoryEditingInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Declaration's categories read through the real admin: the default texts, a store view's own texts with what
 * each field falls back to, and the refusal of a store view without a storefront
 *
 * The parent class adds the access tests for the Declaration's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class DeclarationCategoriesTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const CATEGORIES = 'backend/cookieconsent/declaration/categories';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::declaration';

    /**
     * @var string
     */
    protected $uri = self::CATEGORIES;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testListsTheDefaultTextsAndAStoreViewsOwnTexts(): void
    {
        $editing = $this->testObjectManager()->get(CategoryEditingInterface::class);
        self::assertInstanceOf(CategoryEditingInterface::class, $editing);
        $code = $editing->add('Partners', 'Our partners.')->getCode();
        $editing->setTexts($code, $this->storeViewId(), 'Partner', '');

        $default = $this->rowsByCode($this->read(self::CATEGORIES, ['store' => '']));
        self::assertSame(['name' => 'Partners', 'description' => 'Our partners.'], $default[$code]['defaultText']);
        self::assertNull($default[$code]['storeText']);
        self::assertTrue($default[$code]['ownText']);
        self::assertSame('necessary', array_key_first($default));
        self::assertTrue($default['necessary']['essential']);

        $store = $this->rowsByCode($this->read(self::CATEGORIES, ['store' => (string) $this->storeViewId()]));
        self::assertSame(['name' => 'Partner', 'description' => ''], $store[$code]['storeText']);
        self::assertSame(['name' => 'Partners', 'description' => 'Our partners.'], $store[$code]['fallback']);
        self::assertSame(0, $store[$code]['trackers']);
        self::assertSame(0, $store[$code]['rules']);
    }

    public function testAnswersTheRevisionWithTheList(): void
    {
        $answer = $this->read(self::CATEGORIES, ['store' => '0']);

        self::assertIsInt($this->at($answer, 'revision', 'current'));
        $since = $this->at($answer, 'revision', 'since');
        self::assertTrue($since === null || is_string($since));
    }

    public function testRefusesAStoreViewWithoutAStorefront(): void
    {
        self::assertSame(['error' => 'unknown_store'], $this->read(self::CATEGORIES, ['store' => '9999'], 400));
        self::assertSame(['error' => 'body'], $this->read(self::CATEGORIES, ['store' => 'default'], 400));
    }

    /**
     * The answer's categories, keyed by code, in the order answered
     *
     * @param array<mixed> $answer
     * @return array<string, array<mixed>>
     */
    private function rowsByCode(array $answer): array
    {
        self::assertIsArray($answer['categories'] ?? null);
        $rows = [];
        foreach ($answer['categories'] as $row) {
            self::assertIsArray($row);
            self::assertIsString($row['code'] ?? null);
            $rows[$row['code']] = $row;
        }

        return $rows;
    }
}
