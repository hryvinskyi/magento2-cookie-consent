<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreIdsInterface;

/**
 * Answers one request to suggest a purpose for a tracker: `{"store", "name", "kind", "provider", "initiatorHost",
 * "category", "purpose"}` in, `{"outcome", "text"?, "category"?, "provider"?, "providerUrl"?, "retention"?,
 * "reason"?}` out
 *
 * The body is what the admin's drawer holds of the tracker: the declared pattern or the observed name, where it
 * stores, who sets it, the host of the script that set it, its category and the purpose it already has in the default
 * language; every field but the name and the kind may be empty. `store` is the store view whose language to write
 * in, 0 for the default texts. The answer's `outcome` is the text help's outcome code; the fields after it are there
 * only when the text help suggested them, `reason` only when it did not and gave one. A name that is empty, a kind or
 * a store that does not exist, or a body of another shape is refused as `body`, `unknown_kind` or `unknown_store`.
 * Nothing is stored and the texts are never logged: they are a person's draft.
 */
class TextSuggestion
{
    public const REASON_UNKNOWN_KIND = 'unknown_kind';
    public const REASON_UNKNOWN_STORE = 'unknown_store';

    private const OPTIONAL_TEXTS = ['provider', 'initiatorHost', 'category', 'purpose'];

    /**
     * @param TextHelpInterface $textHelp
     * @param TextHelpDraftFactoryInterface $drafts
     * @param StoreIdsInterface $storeIds
     */
    public function __construct(
        private readonly TextHelpInterface $textHelp,
        private readonly TextHelpDraftFactoryInterface $drafts,
        private readonly StoreIdsInterface $storeIds
    ) {
    }

    /**
     * Suggest what the body asks for and answer the outcome
     *
     * @param array<mixed> $body the decoded request body
     * @return array<string, string>
     * @throws InvalidWizardRequestException
     */
    public function answer(array $body): array
    {
        $name = $body['name'] ?? null;
        $kind = $body['kind'] ?? null;
        $store = $body['store'] ?? null;
        if (!is_string($name) || trim($name) === '' || !is_string($kind) || !is_int($store)) {
            throw new InvalidWizardRequestException(
                InvalidWizardRequestException::REASON_BODY,
                'A suggestion needs "name" and "kind" as text and "store" as a store id.'
            );
        }
        $storageKind = StorageKind::tryFrom($kind) ?? throw new InvalidWizardRequestException(
            self::REASON_UNKNOWN_KIND,
            sprintf('"%s" is no storage kind.', $kind)
        );
        if (!in_array($store, $this->storeIds->all(), true)) {
            throw new InvalidWizardRequestException(
                self::REASON_UNKNOWN_STORE,
                sprintf('A suggestion for store %d names a store that does not exist.', $store)
            );
        }
        $optional = [];
        foreach (self::OPTIONAL_TEXTS as $field) {
            $value = $body[$field] ?? '';
            if (!is_string($value)) {
                throw new InvalidWizardRequestException(
                    InvalidWizardRequestException::REASON_BODY,
                    sprintf('A suggestion needs "%s" as text.', $field)
                );
            }
            $optional[$field] = trim($value);
        }

        $result = $this->textHelp->suggest(
            $this->drafts->create(
                trim($name),
                $storageKind,
                $optional['provider'],
                $optional['initiatorHost'],
                $optional['category'],
                $optional['purpose']
            ),
            $store
        );

        return $this->answerOf($result);
    }

    /**
     * The answer for a result: what was suggested when it answered, else the reason if it gave one
     *
     * @param TextHelpResultInterface $result
     * @return array<string, string>
     */
    private function answerOf(TextHelpResultInterface $result): array
    {
        $answer = ['outcome' => $result->getOutcome()->value];
        if (!$result->getOutcome()->isAnswered()) {
            return $result->getReason() === '' ? $answer : $answer + ['reason' => $result->getReason()];
        }
        $suggested = [
            'text' => $result->getText(),
            'category' => $result->getCategoryCode(),
            'provider' => $result->getProvider(),
            'providerUrl' => $result->getProviderUrl(),
            'retention' => $result->getRetention(),
        ];

        return $answer + array_filter($suggested, static fn (string $value): bool => $value !== '');
    }
}
