<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;

/**
 * A part that needs a library, as the parts pool holds it: on the page only together with its library
 *
 * The part is active when it says so and the library is active and its slice can be built. The slice is built
 * here for that reason alone: when it cannot be, the same failure that leaves the library off the page is thrown
 * for this part too, so the parts pool leaves both out and logs both. Everything else is the part's own.
 */
class LibraryUser implements RuntimePartInterface
{
    /**
     * @param RuntimePartInterface $part the part that needs the library; also one of the library's users
     * @param RuntimePartInterface $library
     */
    public function __construct(
        private readonly RuntimePartInterface $part,
        private readonly RuntimePartInterface $library
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->part->getCode();
    }

    /**
     * @inheritDoc
     */
    public function getFileId(): string
    {
        return $this->part->getFileId();
    }

    /**
     * Whether the part is active and its library is on the page with it
     *
     * @param int $storeId
     * @return bool
     * @throws \Throwable the part's own answer, or the library's slice, cannot be built
     */
    public function isActive(int $storeId): bool
    {
        if (!$this->part->isActive($storeId) || !$this->library->isActive($storeId)) {
            return false;
        }

        $this->library->config($storeId);

        return true;
    }

    /**
     * @inheritDoc
     */
    public function config(int $storeId): array
    {
        return $this->part->config($storeId);
    }
}
