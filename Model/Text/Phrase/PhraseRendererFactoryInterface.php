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
 * Creates the phrase renderers a rendering in a store's wording runs under, a new one each time
 */
interface PhraseRendererFactoryInterface
{
    /**
     * A renderer that notes the source phrases and renders them untranslated
     *
     * @return PhraseRecorderInterface
     */
    public function recording(): PhraseRecorderInterface;

    /**
     * A renderer that words each source phrase from the dictionary
     *
     * @param array<string,string> $wording each source phrase to its wording
     * @return RendererInterface
     */
    public function dictionary(array $wording): RendererInterface;
}
