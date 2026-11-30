<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake;

use Hryvinskyi\CookieConsent\Api\TextCoverageSourceInterface;

/**
 * A part whose counts per store view the test sets; it records which store views it was asked about
 */
class TextCoverageSourceFake implements TextCoverageSourceInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * @param string $code
     * @param array<int, int> $missing each store view's count
     */
    public function __construct(
        private readonly string $code,
        private readonly array $missing = []
    ) {
    }

    public function code(): string
    {
        return $this->code;
    }

    public function missing(int $storeId): int
    {
        $this->asked[] = $storeId;

        return $this->missing[$storeId] ?? 0;
    }
}
