<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Detail;

use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;

/**
 * A category of a record's snapshot, and whether the record allows it
 */
class RecordCategoryState implements RecordCategoryStateInterface
{
    /**
     * @param string $code
     * @param string $name
     * @param string $description
     * @param bool $essential
     * @param bool $allowed
     */
    public function __construct(
        private readonly string $code,
        private readonly string $name,
        private readonly string $description,
        private readonly bool $essential,
        private readonly bool $allowed
    ) {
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
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @inheritDoc
     */
    public function isEssential(): bool
    {
        return $this->essential;
    }

    /**
     * @inheritDoc
     */
    public function isAllowed(): bool
    {
        return $this->allowed;
    }
}
