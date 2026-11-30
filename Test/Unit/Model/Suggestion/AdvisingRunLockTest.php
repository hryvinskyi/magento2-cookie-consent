<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingRunLock;
use Magento\Framework\Lock\LockManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The run's lock is one name, taken without waiting
 */
class AdvisingRunLockTest extends TestCase
{
    public function testTheLockIsTakenByNameWithoutWaitingAndGivenBack(): void
    {
        $manager = new class implements LockManagerInterface {
            /**
             * @var list<string>
             */
            public array $calls = [];

            /**
             * @var bool
             */
            public bool $free = true;

            public function lock(string $name, int $timeout = -1): bool
            {
                $this->calls[] = 'lock ' . $name . ' ' . $timeout;

                return $this->free;
            }

            public function unlock(string $name): bool
            {
                $this->calls[] = 'unlock ' . $name;

                return true;
            }

            public function isLocked(string $name): bool
            {
                return !$this->free;
            }
        };
        $lock = new AdvisingRunLock($manager);

        self::assertTrue($lock->acquire());
        $lock->release();
        $manager->free = false;
        self::assertFalse($lock->acquire());

        self::assertSame(
            [
                'lock hryvinskyi_cookie_consent_advising 0',
                'unlock hryvinskyi_cookie_consent_advising',
                'lock hryvinskyi_cookie_consent_advising 0',
            ],
            $manager->calls
        );
    }
}
