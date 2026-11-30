<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text\Phrase;

use Magento\Framework\Phrase\RendererInterface;

/**
 * A phrase renderer that words each source phrase from a fixed dictionary, then fills its placeholders
 *
 * A phrase the dictionary does not hold is rendered as it is.
 */
class DictionaryPhraseRenderer implements RendererInterface
{
    /**
     * @param RendererInterface $placeholders fills a phrase's placeholders with its arguments, and nothing else
     * @param array<string,string> $wording each source phrase to its wording
     */
    public function __construct(
        private readonly RendererInterface $placeholders,
        private readonly array $wording = []
    ) {
    }

    /**
     * @inheritDoc
     *
     * @param array<int|string,mixed> $source
     * @param array<int|string,mixed> $arguments
     * @return string
     */
    public function render(array $source, array $arguments): string
    {
        $text = end($source);
        if (is_string($text) && isset($this->wording[$text])) {
            $source[] = $this->wording[$text];
        }

        return $this->placeholders->render($source, $arguments);
    }
}
