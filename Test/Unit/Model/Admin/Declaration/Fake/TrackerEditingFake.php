<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerEditingInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;

/**
 * An editor that records each call as text and refuses every call with the exception a test gives it
 */
class TrackerEditingFake implements TrackerEditingInterface
{
    /**
     * @var list<string>
     */
    public array $calls = [];

    public function __construct(private readonly ?\Throwable $refusal = null)
    {
    }

    public function add(TrackerDraftInterface $draft, int $storeId): TrackerInterface
    {
        $this->calls[] = 'add ' . $draft->getPattern() . ' store ' . $storeId;

        return $this->written();
    }

    public function update(int $id, TrackerDraftInterface $draft, int $storeId): TrackerInterface
    {
        $this->calls[] = 'update ' . $id . ' ' . $draft->getPattern() . ' store ' . $storeId;

        return $this->written();
    }

    public function remove(int $id): void
    {
        $this->calls[] = 'remove ' . $id;
        if ($this->refusal !== null) {
            throw $this->refusal;
        }
    }

    private function written(): TrackerInterface
    {
        if ($this->refusal !== null) {
            throw $this->refusal;
        }

        return new TrackerFake('_t', id: 7);
    }
}
