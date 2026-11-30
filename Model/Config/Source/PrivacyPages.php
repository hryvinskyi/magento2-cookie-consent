<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The content pages a privacy policy link can lead to, after an empty first option for no link
 *
 * The pages and their values are the platform's own page options, injected as the page source: a page is stored by
 * its URL key, and by its URL key and id where two pages share the key. An option that is not a value and a label
 * is left out.
 */
class PrivacyPages implements OptionSourceInterface
{
    /**
     * @param OptionSourceInterface $pages the platform's source of content pages
     */
    public function __construct(private readonly OptionSourceInterface $pages)
    {
    }

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase|string}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('No link')]];
        foreach ($this->pages->toOptionArray() as $page) {
            if (!is_array($page) || !is_scalar($page['value'] ?? null) || !is_scalar($page['label'] ?? null)) {
                continue;
            }
            $options[] = ['value' => (string) $page['value'], 'label' => (string) $page['label']];
        }

        return $options;
    }
}
