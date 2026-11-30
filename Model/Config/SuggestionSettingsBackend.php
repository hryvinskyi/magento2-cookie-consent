<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * Refuses to save one of the advising run's whole-number settings outside its bounds, and stores it without
 * surrounding whitespace
 *
 * Each setting is a virtual type of this class that names the setting whose bounds apply.
 */
class SuggestionSettingsBackend extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param SuggestionSettingsRange $range
     * @param string $setting SuggestionSettingsRange::RUN_LIMIT or SuggestionSettingsRange::RUN_SECONDS
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly SuggestionSettingsRange $range,
        private readonly string $setting,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Refuse a value out of range
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $value = $this->range->value($this->setting, $this->getValue());
        if ($value === null) {
            throw new ValidatorException(
                __(
                    'The value must be a whole number from %1 to %2.',
                    $this->range->minimum($this->setting),
                    $this->range->maximum($this->setting)
                )
            );
        }
        $this->setValue((string) $value);

        return parent::beforeSave();
    }
}
