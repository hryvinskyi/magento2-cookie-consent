<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\RuntimeElementInterface;

/**
 * The same runtime element for every store, or a failure it throws instead, and the stores it was asked for
 */
class RuntimeElementFake implements RuntimeElementInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * @param array{attributes: array<string, string>, content: string|null}|null|\Exception $element
     */
    public function __construct(
        private readonly array|null|\Exception $element = ['attributes' => [], 'content' => 'parts.run();']
    ) {
    }

    public function forStore(int $storeId): ?array
    {
        $this->asked[] = $storeId;
        if ($this->element instanceof \Exception) {
            throw $this->element;
        }

        return $this->element;
    }
}
