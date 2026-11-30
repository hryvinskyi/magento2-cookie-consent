<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Head\Fake;

use Hryvinskyi\HeadTagManager\Api\HeadElement\HeadElementInterface;

/**
 * An element that keeps its data and renders a marker naming its type
 */
class HeadElementFake implements HeadElementInterface
{
    /**
     * @param string $type
     * @param array<string, string|int|float|bool|\Stringable|array<mixed>|null> $attributes
     * @param string|null $content
     * @param int $sortOrder
     */
    public function __construct(
        public readonly string $type,
        private readonly array $attributes,
        public readonly ?string $content,
        private readonly int $sortOrder
    ) {
    }

    public function render(): string
    {
        return '<' . $this->type . '-fake>';
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
