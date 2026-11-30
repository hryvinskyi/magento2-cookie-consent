<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;
use Hryvinskyi\CookieConsent\Model\Category\CategoryText;

/**
 * A category held in memory, whose fixed fields a test may set as a hand-edited row would hold them
 */
class CategoryFake implements CategoryInterface
{
    /**
     * @var array<int, CategoryTextInterface>
     */
    private array $texts = [];

    public function __construct(
        public string $code = 'own',
        public bool $essential = false,
        public bool $active = true,
        public int $sortOrder = 0,
        public string $namePhrase = '',
        public string $descriptionPhrase = '',
        public ?int $id = null
    ) {
    }

    /**
     * A category of the module's own, worded by phrases
     */
    public static function shipped(string $code, bool $essential = false, int $sortOrder = 0): self
    {
        return new self($code, $essential, true, $sortOrder, ucfirst($code), ucfirst($code) . ' description', 1);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function isEssential(): bool
    {
        return $this->essential;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): static
    {
        $this->sortOrder = $sortOrder;

        return $this;
    }

    /**
     * Set the essential flag, as only a hand-edited row could
     */
    public function essentialFlag(bool $essential): static
    {
        $this->essential = $essential;

        return $this;
    }

    public function getNamePhrase(): string
    {
        return $this->namePhrase;
    }

    public function getDescriptionPhrase(): string
    {
        return $this->descriptionPhrase;
    }

    public function getTexts(): array
    {
        return $this->texts;
    }

    public function getText(int $storeId): ?CategoryTextInterface
    {
        return $this->texts[$storeId] ?? null;
    }

    /**
     * Keeps the text exactly as given, untrimmed, so the rules see what a hand-built text could hold
     */
    public function setText(int $storeId, string $name, string $description): static
    {
        $this->texts[$storeId] = new CategoryText($storeId, $name, $description);

        return $this;
    }

    public function removeText(int $storeId): static
    {
        unset($this->texts[$storeId]);

        return $this;
    }
}
