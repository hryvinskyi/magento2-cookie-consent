<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Api\TextHelpAvailabilityFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpProviderInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpResultFactoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Text help through the first provider of the pool, its answers cleaned
 *
 * The pool is the `textHelpProviders` argument, which the container hands over ordered by the items' `sortOrder`;
 * the first item that is a provider is the only one asked. An item that is not a provider is left out and logged as
 * critical with its name in the pool. The pool is read once per process: it comes from the container's
 * configuration, which does not change while a process runs.
 *
 * Nothing here throws: whatever the provider (or the cleaning of its answer) throws is logged with the operation,
 * the exception's class and its message — never a text — and answered as failed, as a paused action without a
 * reason, or as no presentation.
 */
class TextHelp implements TextHelpInterface
{
    /**
     * @var TextHelpProviderInterface|null
     */
    private ?TextHelpProviderInterface $provider = null;

    /**
     * @var bool
     */
    private bool $resolved = false;

    /**
     * @param AnswerSanitiserInterface $sanitiser
     * @param TextHelpResultFactoryInterface $results
     * @param TextHelpAvailabilityFactoryInterface $availabilities
     * @param LoggerInterface $logger
     * @param array<array-key,mixed> $textHelpProviders the providers any module contributes, by sort order
     */
    public function __construct(
        private readonly AnswerSanitiserInterface $sanitiser,
        private readonly TextHelpResultFactoryInterface $results,
        private readonly TextHelpAvailabilityFactoryInterface $availabilities,
        private readonly LoggerInterface $logger,
        private readonly array $textHelpProviders = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isPresent(): bool
    {
        return $this->provider() !== null;
    }

    /**
     * @inheritDoc
     */
    public function presentation(TextHelpPlace $place): ?TextHelpPresentationInterface
    {
        $provider = $this->provider();
        if ($provider === null) {
            return null;
        }
        try {
            return $provider->presentation($place);
        } catch (\Throwable $e) {
            $this->failed('presentation', $e);

            return null;
        }
    }

    /**
     * @inheritDoc
     */
    public function availability(TextHelpAction $action): TextHelpAvailabilityInterface
    {
        $provider = $this->provider();
        if ($provider === null) {
            return $this->availabilities->notConfigured();
        }
        try {
            return $provider->availability($action);
        } catch (\Throwable $e) {
            $this->failed('availability', $e);

            return $this->availabilities->paused();
        }
    }

    /**
     * @inheritDoc
     */
    public function suggest(TextHelpDraftInterface $draft, int $storeId): TextHelpResultInterface
    {
        $provider = $this->provider();
        if ($provider === null) {
            return $this->results->unanswered(TextHelpOutcome::NotConfigured);
        }
        try {
            return $this->sanitiser->suggestion($provider->suggest($draft, $storeId));
        } catch (\Throwable $e) {
            $this->failed('suggest', $e);

            return $this->results->unanswered(TextHelpOutcome::Failed);
        }
    }

    /**
     * @inheritDoc
     */
    public function translate(
        string $text,
        TextHelpTextKind $kind,
        int $fromStoreId,
        int $toStoreId
    ): TextHelpResultInterface {
        $provider = $this->provider();
        if ($provider === null) {
            return $this->results->unanswered(TextHelpOutcome::NotConfigured);
        }
        try {
            return $this->sanitiser->translation(
                $provider->translate($text, $kind, $fromStoreId, $toStoreId),
                $kind
            );
        } catch (\Throwable $e) {
            $this->failed('translate', $e);

            return $this->results->unanswered(TextHelpOutcome::Failed);
        }
    }

    /**
     * The first provider of the pool; null when it holds none
     *
     * @return TextHelpProviderInterface|null
     */
    private function provider(): ?TextHelpProviderInterface
    {
        if ($this->resolved) {
            return $this->provider;
        }
        $this->resolved = true;
        foreach ($this->textHelpProviders as $name => $provider) {
            if ($provider instanceof TextHelpProviderInterface) {
                return $this->provider = $provider;
            }
            $this->logger->critical(
                'A text help provider is left out because it is not a text help provider: ' . $name,
                ['provider' => (string) $name]
            );
        }

        return null;
    }

    /**
     * Log a call that failed, without any text it carried
     *
     * @param string $operation
     * @param \Throwable $exception
     * @return void
     */
    private function failed(string $operation, \Throwable $exception): void
    {
        $this->logger->error(
            'Text help failed; the request is answered without it.',
            [
                'operation' => $operation,
                'exception_class' => $exception::class,
                'exception_message' => $exception->getMessage(),
            ]
        );
    }
}
