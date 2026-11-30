<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The blocking rules a merchant stored
 *
 * A merchant's rules are a short list, so the list is always whole. Every save is checked by the blocking rule
 * rules first and stores the pattern as its target's grammar normalises it. Every committed save or delete
 * announces a policy change for every store: cached pages hold their scripts and embeds as they were gated, and
 * the rule sets of the stores are cached under the same tag.
 *
 * @api
 */
interface BlockingRuleRepositoryInterface
{
    /**
     * Store the rule
     *
     * @param BlockingRuleInterface $rule one the blocking rule factory created or this repository returned
     * @return BlockingRuleInterface the rule as stored, read again
     * @throws BlockingRuleException
     * @throws CouldNotSaveException
     */
    public function save(BlockingRuleInterface $rule): BlockingRuleInterface;

    /**
     * The rule with this id
     *
     * @param int $id
     * @return BlockingRuleInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $id): BlockingRuleInterface;

    /**
     * Every stored rule, active or not, in id order
     *
     * @return list<BlockingRuleInterface>
     */
    public function getList(): array;

    /**
     * Delete the rule with this id
     *
     * @param int $id
     * @return void
     * @throws NoSuchEntityException
     * @throws CouldNotDeleteException
     */
    public function deleteById(int $id): void;
}
