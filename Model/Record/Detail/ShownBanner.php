<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Detail;

use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterface;

/**
 * What a record's snapshot says the visitor was shown
 */
class ShownBanner implements ShownBannerInterface
{
    /**
     * @param bool $wording
     * @param bool $signalNotice
     * @param string $title
     * @param string $message
     * @param list<string> $buttonLabels
     * @param bool $declaration
     * @param int $trackerCount
     * @param int $categoryCount
     */
    public function __construct(
        private readonly bool $wording,
        private readonly bool $signalNotice,
        private readonly string $title,
        private readonly string $message,
        private readonly array $buttonLabels,
        private readonly bool $declaration,
        private readonly int $trackerCount,
        private readonly int $categoryCount
    ) {
    }

    /**
     * @inheritDoc
     */
    public function hasWording(): bool
    {
        return $this->wording;
    }

    /**
     * @inheritDoc
     */
    public function isSignalNotice(): bool
    {
        return $this->signalNotice;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @inheritDoc
     */
    public function getButtonLabels(): array
    {
        return $this->buttonLabels;
    }

    /**
     * @inheritDoc
     */
    public function hasDeclaration(): bool
    {
        return $this->declaration;
    }

    /**
     * @inheritDoc
     */
    public function getTrackerCount(): int
    {
        return $this->trackerCount;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCount(): int
    {
        return $this->categoryCount;
    }
}
