<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Model\TextHelp\Factory\AvailabilityFactoryAdapter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake\GeneratedAvailabilityFactoryStandIn;
use Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake\RecordingAvailabilityFactory;
use PHPUnit\Framework\TestCase;

/**
 * Each way an availability comes to exist fixes its status and hands the generated factory the rest under the
 * constructor parameters' names
 */
class AvailabilityFactoryAdapterTest extends TestCase
{
    /**
     * @var RecordingAvailabilityFactory
     */
    private RecordingAvailabilityFactory $generated;

    protected function setUp(): void
    {
        GeneratedAvailabilityFactoryStandIn::standIn();
        $this->generated = new RecordingAvailabilityFactory();
    }

    public function testEachStatusIsFixedByTheWayTheAvailabilityIsMade(): void
    {
        $adapter = new AvailabilityFactoryAdapter($this->generated);

        self::assertSame(TextHelpAvailability::Available, $adapter->available()->getStatus());
        self::assertSame(TextHelpAvailability::NotConfigured, $adapter->notConfigured()->getStatus());
        $paused = $adapter->paused('Limit reached');
        self::assertSame([TextHelpAvailability::Paused, 'Limit reached', ''], [
            $paused->getStatus(),
            $paused->getReason(),
            $paused->getLinkLabel(),
        ]);
    }

    public function testAPausedActionWithALinkCarriesItsLabelRouteAndParameters(): void
    {
        $paused = (new AvailabilityFactoryAdapter($this->generated))->pausedWithLink(
            'The key was refused.',
            'Open usage',
            'texthelp/usage/index',
            ['tab' => 'keys']
        );

        self::assertSame(TextHelpAvailability::Paused, $paused->getStatus());
        self::assertSame('The key was refused.', $paused->getReason());
        self::assertSame('Open usage', $paused->getLinkLabel());
        self::assertSame('texthelp/usage/index', $paused->getLinkRoute());
        self::assertSame(['tab' => 'keys'], $paused->getLinkRouteParams());
        self::assertSame([[
            'status' => TextHelpAvailability::Paused,
            'reason' => 'The key was refused.',
            'linkLabel' => 'Open usage',
            'linkRoute' => 'texthelp/usage/index',
            'linkRouteParams' => ['tab' => 'keys'],
        ]], $this->generated->created);
    }

    public function testAPausedActionsLinkWithoutALabelIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new AvailabilityFactoryAdapter($this->generated))->pausedWithLink('Off', '', 'texthelp/usage/index');
    }
}
