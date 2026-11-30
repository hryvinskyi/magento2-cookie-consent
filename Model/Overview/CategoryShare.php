<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterface;

/**
 * A category's share of the decisions with a choice, refused without a code or name, or outside 0 to 100
 */
class CategoryShare implements CategoryShareInterface
{
    /**
     * @param string $code
     * @param string $name
     * @param int $granted
     * @param int $share
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $code,
        private readonly string $name,
        private readonly int $granted,
        private readonly int $share
    ) {
        if ($code === '' || trim($name) === '') {
            throw new \InvalidArgumentException('A category share names its category by code and name.');
        }
        if ($granted < 0 || $share < 0 || $share > ChoiceShares::WHOLE) {
            throw new \InvalidArgumentException('A category share is a whole percent from 0 to 100 of a count.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getGranted(): int
    {
        return $this->granted;
    }

    /**
     * @inheritDoc
     */
    public function getShare(): int
    {
        return $this->share;
    }
}
