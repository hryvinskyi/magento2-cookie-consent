<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Declaration;

use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Declaration's "ask every visitor again" through the real admin: two presses from the same revision raise it
 * once, a revision that never existed is refused, and a press without the form key never runs
 *
 * The parent class adds the access tests for the Declaration's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class RevisionRaiseTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const RAISE = 'backend/cookieconsent/revision/raise';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::declaration';

    /**
     * @var string
     */
    protected $uri = self::RAISE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Send requests the way the browser does, the parent's access tests included
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['seen' => $this->revision()->current()]);
    }

    public function testTwoPressesFromTheSameRevisionRaiseItOnce(): void
    {
        $seen = $this->revision()->current();

        $first = $this->post(self::RAISE, ['seen' => $seen]);
        $second = $this->post(self::RAISE, ['seen' => $seen]);

        self::assertSame([$seen + 1, true], [$first['current'] ?? null, $first['raised'] ?? null]);
        self::assertSame([$seen + 1, false], [$second['current'] ?? null, $second['raised'] ?? null]);
        self::assertIsString($first['since'] ?? null);
        $rows = $this->history()->above($seen);
        self::assertCount(1, $rows);
        self::assertSame('manual', $rows[0]['cause'] ?? null);
    }

    public function testARevisionThatNeverExistedIsRefused(): void
    {
        $seen = $this->revision()->current();

        self::assertSame(['error' => 'unknown_revision'], $this->post(self::RAISE, ['seen' => $seen + 5], 400));
        self::assertSame([], $this->history()->above($seen));
    }

    public function testAPressWithoutTheFormKeyNeverRuns(): void
    {
        $seen = $this->revision()->current();

        $this->assertPostWithoutFormKeyIsRefused(self::RAISE, ['seen' => $seen]);

        self::assertSame([], $this->history()->above($seen));
    }

    private function revision(): PolicyRevisionInterface
    {
        $revision = $this->testObjectManager()->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $revision;
    }

    private function history(): RevisionHistoryRows
    {
        $history = $this->testObjectManager()->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $history);

        return $history;
    }
}
