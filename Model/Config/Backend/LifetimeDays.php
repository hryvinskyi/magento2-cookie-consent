<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\LifetimeRange;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * Refuses to save a consent lifetime that is not a whole number of days from 1 to 400, and stores it without
 * surrounding whitespace
 */
class LifetimeDays extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param LifetimeRange $lifetimeRange
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly LifetimeRange $lifetimeRange,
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
        $days = $this->lifetimeRange->days($this->getValue());
        if ($days === null) {
            throw new ValidatorException(
                __(
                    'The consent lifetime must be a whole number of days from %1 to %2.',
                    LifetimeRange::MIN_DAYS,
                    LifetimeRange::MAX_DAYS
                )
            );
        }
        $this->setValue((string) $days);

        return parent::beforeSave();
    }
}
