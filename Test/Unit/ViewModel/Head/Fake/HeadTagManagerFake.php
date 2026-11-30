<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Head\Fake;

use Hryvinskyi\HeadTagManager\Api\HeadElement\HeadElementInterface;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;

/**
 * Records every element added, by key, in the order it was added; renders nothing
 *
 * Only createElement() and addElement() are what the code under test may call; the shortcuts fail loudly, so a
 * test notices a caller that skips the sort order.
 */
class HeadTagManagerFake implements HeadTagManagerInterface
{
    /**
     * @var array<string, HeadElementFake>
     */
    public array $elements = [];

    /**
     * The number of the createElement() call that fails, as the manager fails when it cannot build an element
     *
     * @var int|null
     */
    public ?int $failingCall = null;

    /**
     * @var int
     */
    private int $calls = 0;

    public function createElement(string $type, array $data = [], ?string $key = null): HeadElementInterface
    {
        if (++$this->calls === $this->failingCall) {
            throw new \ReflectionException('Impossible to process constructor argument');
        }
        $element = new HeadElementFake(
            $type,
            $data['attributes'] ?? [],
            $data['content'] ?? null,
            $data['sort_order'] ?? 100
        );
        $this->elements[$key ?? $this->generateElementKey($type, $data)] = $element;

        return $element;
    }

    public function addElement(HeadElementInterface $element, string $key): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function removeElement(string $key): HeadTagManagerInterface
    {
        unset($this->elements[$key]);

        return $this;
    }

    public function hasElement(string $key): bool
    {
        return isset($this->elements[$key]);
    }

    public function getElement(string $key): ?HeadElementInterface
    {
        return $this->elements[$key] ?? null;
    }

    public function getAllElements(): array
    {
        return $this->elements;
    }

    public function clear(): HeadTagManagerInterface
    {
        $this->elements = [];

        return $this;
    }

    public function addMeta(array $attributes, ?string $key = null): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function addMetaName(string $name, string $content, ?string $key = null): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function addMetaProperty(string $property, string $content, ?string $key = null): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function addCharset(string $charset = 'UTF-8'): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function addLink(array $attributes, ?string $key = null): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function addStylesheet(string $href, array $attributes = [], ?string $key = null): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function addInlineStyle(
        string $content,
        array $attributes = [],
        ?string $key = null
    ): HeadTagManagerInterface {
        throw new \LogicException('Not expected.');
    }

    public function addScript(array $attributes, ?string $content = null, ?string $key = null): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function addExternalScript(string $src, array $attributes = [], ?string $key = null): HeadTagManagerInterface
    {
        throw new \LogicException('Not expected.');
    }

    public function addInlineScript(
        string $content,
        array $attributes = [],
        ?string $key = null
    ): HeadTagManagerInterface {
        throw new \LogicException('Not expected.');
    }

    public function render(): string
    {
        return '';
    }

    public function getRenderedElements(): array
    {
        return [];
    }

    public function generateElementKey(string $type, array $data): string
    {
        return $type . '_' . count($this->elements);
    }
}
