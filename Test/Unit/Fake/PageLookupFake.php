<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Api\GetPageByIdentifierInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Finds the page it was given whatever is asked, or none, and records every lookup
 */
class PageLookupFake implements GetPageByIdentifierInterface
{
    /**
     * @var list<array{0: string, 1: int}>
     */
    public array $lookups = [];

    public function __construct(private readonly ?PageInterface $page = null)
    {
    }

    public function execute(string $identifier, int $storeId): PageInterface
    {
        $this->lookups[] = [$identifier, $storeId];
        if ($this->page === null) {
            throw new NoSuchEntityException();
        }

        return $this->page;
    }
}
