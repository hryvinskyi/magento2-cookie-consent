<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Magento\Framework\UrlFactory;
use Magento\Framework\UrlInterface;

/**
 * Hands out the URL builder it was given and counts how often one was asked for
 */
class UrlFactoryFake extends UrlFactory
{
    /**
     * @var int
     */
    public int $created = 0;

    public function __construct(private readonly UrlInterface $url)
    {
    }

    /**
     * @param array<string, mixed> $data
     * @return UrlInterface
     */
    public function create(array $data = [])
    {
        ++$this->created;

        return $this->url;
    }
}
