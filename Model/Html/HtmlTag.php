<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * A start tag the scanner found
 *
 * @phpstan-import-type Attribute from HtmlTagInterface
 */
class HtmlTag implements HtmlTagInterface
{
    /**
     * The value of the first attribute of each name
     *
     * @var array<string, string>
     */
    private readonly array $first;

    /**
     * @param string $name
     * @param int $start
     * @param int $end
     * @param int $nameEnd
     * @param list<Attribute> $attributes
     * @param int|null $textStart
     * @param int|null $textEnd
     */
    public function __construct(
        private readonly string $name,
        private readonly int $start,
        private readonly int $end,
        private readonly int $nameEnd,
        private readonly array $attributes = [],
        private readonly ?int $textStart = null,
        private readonly ?int $textEnd = null
    ) {
        $first = [];
        foreach ($attributes as $attribute) {
            $first[$attribute['name']] ??= $attribute['value'];
        }
        $this->first = $first;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getStart(): int
    {
        return $this->start;
    }

    /**
     * @inheritDoc
     */
    public function getEnd(): int
    {
        return $this->end;
    }

    /**
     * @inheritDoc
     */
    public function getNameEnd(): int
    {
        return $this->nameEnd;
    }

    /**
     * @inheritDoc
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * @inheritDoc
     */
    public function attribute(string $name): ?string
    {
        return $this->first[$name] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function has(string $name): bool
    {
        return array_key_exists($name, $this->first);
    }

    /**
     * @inheritDoc
     */
    public function getTextStart(): ?int
    {
        return $this->textStart;
    }

    /**
     * @inheritDoc
     */
    public function getTextEnd(): ?int
    {
        return $this->textEnd;
    }
}
