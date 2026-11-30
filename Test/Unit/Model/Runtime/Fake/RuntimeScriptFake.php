<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;

/**
 * The same script for every store, and the stores it was asked for
 */
class RuntimeScriptFake implements RuntimeScriptInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function __construct(public string $script = 'parts.run();')
    {
    }

    public function forStore(int $storeId): string
    {
        $this->asked[] = $storeId;

        return $this->script;
    }
}
