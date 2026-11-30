<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Every category as an option of a setting, its code as the value
 *
 * A setting that names a category stores its code, never its row id. The label is what the person configuring
 * reads: the default text's name, else the name phrase in that person's language, else the code; an inactive
 * category is marked so. Ordered like the category list, with no empty option.
 *
 * @api
 */
class Categories implements OptionSourceInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param CategoryRepositoryInterface $repository
     * @param PhraseTranslatorInterface $translator
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $repository,
        private readonly PhraseTranslatorInterface $translator
    ) {
    }

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $categories = $this->repository->getList();

        $phrases = [];
        foreach ($categories as $category) {
            if ($this->typedName($category->getText(self::DEFAULT_STORE_ID)?->getName()) === ''
                && $category->getNamePhrase() !== ''
            ) {
                $phrases[] = $category->getNamePhrase();
            }
        }
        $wording = $phrases === [] ? [] : $this->translator->inCurrentLocale(array_values(array_unique($phrases)));

        $options = [];
        foreach ($categories as $category) {
            $label = $this->typedName($category->getText(self::DEFAULT_STORE_ID)?->getName());
            if ($label === '') {
                $label = $wording[$category->getNamePhrase()] ?? '';
            }
            if ($label === '') {
                $label = $category->getCode();
            }
            if (!$category->isActive()) {
                $label = (string) __('%1 (inactive)', $label);
            }
            $options[] = ['value' => $category->getCode(), 'label' => $label];
        }

        return $options;
    }

    /**
     * A typed name, empty when there is none
     *
     * @param string|null $name
     * @return string
     */
    private function typedName(?string $name): string
    {
        return $name ?? '';
    }
}
