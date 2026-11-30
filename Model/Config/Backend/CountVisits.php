<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Psr\Clock\ClockInterface;

/**
 * The visit counting switch: remembers when counting was switched on
 *
 * A save that turns counting on from off records the moment as the counting milestone; a save that turns it off
 * forgets the milestone; a save that leaves it as it was touches nothing, so the milestone keeps saying when the
 * current stretch of counting began. The figures shown "of visits" over a period rely on that moment: a period that
 * began before it is shown on another basis. The milestone is written after the setting's row, in the same save.
 */
class CountVisits extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param MilestonesInterface $milestones
     * @param ClockInterface $clock
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly MilestonesInterface $milestones,
        private readonly ClockInterface $clock,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Record or forget the moment counting was switched on, when the save switched it
     *
     * @return $this
     */
    public function afterSave()
    {
        $wasOn = $this->isOn($this->getOldValue());
        $isOn = $this->isOn($this->getValue());
        if ($isOn && !$wasOn) {
            $this->milestones->record(VisitSettingsInterface::COUNTING_SINCE, $this->clock->now()->getTimestamp());
        }
        if ($wasOn && !$isOn) {
            $this->milestones->clear(VisitSettingsInterface::COUNTING_SINCE);
        }

        return parent::afterSave();
    }

    /**
     * Whether a stored or submitted value of the switch says on
     *
     * @param mixed $value
     * @return bool
     */
    private function isOn(mixed $value): bool
    {
        return is_scalar($value) && trim((string) $value) === '1';
    }
}
