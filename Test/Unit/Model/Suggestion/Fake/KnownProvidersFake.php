<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Model\Suggestion\KnownProvidersInterface;

/**
 * The known providers the test lists; counts how often they are read
 */
class KnownProvidersFake implements KnownProvidersInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<string> $providers
     */
    public function __construct(public array $providers = [])
    {
    }

    public function all(): array
    {
        ++$this->reads;

        return $this->providers;
    }
}
