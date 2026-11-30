<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Phrase;

/**
 * Checks a text the banner shows and stores it trimmed
 *
 * Line breaks are stored as `\n`. A control character is refused, except a line break in a text that may span
 * lines. The length is counted in characters, not bytes. An empty text is valid: the banner then shows its built-in
 * wording in the store view's language.
 *
 * Each kind of text is a virtual type of this class that names its length and whether it may span lines.
 */
class BannerText extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param int $maxLength the most characters the text may hold
     * @param bool $multiline whether the text may hold line breaks
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly int $maxLength,
        private readonly bool $multiline,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Refuse a text with control characters or too many characters
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $value = $this->getData('value');
        if ($value !== null && !is_string($value)) {
            throw new ValidatorException(__('"%1" must be text.', $this->fieldLabel()));
        }
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $value));
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new ValidatorException(__('"%1" must be text.', $this->fieldLabel()));
        }
        $controls = $this->multiline ? '/[^\P{Cc}\n]/u' : '/\p{Cc}/u';
        if (preg_match($controls, $text) !== 0) {
            throw new ValidatorException(
                $this->multiline
                    ? __('"%1" may hold line breaks but no other control characters.', $this->fieldLabel())
                    : __('"%1" must be one line without control characters.', $this->fieldLabel())
            );
        }
        if (mb_strlen($text, 'UTF-8') > $this->maxLength) {
            throw new ValidatorException(
                __('"%1" can be at most %2 characters long.', $this->fieldLabel(), $this->maxLength)
            );
        }
        $this->setValue($text);

        return parent::beforeSave();
    }

    /**
     * The label of the field being saved, as the configuration page shows it; its path when it has none
     *
     * @return Phrase|string
     */
    private function fieldLabel(): Phrase|string
    {
        $config = $this->getData('field_config');
        $label = is_array($config) ? ($config['label'] ?? null) : null;

        if (is_string($label) && $label !== '') {
            return __($label);
        }
        $path = $this->getData('path');

        return is_string($path) ? $path : '';
    }
}
