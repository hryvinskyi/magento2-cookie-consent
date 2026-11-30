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
 * The phrase renderers, created by the factories the platform generates
 */
class GeneratedPhraseRenderers implements PhraseRendererFactoryInterface
{
    /**
     * @param RecordingPhraseRendererFactory $recorders
     * @param DictionaryPhraseRendererFactory $dictionaries
     */
    public function __construct(
        private readonly RecordingPhraseRendererFactory $recorders,
        private readonly DictionaryPhraseRendererFactory $dictionaries
    ) {
    }

    /**
     * @inheritDoc
     */
    public function recording(): PhraseRecorderInterface
    {
        return $this->recorders->create();
    }

    /**
     * @inheritDoc
     */
    public function dictionary(array $wording): RendererInterface
    {
        return $this->dictionaries->create(['wording' => $wording]);
    }
}
