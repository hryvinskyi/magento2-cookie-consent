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
 * A phrase renderer that notes each source phrase it is asked to render, once, and renders it untranslated
 *
 * One instance per rendering pass: what it noted is that pass's phrases.
 */
class RecordingPhraseRenderer implements PhraseRecorderInterface
{
    /**
     * @var list<string>
     */
    private array $phrases = [];

    /**
     * @param RendererInterface $placeholders fills a phrase's placeholders with its arguments, and nothing else
     */
    public function __construct(private readonly RendererInterface $placeholders)
    {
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
        if (is_string($text) && !in_array($text, $this->phrases, true)) {
            $this->phrases[] = $text;
        }

        return $this->placeholders->render($source, $arguments);
    }

    /**
     * @inheritDoc
     *
     * @return list<string>
     */
    public function phrases(): array
    {
        return $this->phrases;
    }
}
