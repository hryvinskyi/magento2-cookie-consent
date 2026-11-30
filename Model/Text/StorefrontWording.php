<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Hryvinskyi\CookieConsent\Model\Text\Phrase\PhraseRendererFactoryInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\RendererInterface;

/**
 * Renders twice under the platform's phrase renderer, which every translated phrase is rendered through
 *
 * The first pass only notes the source phrases the output translates. Their storefront wording is then read in one
 * call to the phrase translator, which owns entering a store's environment, so no second way into a store's
 * environment exists. The second pass renders each phrase as that wording, its placeholders filled as usual; a
 * phrase the translator did not word stays as it is. The renderer in place before is put back after each pass,
 * whatever the rendering throws.
 */
class StorefrontWording implements StorefrontWordingInterface
{
    private const ADMIN_STORE_ID = 0;

    /**
     * @param PhraseTranslatorInterface $translator
     * @param PhraseRendererFactoryInterface $renderers
     */
    public function __construct(
        private readonly PhraseTranslatorInterface $translator,
        private readonly PhraseRendererFactoryInterface $renderers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function render(int $storeId, callable $render): string
    {
        if ($storeId === self::ADMIN_STORE_ID) {
            return $render();
        }

        $recorder = $this->renderers->recording();
        $this->under($recorder, $render);
        $wording = $this->translator->inStore($storeId, $recorder->phrases());

        return $this->under($this->renderers->dictionary($wording), $render);
    }

    /**
     * Run the rendering with this phrase renderer in place
     *
     * @param RendererInterface $renderer
     * @param callable():string $render
     * @return string
     */
    private function under(RendererInterface $renderer, callable $render): string
    {
        $previous = Phrase::getRenderer();
        Phrase::setRenderer($renderer);
        try {
            return $render();
        } finally {
            Phrase::setRenderer($previous);
        }
    }
}
