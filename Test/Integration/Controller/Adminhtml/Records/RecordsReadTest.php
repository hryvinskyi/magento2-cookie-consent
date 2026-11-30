<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Records;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Records\Pdf;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\SeededRecords;
use Laminas\Http\Header\HeaderInterface;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Records page's reads through the real admin, over records seeded now: the list with its filters and its
 * cursor, a record found by its id in any case, an id no record has and an incomplete one, a record opened with how
 * much deleting it takes only for an admin who may delete, and its PDF
 *
 * The parent class adds the access tests for the list's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class RecordsReadTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const SEARCH = 'backend/cookieconsent/records/search';
    private const FIND = 'backend/cookieconsent/records/find';
    private const DETAIL = 'backend/cookieconsent/records/detail';
    private const PDF = 'backend/cookieconsent/records/pdf';
    private const UNKNOWN = '6b1d9e40-2f7a-4c85-b3e6-0a9c5d17f284';

    /**
     * @var string
     */
    protected $resource = RecordsPermissions::READ_RESOURCE;

    /**
     * @var string
     */
    protected $uri = self::SEARCH;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testTheListAnswersTheNewestRecordsTheFiltersMatchPageByPage(): void
    {
        $records = new SeededRecords();
        $now = time();
        $withdrawn = $records->write(recordedAt: $now - 30, method: DecisionMethod::Withdraw);
        $accepted = $records->write(recordedAt: $now - 20);
        $test = $records->write(recordedAt: $now - 10, test: true);

        $all = $this->read(self::SEARCH, ['period' => 'today']);
        $seeded = [$withdrawn, $accepted, $test];
        $ids = array_column((array) $this->at($all, 'page', 'records'), 'consentId');
        $listed = array_values(array_filter($ids, static fn (mixed $id): bool => in_array($id, $seeded, true)));
        self::assertSame([$accepted, $withdrawn], $listed, 'newest first, the test record left out');
        self::assertIsInt($this->at($all, 'page', 'total'));
        self::assertIsBool($this->at($all, 'page', 'capped'));

        $withdrawals = $this->read(self::SEARCH, ['period' => 'today', 'method' => 'withdraw']);
        $withdrawnIds = array_column((array) $this->at($withdrawals, 'page', 'records'), 'consentId');
        self::assertContains($withdrawn, $withdrawnIds);
        self::assertNotContains($accepted, $withdrawnIds);

        $withTest = $this->read(self::SEARCH, ['period' => 'today', 'test' => '1']);
        $rows = array_column((array) $this->at($withTest, 'page', 'records'), null, 'consentId');
        self::assertTrue($this->at($rows, $test, 'test'), 'a test record is listed, marked, when asked for');
    }

    public function testTheListRefusesWhatItCannotAnswer(): void
    {
        self::assertSame(['error' => 'unknown_period'], $this->read(self::SEARCH, ['period' => '30d'], 400));
        self::assertSame(['error' => 'unknown_store'], $this->read(self::SEARCH, ['store' => '0'], 400));
        self::assertSame(['error' => 'unknown_method'], $this->read(self::SEARCH, ['method' => 'maybe'], 400));
        self::assertSame(['error' => 'invalid_cursor'], $this->read(self::SEARCH, ['before' => 'next'], 400));
    }

    public function testARecordIsFoundByItsIdInAnyCase(): void
    {
        $id = (new SeededRecords())->write(recordedAt: time() - 5);

        $found = $this->read(self::FIND, ['id' => ' ' . strtoupper($id) . ' ']);

        self::assertSame($id, $this->at($found, 'detail', 'record', 'consentId'));
        self::assertIsArray($this->at($found, 'detail', 'history'));
        self::assertSame(['count' => 1, 'tooLong' => false], $this->at($found, 'erase'));
    }

    public function testAnIdNoRecordHasAndAnIncompleteOneAreRefusedWithTheirReasons(): void
    {
        self::assertSame(['error' => 'not_found'], $this->read(self::FIND, ['id' => self::UNKNOWN], 400));
        self::assertSame(['error' => 'invalid_id'], $this->read(self::FIND, ['id' => '3f2b8a5e-9c1d'], 400));
        self::assertSame(['error' => 'not_found'], $this->read(self::DETAIL, ['id' => self::UNKNOWN], 400));
    }

    public function testARecordOpenedTellsHowMuchDeletingTakesOnlyToAnAdminWhoMayDelete(): void
    {
        $chain = (new SeededRecords())->chain(3);

        $opened = $this->read(self::DETAIL, ['id' => $chain[1]]);
        self::assertSame($chain[1], $this->at($opened, 'detail', 'record', 'consentId'));
        self::assertSame(['count' => 3, 'tooLong' => false], $this->at($opened, 'erase'));

        $this->allowOnly([RecordsPermissions::READ_RESOURCE]);
        $this->denyRules([RecordsPermissions::DELETE_RESOURCE]);
        $read = $this->read(self::DETAIL, ['id' => $chain[1]]);
        self::assertSame(['detail'], array_keys($read));
    }

    public function testARecordsPdfIsAPrivateDownloadAndAnUnknownIdHasNone(): void
    {
        $id = (new SeededRecords())->write(recordedAt: time() - 5);
        $session = $this->testObjectManager()->get(Session::class);
        self::assertInstanceOf(Session::class, $session);
        $session->setIsFirstPageAfterLogin(false);

        $this->httpRequest()->setParams(['id' => $id]);
        $controller = $this->testObjectManager()->create(Pdf::class);
        self::assertInstanceOf(Pdf::class, $controller);
        $response = $controller->execute();
        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame(200, $response->getHttpResponseCode());
        self::assertStringStartsWith('%PDF', (string) $response->getBody());
        self::assertSame('application/pdf', $this->header($response, 'Content-Type'));
        self::assertSame(
            'attachment; filename="consent-record-' . $id . '.pdf"; filename*=UTF-8\'\'consent-record-' . $id . '.pdf',
            $this->header($response, 'Content-Disposition')
        );
        self::assertStringContainsString('no-store', $this->header($response, 'Cache-Control'));

        $this->download(self::PDF, ['id' => self::UNKNOWN]);
        self::assertSame(404, $this->httpResponse()->getHttpResponseCode());
        self::assertStringNotContainsString(self::UNKNOWN, (string) $this->httpResponse()->getBody());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function reads(): array
    {
        return ['the find' => [self::FIND], 'the detail' => [self::DETAIL], 'the pdf' => [self::PDF]];
    }

    /**
     * One refusal per test: the refusal renders the admin's denied page, whose layout loads once per test.
     */
    #[DataProvider('reads')]
    public function testEveryReadIsRefusedToAnAdminWithoutTheRecordsResource(string $path): void
    {
        $this->allowOnly([RecordsPermissions::EXPORT_RESOURCE, RecordsPermissions::DELETE_RESOURCE]);

        $this->download($path, ['id' => self::UNKNOWN]);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode(), $path);
    }

    /**
     * GET an admin path as a link does, in a new exchange
     *
     * @param array<string, string> $query
     */
    private function download(string $path, array $query): void
    {
        $this->newAdminExchange();
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_GET);
        foreach ($query as $name => $value) {
            $request->setQueryValue($name, $value);
        }
        $this->follow($path);
    }

    private function header(HttpResponse $response, string $name): string
    {
        $header = $response->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : '';
    }
}
