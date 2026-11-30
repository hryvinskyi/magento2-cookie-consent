<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Attention;

use Hryvinskyi\CookieConsent\Api\AttentionItemProviderInterface;
use Hryvinskyi\CookieConsent\Api\AttentionItemsInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Psr\Log\LoggerInterface;

/**
 * Asks every provider of the configuration and orders their items: by severity, then sort order, then the order in
 * which the providers are listed and each listed its items
 *
 * A provider that throws is left out and logged with its class and the exception's message, nothing else, so one
 * broken contributor never empties the list.
 */
class AttentionItems implements AttentionItemsInterface
{
    /**
     * @param LoggerInterface $logger
     * @param array<string,AttentionItemProviderInterface> $attentionItemProviders
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $attentionItemProviders = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(?int $storeId = null): array
    {
        $items = [];
        foreach ($this->attentionItemProviders as $provider) {
            try {
                $provided = $provider->items($storeId);
            } catch (\Throwable $exception) {
                $this->logger->error('A cookie consent attention item provider failed and was left out.', [
                    'provider' => $provider::class,
                    'message' => $exception->getMessage(),
                ]);
                continue;
            }
            foreach ($provided as $item) {
                $items[] = $item;
            }
        }

        $positions = array_keys($items);
        usort(
            $positions,
            static fn (int $a, int $b): int => [
                $items[$a]->getSeverity()->rank(),
                $items[$a]->getSortOrder(),
                $a,
            ] <=> [
                $items[$b]->getSeverity()->rank(),
                $items[$b]->getSortOrder(),
                $b,
            ]
        );

        return array_map(static fn (int $position): AttentionItemInterface => $items[$position], $positions);
    }
}
