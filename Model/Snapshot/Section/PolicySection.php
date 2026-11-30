<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot\Section;

use Hryvinskyi\CookieConsent\Api\SnapshotSectionInterface;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyBuilderInterface;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyFields;

/**
 * The policy's section of a snapshot: model, revision, lifetime and the active categories with their wording
 *
 * Built by the uncached policy builder, so it is what the store asks now, not what a cache remembers. A policy that
 * cannot be built throws its own exception, and the snapshot is unavailable with it as the cause.
 */
class PolicySection implements SnapshotSectionInterface
{
    public const CODE = 'policy';

    /**
     * @param PolicyBuilderInterface $builder
     * @param PolicyFields $fields
     */
    public function __construct(
        private readonly PolicyBuilderInterface $builder,
        private readonly PolicyFields $fields
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function build(int $storeId): array
    {
        return $this->fields->write($this->builder->build($storeId));
    }
}
