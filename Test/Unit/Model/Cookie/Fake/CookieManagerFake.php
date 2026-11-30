<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Cookie\Fake;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\Cookie\CookieMetadata;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use Magento\Framework\Stdlib\Cookie\SensitiveCookieMetadata;
use Magento\Framework\Stdlib\CookieManagerInterface;

/**
 * Records every public cookie set, with its metadata as an array; throws instead when told to
 */
class CookieManagerFake implements CookieManagerInterface
{
    /**
     * @var list<array{name: string, value: string, metadata: array<mixed>}>
     */
    public array $set = [];

    public function __construct(public ?LocalizedException $failure = null)
    {
    }

    /**
     * @param string $name
     * @param string|null $default
     * @return string|null
     */
    public function getCookie($name, $default = null)
    {
        return $default;
    }

    /**
     * @param string $name
     * @param string $value
     * @param SensitiveCookieMetadata|null $metadata
     * @return void
     */
    public function setSensitiveCookie($name, $value, ?SensitiveCookieMetadata $metadata = null)
    {
        throw new \LogicException('The consent cookie is never a sensitive cookie.');
    }

    /**
     * @param string $name
     * @param string $value
     * @param PublicCookieMetadata|null $metadata
     * @return void
     */
    public function setPublicCookie($name, $value, ?PublicCookieMetadata $metadata = null)
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
        $this->set[] = [
            'name' => (string) $name,
            'value' => (string) $value,
            'metadata' => $metadata === null ? [] : $metadata->__toArray(),
        ];
    }

    /**
     * @param string $name
     * @param CookieMetadata|null $metadata
     * @return void
     */
    public function deleteCookie($name, ?CookieMetadata $metadata = null)
    {
        throw new \LogicException('The consent cookie is never deleted by the server.');
    }
}
