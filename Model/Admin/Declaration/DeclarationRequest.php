<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Magento\Framework\App\RequestInterface;

/**
 * Reads what the Declaration page's endpoints are asked: the scope of the texts, from the query string of a read or
 * the body of a write, and the fields of each write's body
 *
 * The scope is `0` for the default texts or a storefront store view's id; a read that names none asks for the default
 * texts. A store view without a storefront is refused as `unknown_store`; a body of the wrong shape as `body`. The
 * endpoint answers both with status 400.
 */
class DeclarationRequest
{
    public const STORE = 'store';
    public const CODE = 'code';
    public const NAME = 'name';
    public const DESCRIPTION = 'description';
    public const OFFERED = 'offered';
    public const CODES = 'codes';
    public const UNKNOWN_STORE = 'unknown_store';

    private const DEFAULT_STORE_ID = 0;

    /**
     * @param StorefrontStoresInterface $storefrontStores
     */
    public function __construct(private readonly StorefrontStoresInterface $storefrontStores)
    {
    }

    /**
     * The scope a read asks about
     *
     * @param RequestInterface $request
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function storeOf(RequestInterface $request): int
    {
        $store = $request->getParam(self::STORE);
        if ($store === null || $store === '') {
            return self::DEFAULT_STORE_ID;
        }

        return $this->scope(is_string($store) && ctype_digit($store) ? (int) $store : $store);
    }

    /**
     * The scope a write's body names
     *
     * @param array<mixed> $body
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function store(array $body): int
    {
        return $this->scope($body[self::STORE] ?? null);
    }

    /**
     * The category code a write's body names
     *
     * @param array<mixed> $body
     * @return string
     * @throws InvalidWizardRequestException
     */
    public function code(array $body): string
    {
        $code = $body[self::CODE] ?? null;
        if (!is_string($code) || $code === '') {
            $this->refuseBody('needs "code" as a category code');
        }

        return $code;
    }

    /**
     * A text field of a write's body
     *
     * @param array<mixed> $body
     * @param string $field
     * @return string
     * @throws InvalidWizardRequestException
     */
    public function text(array $body, string $field): string
    {
        $text = $body[$field] ?? null;
        if (!is_string($text)) {
            $this->refuseBody('needs "' . $field . '" as text');
        }

        return $text;
    }

    /**
     * Whether a write's body asks to offer the category
     *
     * @param array<mixed> $body
     * @return bool
     * @throws InvalidWizardRequestException
     */
    public function offered(array $body): bool
    {
        $offered = $body[self::OFFERED] ?? null;
        if (!is_bool($offered)) {
            $this->refuseBody('needs "offered" as true or false');
        }

        return $offered;
    }

    /**
     * The category codes of a write's body, in the order sent
     *
     * @param array<mixed> $body
     * @return list<string>
     * @throws InvalidWizardRequestException
     */
    public function codes(array $body): array
    {
        $codes = $body[self::CODES] ?? null;
        if (!is_array($codes) || !array_is_list($codes)) {
            $this->refuseBody('needs "codes" as a list');
        }
        $read = [];
        foreach ($codes as $code) {
            if (!is_string($code)) {
                $this->refuseBody('needs every code as text');
            }
            $read[] = $code;
        }

        return $read;
    }

    /**
     * A scope as given: the default texts or a storefront store view
     *
     * @param mixed $store
     * @return int
     * @throws InvalidWizardRequestException
     */
    private function scope(mixed $store): int
    {
        if (!is_int($store)) {
            $this->refuseBody('needs "store" as a store view id, or 0 for the default texts');
        }
        if ($store !== self::DEFAULT_STORE_ID && !$this->storefrontStores->has($store)) {
            throw new InvalidWizardRequestException(
                self::UNKNOWN_STORE,
                'The declaration is asked about a store view that has no storefront.'
            );
        }

        return $store;
    }

    /**
     * Refuse a request of the wrong shape
     *
     * @param string $problem
     * @return never
     * @throws InvalidWizardRequestException
     */
    private function refuseBody(string $problem): never
    {
        throw new InvalidWizardRequestException(
            InvalidWizardRequestException::REASON_BODY,
            'The declaration request ' . $problem . '.'
        );
    }
}
