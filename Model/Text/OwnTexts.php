<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

/**
 * Decides for many fields at once whether a store view shows them in its own language
 *
 * The phrases whose translation decides are translated in one call for the store view, and only when there is one;
 * so the cost does not grow with the number of fields. The default texts (store 0) are their own whenever they
 * show anything: there is nothing they could fall back to.
 */
class OwnTexts
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param OwnTextRule $rule
     * @param StoreLanguagesInterface $languages
     * @param PhraseTranslatorInterface $translator
     */
    public function __construct(
        private readonly OwnTextRule $rule,
        private readonly StoreLanguagesInterface $languages,
        private readonly PhraseTranslatorInterface $translator
    ) {
    }

    /**
     * Whether each field is the store view's own, in the order given
     *
     * @param int $storeId a store view, or 0 for the default texts
     * @param list<array{store:string,default:string,phrase:string}> $fields the store view's typed text (empty for
     *     store 0), the typed default text and the source phrase of each field
     * @return list<bool>
     * @throws StoreEnvironmentException the store view's storefront could not be entered to translate a phrase
     */
    public function of(int $storeId, array $fields): array
    {
        if ($storeId === self::DEFAULT_STORE_ID) {
            return array_map(
                fn (array $field): bool => $this->rule->isShown('', $field['default'], $field['phrase']),
                $fields
            );
        }

        $speaksDefault = $this->languages->speaksDefaultLanguage($storeId);
        $speaksSource = $this->languages->speaksSourceLanguage($storeId);
        $phrases = [];
        foreach ($fields as $field) {
            if ($this->rule->needsWording($field['store'], $field['default'], $field['phrase'], $speaksSource)) {
                $phrases[$field['phrase']] = $field['phrase'];
            }
        }
        $wording = $phrases === [] ? [] : $this->translator->inStore($storeId, array_values($phrases));

        return array_map(
            fn (array $field): bool => $this->rule->isOwn(
                $field['store'],
                $field['default'],
                $field['phrase'],
                $wording[$field['phrase']] ?? $field['phrase'],
                $speaksDefault,
                $speaksSource
            ),
            $fields
        );
    }

    /**
     * How many of the fields the store view shows, but not in its own language
     *
     * @param int $storeId a store view
     * @param list<array{store:string,default:string,phrase:string}> $fields
     * @return int
     * @throws StoreEnvironmentException
     */
    public function fallingBack(int $storeId, array $fields): int
    {
        $own = $this->of($storeId, $fields);
        $count = 0;
        foreach ($fields as $index => $field) {
            $shown = $this->rule->isShown($field['store'], $field['default'], $field['phrase']);
            $count += $shown && !$own[$index] ? 1 : 0;
        }

        return $count;
    }
}
