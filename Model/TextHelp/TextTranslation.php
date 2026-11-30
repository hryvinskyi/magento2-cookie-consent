<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreIdsInterface;

/**
 * Answers one request to translate a text: `{"text", "kind", "from", "to"}` in, `{"outcome", "text"?, "reason"?}` out
 *
 * `kind` is a text kind's value (`banner_title`, `category_name`, ...), `from` and `to` are store ids, 0 for the
 * default texts. The answer's `outcome` is the text help's outcome code; `text` is there only when the text was
 * translated, `reason` only when it was not and the text help gave one. A kind or a store that does not exist is
 * refused as `unknown_kind` or `unknown_store`, a body of another shape as `body`. Nothing is stored and the texts
 * are never logged: they are a person's draft.
 */
class TextTranslation
{
    public const REASON_UNKNOWN_KIND = 'unknown_kind';
    public const REASON_UNKNOWN_STORE = 'unknown_store';

    /**
     * @param TextHelpInterface $textHelp
     * @param StoreIdsInterface $storeIds
     */
    public function __construct(
        private readonly TextHelpInterface $textHelp,
        private readonly StoreIdsInterface $storeIds
    ) {
    }

    /**
     * Translate the text the body carries and answer the outcome
     *
     * @param array<mixed> $body the decoded request body
     * @return array{outcome: string, text?: string, reason?: string}
     * @throws InvalidWizardRequestException
     */
    public function answer(array $body): array
    {
        $text = $body['text'] ?? null;
        $kind = $body['kind'] ?? null;
        $from = $body['from'] ?? null;
        $to = $body['to'] ?? null;
        if (!is_string($text) || !is_string($kind) || !is_int($from) || !is_int($to)) {
            throw new InvalidWizardRequestException(
                InvalidWizardRequestException::REASON_BODY,
                'A translation needs "text" and "kind" as text, "from" and "to" as store ids.'
            );
        }
        $textKind = TextHelpTextKind::tryFrom($kind) ?? throw new InvalidWizardRequestException(
            self::REASON_UNKNOWN_KIND,
            sprintf('"%s" is no kind of text.', $kind)
        );
        $stores = $this->storeIds->all();
        if (!in_array($from, $stores, true) || !in_array($to, $stores, true)) {
            throw new InvalidWizardRequestException(
                self::REASON_UNKNOWN_STORE,
                sprintf('A translation from store %d to store %d names a store that does not exist.', $from, $to)
            );
        }

        $result = $this->textHelp->translate($text, $textKind, $from, $to);
        $answer = ['outcome' => $result->getOutcome()->value];
        if ($result->getOutcome()->isAnswered()) {
            return $answer + ['text' => $result->getText()];
        }

        return $result->getReason() === '' ? $answer : $answer + ['reason' => $result->getReason()];
    }
}
