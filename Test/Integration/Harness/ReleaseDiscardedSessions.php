<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Harness;

use PHPUnit\Event\Test\Errored;
use PHPUnit\Event\Test\ErroredSubscriber;
use PHPUnit\Event\Test\Failed;
use PHPUnit\Event\Test\FailedSubscriber;
use PHPUnit\Event\Test\MarkedIncomplete;
use PHPUnit\Event\Test\MarkedIncompleteSubscriber;
use PHPUnit\Event\Test\Passed;
use PHPUnit\Event\Test\PassedSubscriber;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;
use PHPUnit\Event\Test\Skipped;
use PHPUnit\Event\Test\SkippedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * A PHPUnit extension for the integration suite that frees each application a test with app isolation discarded
 *
 * The session managers are remembered on a test's outcome, which PHPUnit reports before the test framework's own
 * end-of-test handling discards the application, so the extension works wherever it is listed among the
 * extensions; they are released when the next test starts preparing.
 */
class ReleaseDiscardedSessions implements Extension
{
    /**
     * @param Configuration $configuration
     * @param Facade $facade
     * @param ParameterCollection $parameters
     * @return void
     */
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $sessions = new DiscardedSessions(new NoPlugins());
        $facade->registerSubscribers(
            new class ($sessions) implements PassedSubscriber {
                public function __construct(private readonly DiscardedSessions $sessions)
                {
                }

                public function notify(Passed $event): void
                {
                    $this->sessions->remember();
                }
            },
            new class ($sessions) implements FailedSubscriber {
                public function __construct(private readonly DiscardedSessions $sessions)
                {
                }

                public function notify(Failed $event): void
                {
                    $this->sessions->remember();
                }
            },
            new class ($sessions) implements ErroredSubscriber {
                public function __construct(private readonly DiscardedSessions $sessions)
                {
                }

                public function notify(Errored $event): void
                {
                    $this->sessions->remember();
                }
            },
            new class ($sessions) implements SkippedSubscriber {
                public function __construct(private readonly DiscardedSessions $sessions)
                {
                }

                public function notify(Skipped $event): void
                {
                    $this->sessions->remember();
                }
            },
            new class ($sessions) implements MarkedIncompleteSubscriber {
                public function __construct(private readonly DiscardedSessions $sessions)
                {
                }

                public function notify(MarkedIncomplete $event): void
                {
                    $this->sessions->remember();
                }
            },
            new class ($sessions) implements PreparationStartedSubscriber {
                public function __construct(private readonly DiscardedSessions $sessions)
                {
                }

                public function notify(PreparationStarted $event): void
                {
                    $this->sessions->releaseDiscarded();
                }
            }
        );
    }
}
