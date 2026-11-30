<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Api\TextHelpAvailabilityFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpPresentationFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpResultFactoryInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\AnswerSanitiserInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextHelp;
use Hryvinskyi\CookieConsent\Test\Integration\Model\TextHelp\Fixture\FixedTextHelpProvider;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Through the real container: every text-help port resolves, the module's own pool is empty so text help is absent,
 * and a provider contributed to the pool is found, asked, and has its answers cleaned
 *
 * Each test starts from the module's own empty pool, so a provider another installed module contributes is not in it.
 */
class TextHelpWiringTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * Start with the module's own pool: empty, whatever provider an installed module contributes
     */
    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->objectManager->configure([TextHelp::class => ['arguments' => ['textHelpProviders' => []]]]);
    }

    protected function tearDown(): void
    {
        $this->objectManager->configure([TextHelp::class => ['arguments' => ['textHelpProviders' => []]]]);
    }

    public function testEveryPortResolves(): void
    {
        foreach ([
            TextHelpInterface::class,
            TextHelpDraftFactoryInterface::class,
            TextHelpPresentationFactoryInterface::class,
            TextHelpAvailabilityFactoryInterface::class,
            TextHelpResultFactoryInterface::class,
            AnswerSanitiserInterface::class,
        ] as $port) {
            self::assertInstanceOf($port, $this->objectManager->get($port), $port);
        }
    }

    public function testTheModulesOwnPoolIsEmptySoTextHelpIsAbsent(): void
    {
        $help = $this->objectManager->create(TextHelpInterface::class);
        self::assertInstanceOf(TextHelpInterface::class, $help);

        self::assertFalse($help->isPresent());
        self::assertNull($help->presentation(TextHelpPlace::Declaration));
        self::assertSame(
            TextHelpAvailability::NotConfigured,
            $help->availability(TextHelpAction::Suggest)->getStatus()
        );
        self::assertSame(TextHelpOutcome::NotConfigured, $help->suggest($this->draft(), 1)->getOutcome());
        self::assertSame(
            TextHelpOutcome::NotConfigured,
            $help->translate('Accept all', TextHelpTextKind::ButtonLabel, 0, 1)->getOutcome()
        );
    }

    public function testAContributedProviderIsFoundAndItsWordsAndAnswersReachTheFacade(): void
    {
        $this->objectManager->configure([
            TextHelp::class => [
                'arguments' => [
                    'textHelpProviders' => ['fixture' => ['instance' => FixedTextHelpProvider::class]],
                ],
            ],
        ]);
        $help = $this->objectManager->create(TextHelpInterface::class);
        self::assertInstanceOf(TextHelpInterface::class, $help);

        $presentation = $help->presentation(TextHelpPlace::Observed);
        $suggestion = $help->suggest($this->draft(), 1);
        $translation = $help->translate('Accept all', TextHelpTextKind::ButtonLabel, 0, 1);
        $paused = $help->availability(TextHelpAction::Translate);

        self::assertTrue($help->isPresent());
        self::assertNotNull($presentation);
        self::assertSame('Suggest for observed', $presentation->getSuggestLabel());
        self::assertSame(['place' => 'observed'], $presentation->getSetUpRouteParams());
        self::assertSame(TextHelpAvailability::Available, $help->availability(TextHelpAction::Suggest)->getStatus());
        self::assertSame(
            [TextHelpAvailability::Paused, FixedTextHelpProvider::PAUSED_REASON],
            [$paused->getStatus(), $paused->getReason()]
        );
        self::assertSame(
            ['Keeps the session of _ab_session', '', 'Fixture', 'https://fixture.test/privacy', 'Session only'],
            [
                $suggestion->getText(),
                $suggestion->getCategoryCode(),
                $suggestion->getProvider(),
                $suggestion->getProviderUrl(),
                $suggestion->getRetention(),
            ]
        );
        self::assertSame([TextHelpOutcome::Answered, 'Übersetzt: Accept all'], [
            $translation->getOutcome(),
            $translation->getText(),
        ]);
    }

    private function draft(): TextHelpDraftInterface
    {
        $drafts = $this->objectManager->get(TextHelpDraftFactoryInterface::class);
        self::assertInstanceOf(TextHelpDraftFactoryInterface::class, $drafts);

        return $drafts->create('_ab_session', StorageKind::Cookie, '', 'cdn.example.test');
    }
}
