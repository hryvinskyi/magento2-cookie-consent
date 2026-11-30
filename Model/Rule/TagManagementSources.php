<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Api\TagManagementSourceInterface;
use Psr\Log\LoggerInterface;

/**
 * The modules that load tags on the storefront themselves: the `sources` argument, keyed by name, in its order
 *
 * The core declares the pool empty; a bridge adds its item in a global di.xml. One source's fault is not the page's:
 * an item that is no tag management source, or a source that throws, is left out and logged as critical with its
 * name; the other sources still count.
 */
class TagManagementSources
{
    /**
     * @param LoggerInterface $logger
     * @param array<array-key,mixed> $sources the pool, from any module, in its order
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $sources = []
    ) {
    }

    /**
     * What the sources load on a storefront store view, in pool order; a source that loads nothing there is left out
     *
     * @param int $storeId
     * @return list<TagManagementInterface>
     */
    public function forStore(int $storeId): array
    {
        $managements = [];
        foreach ($this->sources as $name => $source) {
            if (!$source instanceof TagManagementSourceInterface) {
                $this->skip((string) $name, 'it is not a ' . TagManagementSourceInterface::class);
                continue;
            }
            try {
                $management = $source->forStore($storeId);
            } catch (\Throwable $e) {
                $this->skip((string) $name, 'it failed', $e);
                continue;
            }
            if ($management !== null) {
                $managements[] = $management;
            }
        }

        return $managements;
    }

    /**
     * Log a source that is left out
     *
     * @param string $name
     * @param string $why
     * @param \Throwable|null $exception
     * @return void
     */
    private function skip(string $name, string $why, ?\Throwable $exception = null): void
    {
        $context = ['source' => $name];
        if ($exception !== null) {
            $context['exception'] = $exception;
        }
        $this->logger->critical('A tag management source is left out because ' . $why . ': ' . $name, $context);
    }
}
