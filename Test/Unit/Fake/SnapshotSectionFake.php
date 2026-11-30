<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\SnapshotSectionInterface;

/**
 * A section with a fixed code and content, or one that throws; records the stores it was built for
 */
class SnapshotSectionFake implements SnapshotSectionInterface
{
    /**
     * @var list<int>
     */
    public array $builds = [];

    /**
     * @param string $code
     * @param array<string, mixed> $content
     * @param \Throwable|null $failure
     */
    public function __construct(
        private readonly string $code,
        public array $content = [],
        public ?\Throwable $failure = null
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function build(int $storeId): array
    {
        $this->builds[] = $storeId;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->content;
    }
}
