<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\DeclarationInterface;

/**
 * The published declaration reader, answering the declaration it was given or failing as it was told to, and
 * recording the stores it was asked about
 */
class DeclarationReaderFake implements DeclarationInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function __construct(
        public DeclarationDataInterface $declaration,
        public ?\Throwable $failure = null
    ) {
    }

    public function forStore(int $storeId): DeclarationDataInterface
    {
        $this->asked[] = $storeId;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->declaration;
    }
}
