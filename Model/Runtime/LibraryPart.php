<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\Optional\LibrarySliceInterface;

/**
 * A library: a part other parts need, printed exactly when one of its users is
 *
 * Declared as a virtual type with its code, its file id, the provider of its slice and its `users`, a di.xml array
 * of the parts that need it. Each user goes into the parts pool wrapped in
 * Hryvinskyi\CookieConsent\Model\Runtime\Optional\LibraryUser, which keeps it off the page whenever the library is
 * off it: a user is never printed without its library, and a library never without a user.
 *
 * A user whose own answer fails counts as not active here; the parts pool asks the same user through its wrapper
 * and logs the failure there.
 */
class LibraryPart implements RuntimePartInterface
{
    /**
     * @var list<RuntimePartInterface>
     */
    private readonly array $users;

    /**
     * @param string $code
     * @param string $fileId
     * @param LibrarySliceInterface $slice
     * @param array<array-key,mixed> $users the parts that need the library
     * @throws \LogicException a user is not a runtime part
     */
    public function __construct(
        private readonly string $code,
        private readonly string $fileId,
        private readonly LibrarySliceInterface $slice,
        array $users = []
    ) {
        $parts = [];
        foreach ($users as $name => $user) {
            if (!$user instanceof RuntimePartInterface) {
                throw new \LogicException(
                    'The user "' . $name . '" of the runtime library "' . $code . '" is not a ' .
                    RuntimePartInterface::class . '.'
                );
            }
            $parts[] = $user;
        }
        $this->users = $parts;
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
    public function getFileId(): string
    {
        return $this->fileId;
    }

    /**
     * Whether any user is active for the store
     *
     * @param int $storeId
     * @return bool
     */
    public function isActive(int $storeId): bool
    {
        foreach ($this->users as $user) {
            try {
                if ($user->isActive($storeId)) {
                    return true;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function config(int $storeId): array
    {
        return $this->slice->forStore($storeId);
    }
}
