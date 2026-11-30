<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;

/**
 * The sweep: the part that removes what a withdrawn category's trackers left in the browser
 *
 * On the page only when there is something it could remove: the declared list holds a tracker in one of the
 * store's active categories other than the essential one. A withdrawal names only categories the policy holds, and
 * the essential one is never withdrawn, so a list of essential trackers, or of trackers in categories the store
 * does not ask about, leaves the sweep nothing to do. It has no slice of its own: it works on the matcher the
 * runtime builds from the `pattern` library's slice, so it is one of that library's users. When the policy or the
 * list cannot be read, asking whether it is active throws, and the part is left off the page.
 */
class SweepPart implements RuntimePartInterface
{
    public const CODE = 'sweep';
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/sweep.js';

    /**
     * @param DeclaredListInterface $declared
     * @param StorefrontPolicyInterface $policies
     */
    public function __construct(
        private readonly DeclaredListInterface $declared,
        private readonly StorefrontPolicyInterface $policies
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
    public function getFileId(): string
    {
        return self::FILE_ID;
    }

    /**
     * @inheritDoc
     */
    public function isActive(int $storeId): bool
    {
        $policy = $this->policies->forStore($storeId);
        $essential = $policy->getEssentialCode();
        foreach ($this->declared->forStore($storeId) as $entry) {
            if ($entry[2] !== $essential && $policy->hasCode($entry[2])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function config(int $storeId): array
    {
        return [];
    }
}
