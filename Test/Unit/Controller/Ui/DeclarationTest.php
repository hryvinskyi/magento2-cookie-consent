<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Controller\Ui;

use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Controller\Ui\Declaration;
use Hryvinskyi\CookieConsent\Model\Request\ConsentCookieInterface;
use Hryvinskyi\CookieConsent\Model\Request\PrivacySignalInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationReaderFake;
use Hryvinskyi\CookieConsent\ViewModel\Declaration as DeclarationViewModel;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Session\SessionManagerInterface;
use Magento\Framework\Stdlib\Cookie\CookieReaderInterface;
use Magento\Framework\View\Result\Layout;
use PHPUnit\Framework\TestCase;

/**
 * The fragment's action answers a layout result with its own handle when the store has the module on and its
 * declaration can be read, and an uncached "not found" otherwise; it reads nothing of the visitor
 */
class DeclarationTest extends TestCase
{
    private const STORE = 4;

    /**
     * Types whose presence among a constructor's dependencies would let the fragment depend on the visitor
     */
    private const VISITOR_STATE = [
        RequestInterface::class,
        SessionManagerInterface::class,
        CookieReaderInterface::class,
        HttpContext::class,
        VisitorConsentInterface::class,
        ConsentCookieInterface::class,
        PrivacySignalInterface::class,
    ];

    public function testWithTheModuleOnTheAnswerIsALayoutWithTheFragmentsOwnHandle(): void
    {
        $layout = $this->createMock(Layout::class);
        $layout->expects(self::once())->method('addHandle')->with(Declaration::HANDLE)->willReturnSelf();
        $layout->expects(self::never())->method('addDefaultHandle');
        $reader = $this->reader();

        $answer = $this->action(new ConsentSettingsFake(true), $reader, $layout)->execute();

        self::assertSame($layout, $answer);
        self::assertSame([self::STORE], $reader->asked, 'The declaration is resolved before the layout.');
    }

    public function testWithTheModuleOffTheAnswerIsAnUncachedNotFound(): void
    {
        $settings = new ConsentSettingsFake(true);
        $settings->disabledStores = [self::STORE];
        $reader = $this->reader();
        $raw = new RawResultSpy();

        $answer = $this->action($settings, $reader, null, $raw)->execute();

        self::assertSame($raw, $answer);
        self::assertSame(404, $raw->code());
        self::assertSame('no-store', $raw->header('Cache-Control'));
        self::assertSame('', $raw->contents());
        self::assertSame([], $reader->asked);
    }

    public function testAnUnavailableDeclarationIsAnUncachedNotFoundAndLogged(): void
    {
        $failure = new PolicyUnavailableException(PolicyUnavailableReason::StoreEnvironment, self::STORE);
        $raw = new RawResultSpy();
        $logger = new LoggerFake();

        $this->action(new ConsentSettingsFake(true), $this->reader($failure), null, $raw, $logger)->execute();

        self::assertSame(404, $raw->code());
        self::assertSame('no-store', $raw->header('Cache-Control'));
        self::assertNotEmpty($logger->records);
    }

    public function testNeitherTheActionNorItsViewModelDependsOnTheVisitor(): void
    {
        foreach ([Declaration::class, DeclarationViewModel::class] as $class) {
            $constructor = (new \ReflectionClass($class))->getConstructor();
            self::assertNotNull($constructor);
            foreach ($constructor->getParameters() as $parameter) {
                $type = $parameter->getType();
                self::assertInstanceOf(\ReflectionNamedType::class, $type);
                foreach (self::VISITOR_STATE as $visitorState) {
                    self::assertFalse(
                        is_a($type->getName(), $visitorState, true),
                        $class . ' depends on ' . $type->getName() . ', which reads the visitor.'
                    );
                }
            }
        }
    }

    private function reader(?\Throwable $failure = null): DeclarationReaderFake
    {
        return new DeclarationReaderFake((new DeclarationDataFactoryFake())->create([]), $failure);
    }

    private function action(
        ConsentSettingsFake $settings,
        DeclarationReaderFake $reader,
        ?Layout $layout = null,
        ?RawResultSpy $raw = null,
        ?LoggerFake $logger = null
    ): Declaration {
        $results = $this->createMock(ResultFactory::class);
        $results->method('create')->willReturnCallback(
            static fn (string $type): mixed => match ($type) {
                ResultFactory::TYPE_LAYOUT => $layout ?? throw new \LogicException('No layout was expected.'),
                ResultFactory::TYPE_RAW => $raw ?? throw new \LogicException('No raw result was expected.'),
                default => throw new \LogicException('An unexpected result type: ' . $type),
            }
        );

        return new Declaration(
            $results,
            new RequestFake(self::STORE),
            new ConsentActivityFake($settings),
            $reader,
            $logger ?? new LoggerFake()
        );
    }
}
