<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Records;

use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Records\ExportDownload;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\SignedInAdmin;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Export\Fixture\ExportClock;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Export\Fixture\ExportFixture;
use Hryvinskyi\DocumentExport\Model\Download\FileAttachment;
use Laminas\Http\Header\HeaderInterface;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The export of consent records through the real admin: started from the filters for the signed-in admin, one per
 * admin, asked about and cancelled by its id; its file downloaded by its owner while the link lasts, and by nobody
 * else, nor after the link expired; every write needs the form key, every endpoint the export resource
 *
 * The parent class adds the access tests for the export's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class RecordsExportTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const START = 'backend/cookieconsent/records/exportStart';
    private const STATUS = 'backend/cookieconsent/records/exportStatus';
    private const CANCEL = 'backend/cookieconsent/records/exportCancel';
    private const DOWNLOAD = 'backend/cookieconsent/records/exportDownload';

    /** Three days back: an export made ready then has a link that expired two days ago. */
    private const LONG_AGO = -3 * 86400;

    /**
     * @var string
     */
    protected $resource = RecordsPermissions::EXPORT_RESOURCE;

    /**
     * @var string
     */
    protected $uri = self::STATUS;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    /**
     * @var ExportFixture
     */
    private ExportFixture $fixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new ExportFixture(new ExportClock());
    }

    protected function tearDown(): void
    {
        $this->fixture->removeFiles();
        parent::tearDown();
    }

    public function testAnExportStartsForTheSignedInAdminIsAskedAboutAndCancelled(): void
    {
        $this->fixture->record(10);
        $body = ['period' => 'all', 'store' => '', 'method' => '', 'test' => '0'];

        $started = $this->post(self::START, $body);
        $exportId = $this->at($started, 'export', 'id');
        self::assertIsInt($exportId);
        self::assertSame('queued', $this->at($started, 'export', 'status'));
        self::assertSame(
            $exportId,
            $this->at($this->post(self::START, ['test' => '1'] + $body), 'export', 'id'),
            'one export per admin: a second start while the first runs answers the first'
        );
        self::assertSame($exportId, $this->exports()->latest($this->adminId())?->getExportId());

        $status = $this->read(self::STATUS, ['export' => (string) $exportId]);
        self::assertSame('queued', $this->at($status, 'export', 'status'));

        $cancelled = $this->post(self::CANCEL, ['export' => $exportId]);
        self::assertSame('cancelled', $this->at($cancelled, 'export', 'status'));
    }

    public function testAnotherAdminsExportIsUnknownToTheSignedInAdmin(): void
    {
        $other = $this->fixture->exports()->start($this->fixture->filters(), ExportFixture::OTHER_ADMIN);
        $exportId = (string) $other->getExportId();

        self::assertSame(['error' => 'unknown_export'], $this->read(self::STATUS, ['export' => $exportId], 400));
        self::assertSame(
            ['error' => 'unknown_export'],
            $this->post(self::CANCEL, ['export' => $other->getExportId()], 400)
        );
        self::assertSame(['error' => 'unknown_export'], $this->read(self::STATUS, ['export' => 'none'], 400));
    }

    public function testTheOwnerDownloadsAReadyExportsFileAsAPrivateAttachment(): void
    {
        $this->fixture->record(10);
        $this->fixture->record(20);
        $export = $this->fixture->exports()->start($this->fixture->filters(), $this->adminId());
        $this->fixture->worker()->run();

        $this->httpRequest()->setParams(['export' => (string) $export->getExportId()]);
        $download = $this->testObjectManager()->create(ExportDownload::class);
        self::assertInstanceOf(ExportDownload::class, $download);
        $attachment = $download->execute();

        self::assertInstanceOf(FileAttachment::class, $attachment);
        self::assertSame('text/csv; charset=UTF-8', $this->headerOf($attachment, 'Content-Type'));
        self::assertMatchesRegularExpression(
            '/^attachment; filename="(consent-records-[0-9-]+\.csv)"; filename\*=UTF-8\'\'\1$/',
            $this->headerOf($attachment, 'Content-Disposition')
        );
        self::assertStringContainsString('no-store', $this->headerOf($attachment, 'Cache-Control'));
        ob_start();
        $attachment->sendContent();
        $content = (string) ob_get_clean();
        self::assertSame($this->fixture->content($export->getExportId()), $content);
        self::assertSame((string) strlen($content), $this->headerOf($attachment, 'Content-Length'));
    }

    public function testAnotherAdminsFileAndAnExpiredOneAreNotFound(): void
    {
        $this->fixture->record(10);
        $other = $this->fixture->exports()->start($this->fixture->filters(), ExportFixture::OTHER_ADMIN);
        $old = new ExportFixture(new ExportClock());
        $old->clock->jump(self::LONG_AGO);
        $expired = $old->exports()->start($old->filters(), $this->adminId());
        $old->worker()->run();
        $this->fixture->worker()->run();
        $session = $this->testObjectManager()->get(Session::class);
        self::assertInstanceOf(Session::class, $session);
        $session->setIsFirstPageAfterLogin(false);

        foreach ([$other->getExportId(), $expired->getExportId()] as $exportId) {
            $this->newAdminExchange();
            $this->httpRequest()->setMethod(HttpRequest::METHOD_GET);
            $this->httpRequest()->setQueryValue('export', (string) $exportId);
            $this->follow(self::DOWNLOAD);
            self::assertSame(404, $this->httpResponse()->getHttpResponseCode(), (string) $exportId);
            self::assertStringNotContainsString('consent-records', (string) $this->httpResponse()->getBody());
        }
        $old->removeFiles();
    }

    public function testTheExportsWritesWithoutTheFormKeyAreRefused(): void
    {
        $this->assertPostWithoutFormKeyIsRefused(self::START, ['period' => 'all']);
        $this->assertPostWithoutFormKeyIsRefused(self::CANCEL, ['export' => 1]);
        self::assertNull($this->exports()->latest($this->adminId()), 'no export was started');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function endpoints(): array
    {
        return [
            'the start' => [self::START, HttpRequest::METHOD_POST],
            'the cancel' => [self::CANCEL, HttpRequest::METHOD_POST],
            'the status' => [self::STATUS, HttpRequest::METHOD_GET],
            'the download' => [self::DOWNLOAD, HttpRequest::METHOD_GET],
        ];
    }

    /**
     * One refusal per test: the refusal renders the admin's denied page, whose layout loads once per test.
     */
    #[DataProvider('endpoints')]
    public function testAnAdminWhoMayReadButNotExportIsRefusedEveryExportEndpoint(string $path, string $method): void
    {
        $this->allowOnly([RecordsPermissions::READ_RESOURCE]);
        $this->denyRules([RecordsPermissions::EXPORT_RESOURCE]);

        $this->newAdminExchange();
        $this->askAsTheBrowser($method, ['period' => 'all', 'export' => 1]);
        $this->httpRequest()->setQueryValue('export', '1');
        $this->follow($path);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode(), $path);
        self::assertNull($this->exports()->latest($this->adminId()), 'no export was started');
    }

    private function adminId(): int
    {
        $admin = $this->testObjectManager()->get(SignedInAdmin::class);
        self::assertInstanceOf(SignedInAdmin::class, $admin);
        self::assertGreaterThan(0, $admin->id(), 'an administrator is signed in');

        return $admin->id();
    }

    private function exports(): RecordExportInterface
    {
        $exports = $this->testObjectManager()->get(RecordExportInterface::class);
        self::assertInstanceOf(RecordExportInterface::class, $exports);

        return $exports;
    }

    private function headerOf(FileAttachment $response, string $name): string
    {
        $header = $response->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : '';
    }
}
