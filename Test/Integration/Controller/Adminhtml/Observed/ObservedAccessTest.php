<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Observed;

use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedPermissions;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Who may ask the Observed page's endpoints: every one is refused to an admin without the page's resource; switching
 * collection on is refused to an admin who may read the page but not switch it on, and nothing is stored; a write that
 * leaves the form key out is refused before it runs. The parent class adds the access tests for the list.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ObservedAccessTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const LIST = 'backend/cookieconsent/observed/list';
    private const DECLARE = 'backend/cookieconsent/observed/declare';
    private const DECLARE_MANY = 'backend/cookieconsent/observed/declareMany';
    private const IGNORE = 'backend/cookieconsent/observed/ignore';
    private const RESTORE = 'backend/cookieconsent/observed/restore';
    private const UNDO = 'backend/cookieconsent/observed/undo';
    private const REVIEW = 'backend/cookieconsent/observed/review';
    private const START = 'backend/cookieconsent/observed/startCollecting';
    private const INDEX = 'backend/cookieconsent/observed/index';

    /**
     * @var string
     */
    protected $resource = ObservedPermissions::READ_RESOURCE;

    /**
     * @var string
     */
    protected $uri = self::LIST;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    /**
     * Send requests the way the browser does, the parent's access tests included
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->askAsTheBrowser(HttpRequest::METHOD_GET);
        $this->httpRequest()->setQueryValue('tab', 'waiting');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function endpoints(): array
    {
        return [
            'the page' => [self::INDEX, HttpRequest::METHOD_GET],
            'the list' => [self::LIST, HttpRequest::METHOD_GET],
            'the declare' => [self::DECLARE, HttpRequest::METHOD_POST],
            'the bulk declare' => [self::DECLARE_MANY, HttpRequest::METHOD_POST],
            'the ignore' => [self::IGNORE, HttpRequest::METHOD_POST],
            'the restore' => [self::RESTORE, HttpRequest::METHOD_POST],
            'the undo' => [self::UNDO, HttpRequest::METHOD_POST],
            'the review' => [self::REVIEW, HttpRequest::METHOD_POST],
            'the collection start' => [self::START, HttpRequest::METHOD_POST],
        ];
    }

    #[DataProvider('endpoints')]
    public function testEveryEndpointIsRefusedToAnAdminWithoutTheObservedResource(string $path, string $method): void
    {
        $this->allowOnly(['Hryvinskyi_CookieConsent::records']);

        $this->newAdminExchange();
        $this->askAsTheBrowser($method, ['id' => 1, 'ids' => [1], 'tracker' => 1, 'category' => 'marketing']);
        $this->httpRequest()->setQueryValue('tab', 'waiting');
        $this->follow($path);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode(), $path);
    }

    public function testStartingCollectionIsRefusedToAnAdminWhoMayOnlyReadThePageAndStoresNothing(): void
    {
        $this->allowOnly([ObservedPermissions::READ_RESOURCE]);
        // A child resource takes its parent's rule unless it is denied itself.
        $this->denyRules([ObservedPermissions::SETTINGS_RESOURCE]);
        $before = $this->storedDefault();

        $this->newAdminExchange();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, []);
        $this->follow(self::START);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode());
        self::assertSame($before, $this->storedDefault());
    }

    public function testAnAdminWhoMayReadThePageReadsTheList(): void
    {
        $this->allowOnly([ObservedPermissions::READ_RESOURCE]);

        $answer = $this->read(self::LIST, ['tab' => 'declared', 'q' => '', 'flagged' => '0', 'offset' => '0']);

        self::assertIsArray($answer['listing'] ?? null);
        self::assertIsInt($this->at($answer, 'counts', 'waiting'));
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function writes(): array
    {
        return [
            'declare' => [self::DECLARE, [
                'id' => 1,
                'category' => 'marketing',
                'pattern' => '',
                'provider' => '',
                'providerUrl' => '',
                'purpose' => '',
                'retention' => '',
                'holdBackHost' => false,
            ]],
            'bulk declare' => [self::DECLARE_MANY, ['ids' => [1], 'category' => 'marketing']],
            'ignore' => [self::IGNORE, ['ids' => [1]]],
            'restore' => [self::RESTORE, ['id' => 1]],
            'undo' => [self::UNDO, ['tracker' => 1]],
            'review' => [self::REVIEW, ['tracker' => 1]],
            'collection start' => [self::START, []],
        ];
    }

    /**
     * One refusal per test: the refusal renders the admin's denied page, whose layout loads once per test.
     *
     * @param array<string, mixed> $body
     */
    #[DataProvider('writes')]
    public function testAWriteWithoutTheFormKeyIsRefusedBeforeItRuns(string $path, array $body): void
    {
        $before = $this->storedDefault();

        $this->assertPostWithoutFormKeyIsRefused($path, $body);

        self::assertSame($before, $this->storedDefault());
    }

    /**
     * The value of the collection switch stored at the default scope; empty when none is
     *
     * @return string
     */
    private function storedDefault(): string
    {
        $resource = $this->testObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        return (string) $connection->fetchOne(
            $connection->select()
                ->from($resource->getTableName('core_config_data'), ['value'])
                ->where('path = ?', ObservationSettings::XML_PATH_ENABLED)
                ->where('scope = ?', ScopeConfigInterface::SCOPE_TYPE_DEFAULT)
                ->where('scope_id = ?', 0)
        );
    }
}
