<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Banner\Preview\InheritedValuesInterface;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMomentsInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Psr\Clock\ClockInterface;

/**
 * The banner's switch: remembers when a save switched the banner on in the scope it saved, and forgets it when a
 * save switches it off
 *
 * A save that leaves the switch as it was touches nothing, so the moment keeps saying when the current stretch of
 * showing began. A scope that stops holding a value of its own (its "Use Default" or "Use Website" ticked) takes
 * the value of the scope one level up — a store view its website's, a website the default scope's: the moment
 * follows the change that makes. Every path that saves through the configuration's save model —
 * the settings page, the setup wizard, the command line's `config:set` — runs this; a value written past it, into a
 * deployment file or the database, leaves no moment, and the status then shows none.
 */
class BannerSwitch extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param SwitchOnMomentsInterface $moments
     * @param ClockInterface $clock
     * @param InheritedValuesInterface $inherited
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly SwitchOnMomentsInterface $moments,
        private readonly ClockInterface $clock,
        private readonly InheritedValuesInterface $inherited,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Remember or forget the scope's moment, when the save switched the banner
     *
     * @return $this
     */
    public function afterSave()
    {
        $this->follow($this->isOn($this->getOldValue()), $this->isOn($this->getValue()));

        return parent::afterSave();
    }

    /**
     * Remember or forget the scope's moment, when the scope's own value goes and the one level up takes over
     *
     * @return $this
     */
    public function afterDelete()
    {
        $this->follow($this->isOn($this->getOldValue()), $this->isOn($this->inheritedValue()));

        return parent::afterDelete();
    }

    /**
     * The value the scope inherits once its own is gone; none at the default scope
     *
     * @return string|null
     */
    private function inheritedValue(): ?string
    {
        $path = (string) $this->getPath();
        $scope = (string) $this->getScope();
        $scopeId = (int) $this->getScopeId();
        $inherited = $this->inherited->at(
            $scope === SwitchOnMomentsInterface::SCOPE_WEBSITES ? $scopeId : 0,
            $scope === SwitchOnMomentsInterface::SCOPE_STORES ? $scopeId : 0,
            [$path]
        );

        return $inherited[$path] ?? null;
    }

    /**
     * Record the moment on a switch from off to on, forget it on a switch from on to off
     *
     * @param bool $wasOn
     * @param bool $isOn
     * @return void
     */
    private function follow(bool $wasOn, bool $isOn): void
    {
        $scope = (string) $this->getScope();
        $scopeId = (int) $this->getScopeId();
        if ($isOn && !$wasOn) {
            $this->moments->switchedOn($scope, $scopeId, $this->clock->now()->getTimestamp());
        }
        if ($wasOn && !$isOn) {
            $this->moments->switchedOff($scope, $scopeId);
        }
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
