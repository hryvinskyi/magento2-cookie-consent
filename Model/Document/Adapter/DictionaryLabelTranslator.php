<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document\Adapter;

use Hryvinskyi\CookieConsent\Model\Document\LabelTranslatorInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Phrase\RendererInterface;
use Magento\Framework\TranslateInterfaceFactory;

/**
 * The labels of an admin who reads one locale, from the platform's dictionary of that locale for the admin area
 *
 * The dictionary is loaded into a translation of its own, so the translation the current request reads in keeps
 * its locale and its words. It is loaded on the first label and kept for this reader only; a phrase it does not
 * hold is shown as written. The arguments are put in by the platform's placeholder renderer, in one pass, so a
 * placeholder inside an argument stays as written.
 */
class DictionaryLabelTranslator implements LabelTranslatorInterface
{
    /**
     * @var array<string, string>|null each source phrase to its wording, once loaded
     */
    private ?array $dictionary = null;

    /**
     * @param TranslateInterfaceFactory $translations
     * @param RendererInterface $placeholders the platform's placeholder renderer
     * @param string $locale
     */
    public function __construct(
        private readonly TranslateInterfaceFactory $translations,
        private readonly RendererInterface $placeholders,
        private readonly string $locale
    ) {
    }

    /**
     * @inheritDoc
     */
    public function translate(string $phrase, array $arguments = []): string
    {
        $text = $this->dictionary()[$phrase] ?? $phrase;

        return $arguments === [] ? $text : (string) $this->placeholders->render([$text], $arguments);
    }

    /**
     * The locale's dictionary for the admin area, loaded on first use
     *
     * @return array<string, string>
     */
    private function dictionary(): array
    {
        if ($this->dictionary !== null) {
            return $this->dictionary;
        }
        $translation = $this->translations->create();
        $translation->setLocale($this->locale);
        $translation->loadData(Area::AREA_ADMINHTML);
        $dictionary = [];
        foreach ($translation->getData() as $phrase => $wording) {
            if (is_string($wording)) {
                $dictionary[(string) $phrase] = $wording;
            }
        }

        return $this->dictionary = $dictionary;
    }
}
