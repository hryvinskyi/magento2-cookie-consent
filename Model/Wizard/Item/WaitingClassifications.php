<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDecisionInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Declares the waiting names the trackers item classifies, each through the inbox's own declaration, one transaction
 * each, stamped with the acting admin user
 *
 * The tracker's pattern is the catalogue's suggested one when the catalogue has a suggestion for the name, otherwise
 * exactly the observed name. The step never holds back the host that wrote the name: blocking rules are the Blocking
 * step's. A name no longer waiting — declared meanwhile, removed, or decided by another person — is answered
 * "already"; a refusal of the tracker rules carries their reason.
 *
 * @phpstan-import-type Classification from TrackerEdits
 * @phpstan-import-type IdOutcome from TrackerCategoryChanges
 */
class WaitingClassifications
{
    /**
     * @param ObservationDecisionInterface $decisions
     * @param ObservationDraftFactoryInterface $drafts
     * @param SuggestionRepositoryInterface $suggestions
     */
    public function __construct(
        private readonly ObservationDecisionInterface $decisions,
        private readonly ObservationDraftFactoryInterface $drafts,
        private readonly SuggestionRepositoryInterface $suggestions
    ) {
    }

    /**
     * Declare each classified name, one outcome per classification in the order given
     *
     * @param list<Classification> $classifications
     * @param string $actor the acting admin user's name, never empty
     * @return list<IdOutcome>
     * @throws CouldNotSaveException a name could not be stored; the ones before it stay declared
     * @throws \InvalidArgumentException the actor is empty
     */
    public function classify(array $classifications, string $actor): array
    {
        $outcomes = [];
        foreach ($classifications as $classification) {
            $outcomes[] = ['id' => $classification['id']]
                + $this->outcome($this->declare($classification, $actor));
        }

        return $outcomes;
    }

    /**
     * Declare one name
     *
     * @param Classification $classification
     * @param string $actor
     * @return DeclareOutcomeInterface
     * @throws CouldNotSaveException
     */
    private function declare(array $classification, string $actor): DeclareOutcomeInterface
    {
        $suggestion = $this->catalogueSuggestion($classification['id']);
        $sameProvider = $suggestion !== null && $suggestion->getProvider() === $classification['provider'];
        $draft = $this->drafts->create(
            $classification['category'],
            $suggestion?->getPattern() ?? '',
            $classification['provider'],
            $sameProvider ? $suggestion->getProviderUrl() : '',
            $classification['purpose'],
            $classification['keptFor']
        );

        return $this->decisions->declare($classification['id'], $draft, $actor);
    }

    /**
     * The catalogue's suggestion for the observation; null when it has none
     *
     * @param int $observationId
     * @return SuggestionInterface|null
     */
    private function catalogueSuggestion(int $observationId): ?SuggestionInterface
    {
        try {
            return $this->suggestions->get($observationId, TrackerInterface::ORIGIN_CATALOG);
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * The row's outcome for how the declaration ended
     *
     * @param DeclareOutcomeInterface $declared
     * @return array{outcome: string, reason: string|null}
     */
    private function outcome(DeclareOutcomeInterface $declared): array
    {
        $result = $declared->getResult();
        $outcome = match ($result) {
            DeclareResult::Declared => RowOutcome::Saved,
            DeclareResult::AlreadyDeclared, DeclareResult::Gone, DeclareResult::NotWaiting => RowOutcome::Already,
            default => RowOutcome::Refused,
        };
        if ($outcome !== RowOutcome::Refused) {
            return ['outcome' => $outcome->value, 'reason' => null];
        }

        $detail = $declared->getRefusalDetail();

        return ['outcome' => $outcome->value, 'reason' => $detail !== '' ? $detail : $result->value];
    }
}
