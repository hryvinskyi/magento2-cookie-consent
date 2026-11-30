<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactProviderInterface;
use Psr\Log\LoggerInterface;

/**
 * Asks every fact provider, in the order the configuration sorts them, and keeps the first fact of each code
 *
 * A provider that throws is left out and logged with its class and the exception's message, nothing else: one
 * broken contributor never hides the rest of the status.
 */
class StatusFacts
{
    /**
     * @param LoggerInterface $logger
     * @param array<string,StatusFactProviderInterface> $statusFactProviders sorted by their sort order
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $statusFactProviders = []
    ) {
    }

    /**
     * The facts of one store view, or of every store view
     *
     * @param int|null $storeId
     * @return list<StatusFactInterface>
     */
    public function forStore(?int $storeId): array
    {
        $facts = [];
        foreach ($this->statusFactProviders as $provider) {
            try {
                $provided = $provider->facts($storeId);
            } catch (\Throwable $exception) {
                $this->logger->error('A cookie consent status fact provider failed and was left out.', [
                    'provider' => $provider::class,
                    'message' => $exception->getMessage(),
                ]);
                continue;
            }
            foreach ($provided as $fact) {
                $facts[$fact->getCode()] ??= $fact;
            }
        }

        return array_values($facts);
    }
}
