<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Observer;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Observer\AddActiveHandle;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimeElementFake;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Layout\ProcessorInterface;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The handle is added only where the module is on and both the policy and the runtime are available
 */
class AddActiveHandleTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $handles = [];

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->handles = [];
        $this->logger = new LoggerFake();
    }

    public function testWithTheModuleOnAndEverythingAvailableTheHandleIsAdded(): void
    {
        $runtime = new RuntimeElementFake();

        $this->observer(new ConsentSettingsFake(true), $this->policies(), $runtime)->execute($this->event());

        self::assertSame([AddActiveHandle::HANDLE], $this->handles);
        self::assertSame([5], $runtime->asked);
        self::assertSame([], $this->logger->records);
    }

    public function testWithTheModuleOffOnlyTheSettingIsRead(): void
    {
        $settings = new ConsentSettingsFake(false);
        $policies = $this->policies();
        $runtime = new RuntimeElementFake();

        $this->observer($settings, $policies, $runtime)->execute($this->event());

        self::assertSame([], $this->handles);
        self::assertSame(1, $settings->reads);
        self::assertSame([], $policies->asked);
        self::assertSame([], $runtime->asked);
    }

    public function testWithTheModuleOffATestRequestGetsTheHandle(): void
    {
        $runtime = new RuntimeElementFake();
        $activity = new ConsentActivityFake(new ConsentSettingsFake(false), true, true);

        (new AddActiveHandle(new RequestFake(5), $activity, $this->policies(), $runtime, $this->logger))
            ->execute($this->event());

        self::assertSame([AddActiveHandle::HANDLE], $this->handles);
        self::assertSame([['isActive', 5]], $activity->calls);
    }

    public function testAnUnavailablePolicyAddsNoHandleAndLogsOneCriticalLine(): void
    {
        $policies = new class implements StorefrontPolicyInterface {
            public function forStore(int $storeId): PolicyInterface
            {
                throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId);
            }
        };
        $runtime = new RuntimeElementFake();

        $this->observer(new ConsentSettingsFake(true), $policies, $runtime)->execute($this->event());

        self::assertSame([], $this->handles);
        self::assertSame([], $runtime->asked);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
    }

    public function testAStoreWithNoRuntimeElementAddsNoHandleAndLogsNothingItself(): void
    {
        $runtime = new RuntimeElementFake(null);

        $this->observer(new ConsentSettingsFake(true), $this->policies(), $runtime)->execute($this->event());

        self::assertSame([], $this->handles);
        self::assertSame([5], $runtime->asked);
        self::assertSame([], $this->logger->records);
    }

    public function testARuntimeElementThatCannotBeBuiltAddsNoHandleAndLogsOneCriticalLine(): void
    {
        $failure = new \LogicException('No runtime delivery is declared for the mode "deferred".');

        $this->observer(new ConsentSettingsFake(true), $this->policies(), new RuntimeElementFake($failure))
            ->execute($this->event());

        self::assertSame([], $this->handles);
        self::assertSame(
            [[
                'level' => LogLevel::CRITICAL,
                'message' => 'Cookie consent is not printed: the runtime element cannot be built.',
                'context' => ['store' => 5, 'exception' => $failure],
            ]],
            $this->logger->records
        );
    }

    public function testAnEventWithoutALayoutIsLeftAlone(): void
    {
        $runtime = new RuntimeElementFake();

        $this->observer(new ConsentSettingsFake(true), $this->policies(), $runtime)
            ->execute(new Observer(['event' => new Event([])]));

        self::assertSame([], $runtime->asked);
    }

    private function observer(
        ConsentSettingsFake $settings,
        StorefrontPolicyInterface $policies,
        RuntimeElementFake $runtime
    ): AddActiveHandle {
        return new AddActiveHandle(
            new RequestFake(5),
            new ConsentActivityFake($settings),
            $policies,
            $runtime,
            $this->logger
        );
    }

    private function policies(): StorefrontPolicyFake
    {
        return new StorefrontPolicyFake((new PolicyFactoryFake())->create(
            ConsentModel::OptIn,
            1,
            86400,
            [(new PolicyCategoryFactoryFake())->create('necessary', true, 'Necessary', '')]
        ));
    }

    /**
     * The event of a layout whose update records the handles added to it
     *
     * @return Observer
     */
    private function event(): Observer
    {
        $update = $this->createMock(ProcessorInterface::class);
        $update->method('addHandle')->willReturnCallback(function (mixed $handle) use ($update): ProcessorInterface {
            foreach ((array) $handle as $name) {
                self::assertIsString($name);
                $this->handles[] = $name;
            }

            return $update;
        });
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getUpdate')->willReturn($update);

        return new Observer(['event' => new Event(['layout' => $layout])]);
    }
}
