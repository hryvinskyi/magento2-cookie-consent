<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionException;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Asks one advisor, checks its answer whoever the advisor is, and records it
 *
 * The suggestion an advisor returns is built again through the suggestion factory against the observation it was
 * asked about, so an advisor that implemented the suggestion contract itself is held to the same rules as one that
 * used the factory. Nothing the advisor returned reaches a log line: a discarded suggestion is logged with the
 * reason only, a failure with the exception's class only — an exception's message may repeat what the advisor read
 * or produced.
 */
class AdvisorConsultation implements AdvisorConsultationInterface
{
    /**
     * Each outcome to whether it carries a suggestion
     */
    private const CARRIES_SUGGESTION = [
        'suggested' => true,
        'nothing' => false,
        'unavailable' => false,
    ];

    /**
     * Each outcome to whether it spends one of the advisor's attempts for the observation
     */
    private const SPENDS_ATTEMPT = [
        'suggested' => true,
        'nothing' => true,
        'unavailable' => false,
    ];

    /**
     * @param SuggestionStoreInterface $store
     * @param SuggestionFactoryInterface $suggestions
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly SuggestionStoreInterface $store,
        private readonly SuggestionFactoryInterface $suggestions,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function consult(
        string $code,
        ObservationAdvisorInterface $advisor,
        ObservationInterface $observation,
        string $today
    ): AdviceOutcome {
        try {
            $advice = $advisor->advise($observation);
            $outcome = $advice->getOutcome();
            $suggestion = $this->carriesSuggestion($outcome)
                ? $this->checked($code, $observation, $advice->getSuggestion())
                : null;
        } catch (\Throwable $e) {
            $this->logger->error(
                'An observation advisor failed; its answer counts as nothing.',
                ['advisor' => $code, 'observation_id' => $observation->getId(), 'exception_class' => $e::class]
            );
            $outcome = AdviceOutcome::Nothing;
            $suggestion = null;
        }
        if ($suggestion === null && $this->carriesSuggestion($outcome)) {
            $outcome = AdviceOutcome::Nothing;
        }

        if (self::SPENDS_ATTEMPT[$outcome->value]) {
            $this->store->record($observation->getId(), $code, $today, $suggestion);
        }

        return $outcome;
    }

    /**
     * Whether the outcome carries a suggestion
     *
     * The two maps hold every outcome; static analysis refuses them the day an outcome is added without its entry.
     *
     * @param AdviceOutcome $outcome
     * @return bool
     */
    private function carriesSuggestion(AdviceOutcome $outcome): bool
    {
        return self::CARRIES_SUGGESTION[$outcome->value];
    }

    /**
     * The suggestion as the core builds it again; null, and logged, when it is discarded
     *
     * @param string $code the advisor's code in the pool
     * @param ObservationInterface $observation
     * @param SuggestionInterface|null $offered
     * @return SuggestionInterface|null
     */
    private function checked(
        string $code,
        ObservationInterface $observation,
        ?SuggestionInterface $offered
    ): ?SuggestionInterface {
        if ($offered === null) {
            $this->discard($code, $observation, 'it carries no suggestion');

            return null;
        }
        if ($offered->getObservationId() !== $observation->getId()) {
            $this->discard($code, $observation, 'it is for another observation');

            return null;
        }
        if ($offered->getAdvisor() !== $code) {
            $this->discard($code, $observation, 'it is in another advisor\'s name');

            return null;
        }

        try {
            return $this->suggestions->create(
                $observation,
                $code,
                $offered->getCategoryCode(),
                $offered->getPattern(),
                $offered->getConfidence(),
                $offered->isEstimated(),
                $offered->getProvider(),
                $offered->getProviderUrl(),
                $offered->getPurpose(),
                $offered->getRetention()
            );
        } catch (InvalidSuggestionException $e) {
            $this->discard($code, $observation, 'the core refuses it (' . $e->getReason()->value . ')');

            return null;
        }
    }

    /**
     * Log a suggestion that is discarded
     *
     * @param string $code
     * @param ObservationInterface $observation
     * @param string $why
     * @return void
     */
    private function discard(string $code, ObservationInterface $observation, string $why): void
    {
        $this->logger->warning(
            'A suggestion of an observation advisor is discarded because ' . $why . '; it counts as nothing.',
            ['advisor' => $code, 'observation_id' => $observation->getId()]
        );
    }
}
