<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture;

use Hryvinskyi\CookieConsent\Model\Statistics\WatermarkInterface;

/**
 * The real watermark, with a step the test runs right after each move, while the counting transaction is still
 * open and holds the watermark's row lock: a step that throws makes the run die after it wrote its increments and
 * its watermark
 */
class WatermarkProbe implements WatermarkInterface
{
    /**
     * @var \Closure():void|null
     */
    public ?\Closure $afterMove = null;

    /**
     * @param WatermarkInterface $inner
     */
    public function __construct(private readonly WatermarkInterface $inner)
    {
    }

    /**
     * @inheritDoc
     */
    public function claim(): int
    {
        return $this->inner->claim();
    }

    /**
     * @inheritDoc
     */
    public function moveTo(int $recordId): void
    {
        $this->inner->moveTo($recordId);
        if ($this->afterMove !== null) {
            ($this->afterMove)();
        }
    }
}
