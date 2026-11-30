<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * The policy revision as a setting: shows the current revision and raises it, but never stores anything
 *
 * The revision is not configuration: it is the highest number of an append-only history. The field shows that
 * number. Saving a whole number lower than it is refused; the same number does nothing; a higher one raises the
 * revision exactly once, to the number after the one read when the save began, which can differ from the one typed.
 * The raise starts from that read: when another save raised the revision in between, this one raises nothing more.
 * A value that is not a whole number is refused. In every case the configuration row is not written: the save is
 * disallowed after the check, so no stored value can ever shadow the history.
 */
class Revision extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param PolicyRevisionInterface $revision
     * @param RevisionRaiseInterface $revisionRaise
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly PolicyRevisionInterface $revision,
        private readonly RevisionRaiseInterface $revisionRaise,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Show the current revision, whatever the configuration holds
     *
     * @return $this
     */
    protected function _afterLoad()
    {
        $this->setValue((string) $this->revision->current());

        return parent::_afterLoad();
    }

    /**
     * Raise the revision when a higher whole number was typed, and keep the row from being written
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $this->_dataSaveAllowed = false;

        $value = $this->getData('value');
        $typed = is_scalar($value) ? trim((string) $value) : '';
        if ($typed === '' || !ctype_digit($typed)) {
            throw new ValidatorException(__('The revision must be a whole number.'));
        }

        $current = $this->revision->current();
        $wanted = (int) $typed;
        if ($wanted < $current) {
            throw new ValidatorException(__('The revision can only go up. It is %1 now.', $current));
        }
        if ($wanted > $current) {
            $this->raiseFrom($current);
        }

        parent::beforeSave();
        $this->_dataSaveAllowed = false;

        return $this;
    }

    /**
     * Ask every visitor again, once, unless the revision moved past the one read
     *
     * @param int $seen the revision read when the save began
     * @return void
     * @throws ValidatorException
     */
    private function raiseFrom(int $seen): void
    {
        try {
            $this->revisionRaise->raiseFrom($seen, RevisionCause::Manual);
        } catch (InvalidRevisionException $e) {
            throw new ValidatorException(__('The revision cannot be raised any further.'), $e);
        }
    }
}
