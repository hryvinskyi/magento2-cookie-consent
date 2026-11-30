<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Records;

use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\RecordTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\SeededRecords;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * Deleting the history of a consent id through the real admin and the record table: a chain of three, asked about
 * at its middle record, goes whole and the answer says three; an unrelated record stays; a request without the form
 * key or by an admin without the deletion resource deletes nothing
 *
 * The erasure commits its own transaction, so the test runs outside the framework's and removes every row it wrote
 * afterwards. The parent class adds the access tests for the deletion's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(false)]
class RecordsDeleteTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const DELETE = 'backend/cookieconsent/records/delete';

    /**
     * @var string
     */
    protected $resource = RecordsPermissions::DELETE_RESOURCE;

    /**
     * @var string
     */
    protected $uri = self::DELETE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * @var SeededRecords
     */
    private SeededRecords $seeded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seeded = new SeededRecords();
    }

    protected function tearDown(): void
    {
        $this->rows()->delete($this->seeded->written);
        parent::tearDown();
    }

    public function testTheWholeHistoryOfAnIdGoesAndTheAnswerSaysHowManyRecords(): void
    {
        $chain = $this->seeded->chain(3);
        $unrelated = $this->seeded->write();

        self::assertSame(['deleted' => 3], $this->post(self::DELETE, ['id' => strtoupper($chain[1])]));

        foreach ($chain as $id) {
            self::assertSame(0, $this->rows()->count($id));
        }
        self::assertSame(1, $this->rows()->count($unrelated));
        self::assertSame(
            ['deleted' => 0],
            $this->post(self::DELETE, ['id' => $chain[0]]),
            'a second deletion finds nothing'
        );
    }

    public function testAnIncompleteIdIsRefused(): void
    {
        self::assertSame(['error' => 'invalid_id'], $this->post(self::DELETE, ['id' => '3f2b8a5e-9c1d'], 400));
    }

    public function testADeletionWithoutTheFormKeyIsRefusedBeforeItRuns(): void
    {
        $chain = $this->seeded->chain(3);

        $this->assertPostWithoutFormKeyIsRefused(self::DELETE, ['id' => $chain[0]]);

        self::assertSame(1, $this->rows()->count($chain[0]));
    }

    public function testAnAdminWhoMayReadButNotDeleteIsRefused(): void
    {
        $chain = $this->seeded->chain(2);
        $this->allowOnly([RecordsPermissions::READ_RESOURCE]);
        $this->denyRules([RecordsPermissions::DELETE_RESOURCE]);

        $this->newAdminExchange();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['id' => $chain[0]]);
        $this->follow(self::DELETE);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode());
        self::assertSame(1, $this->rows()->count($chain[0]));
    }

    private function rows(): RecordTableRows
    {
        $rows = $this->testObjectManager()->get(RecordTableRows::class);
        self::assertInstanceOf(RecordTableRows::class, $rows);

        return $rows;
    }
}
