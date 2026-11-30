<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationBuilderInterface;

/**
 * Hands out the declaration it was given for every store, or fails as it was told to, and counts the builds
 */
class DeclarationBuilderFake implements DeclarationBuilderInterface
{
    /**
     * @var list<int>
     */
    public array $builds = [];

    public function __construct(
        public DeclarationDataInterface $declaration,
        public ?\Throwable $failure = null
    ) {
    }

    public function build(int $storeId): DeclarationDataInterface
    {
        $this->builds[] = $storeId;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->declaration;
    }
}
