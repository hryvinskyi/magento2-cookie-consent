<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;

/**
 * A fact of the status card, refused for a code outside its grammar or an empty label or value
 */
class StatusFact implements StatusFactInterface
{
    private const CODE = '/\A[a-z][a-z0-9_]{0,63}\z/';

    /**
     * @param string $code
     * @param string $label
     * @param string $value
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        private readonly string $value
    ) {
        if (preg_match(self::CODE, $code) !== 1) {
            throw new \InvalidArgumentException(
                'A status fact code is a lower-case letter, then up to 63 of a-z, 0-9 and _.'
            );
        }
        if (trim($label) === '' || trim($value) === '') {
            throw new \InvalidArgumentException('A status fact has a label and a value.');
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
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
