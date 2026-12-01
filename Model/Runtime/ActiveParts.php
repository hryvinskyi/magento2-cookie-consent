<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Psr\Log\LoggerInterface;

/**
 * Asks every declared part whether the store's page starts it and for its slice, and keeps the parts that answer
 *
 * A part that throws, or hands back a slice that is not plain JSON data, is left out of the active parts and logged:
 * the slice is printed into a page the page cache shares, so nothing but data may reach it. Whether leaving a part
 * out leaves a usable runtime is asked of RequiredPartsInterface by whoever needs a store's runtime.
 */
class ActiveParts implements ActivePartsInterface
{
    /** How deep a slice may nest; the browser's parser refuses anything deeper */
    private const MAX_DEPTH = 32;

    /**
     * @param PartPoolInterface $pool
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly PartPoolInterface $pool,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): array
    {
        $active = [];
        foreach ($this->pool->parts() as $code => $part) {
            try {
                if (!$part->isActive($storeId)) {
                    continue;
                }
                $slice = $part->config($storeId);
            } catch (\Throwable $e) {
                $this->logger->error(
                    'The consent runtime part "' . $code . '" failed and is left out of the page.',
                    ['store' => $storeId, 'exception' => $e]
                );
                continue;
            }
            if (!$this->isData($slice, 0)) {
                $this->logger->error(
                    'The settings of the consent runtime part "' . $code . '" are not plain JSON data; the part is ' .
                    'left out of the page.',
                    ['store' => $storeId]
                );
                continue;
            }
            $active[$code] = ['part' => $part, 'slice' => $slice];
        }

        return $active;
    }

    /**
     * Whether a value is plain JSON data
     *
     * Null, a boolean, an integer, a finite float, a UTF-8 string, or an array of them with string or integer keys,
     * nested no deeper than the browser accepts.
     *
     * @param mixed $value
     * @param int $depth
     * @return bool
     */
    private function isData(mixed $value, int $depth): bool
    {
        if ($value === null || is_bool($value) || is_int($value)) {
            return true;
        }
        if (is_float($value)) {
            return is_finite($value);
        }
        if (is_string($value)) {
            return mb_check_encoding($value, 'UTF-8');
        }
        if (!is_array($value) || $depth >= self::MAX_DEPTH) {
            return false;
        }
        foreach ($value as $key => $item) {
            if ((is_string($key) && !mb_check_encoding($key, 'UTF-8')) || !$this->isData($item, $depth + 1)) {
                return false;
            }
        }

        return true;
    }
}
