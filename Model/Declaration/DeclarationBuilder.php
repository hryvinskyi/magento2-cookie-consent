<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreCategoriesInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;

/**
 * Groups the stored trackers under the store's active categories and words them for the store
 *
 * The categories, their order and their wording are the store's policy's own (StoreCategoriesInterface), so the
 * declaration never names a category differently from the choice a visitor makes. Every active category is
 * listed, also one without trackers; a tracker of an inactive or missing category is left out. A tracker declared
 * without a person and not yet reviewed is shown like any other.
 *
 * A tracker the store sets itself is named by the name the store goes by on the store view (StoreProviderInterface).
 * Within a category the trackers go by that provider, ignoring case, a tracker without a provider last, then by
 * pattern, then by storage kind; the order is part of the snapshot, so it never depends on the database's order or
 * on a locale.
 *
 * Each text field is the store's text, else the default text, else the tracker's phrase as the store's storefront
 * translates it, else empty. The phrases that fields actually fall through to are translated in one call per
 * store; none, and the translator is not asked.
 *
 * A row a save could not have written — an unknown storage kind, a pattern outside the grammar — was edited by
 * hand and is left out, as the cookie guard leaves it out of what it declares.
 *
 * @phpstan-type Entry array{
 *     pattern: string, kind: StorageKind, provider: string, provider_url: string,
 *     purpose: string, purpose_phrase: string, retention: string, retention_phrase: string
 * }
 */
class DeclarationBuilder implements DeclarationBuilderInterface
{
    /**
     * @param StorefrontStoresInterface $stores
     * @param StoreCategoriesInterface $categories
     * @param DeclarationRowsInterface $rows
     * @param TrackerPatternFactoryInterface $patterns
     * @param PhraseTranslatorInterface $translator
     * @param DeclarationTrackerFactoryInterface $trackerFactory
     * @param DeclarationCategoryFactoryInterface $categoryFactory
     * @param DeclarationDataFactoryInterface $declarationFactory
     * @param StoreProviderInterface $storeProvider
     */
    public function __construct(
        private readonly StorefrontStoresInterface $stores,
        private readonly StoreCategoriesInterface $categories,
        private readonly DeclarationRowsInterface $rows,
        private readonly TrackerPatternFactoryInterface $patterns,
        private readonly PhraseTranslatorInterface $translator,
        private readonly DeclarationTrackerFactoryInterface $trackerFactory,
        private readonly DeclarationCategoryFactoryInterface $categoryFactory,
        private readonly DeclarationDataFactoryInterface $declarationFactory,
        private readonly StoreProviderInterface $storeProvider
    ) {
    }

    /**
     * @inheritDoc
     */
    public function build(int $storeId): DeclarationDataInterface
    {
        if (!$this->stores->has($storeId)) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::UnknownStore, $storeId);
        }

        try {
            return $this->declaration($storeId);
        } catch (StoreEnvironmentException $e) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::StoreEnvironment, $storeId, $e);
        } catch (InvalidPolicyException $e) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId, $e);
        }
    }

    /**
     * Build the declaration
     *
     * @param int $storeId
     * @return DeclarationDataInterface
     * @throws StoreEnvironmentException
     * @throws InvalidPolicyException
     */
    private function declaration(int $storeId): DeclarationDataInterface
    {
        $categories = $this->categories->forStore($storeId);
        $active = [];
        foreach ($categories as $category) {
            $active[$category->getCode()] = true;
        }

        $entries = [];
        $phrases = [];
        foreach ($this->rows->forStore($storeId) as $row) {
            $kind = StorageKind::tryFrom($row['storage_kind']);
            if (!isset($active[$row['category_code']]) || $kind === null || !$this->isPattern($row['pattern'])) {
                continue;
            }
            $purpose = $this->typed($row['store_purpose'], $row['default_purpose']);
            $retention = $this->typed($row['store_retention'], $row['default_retention']);
            if ($purpose === '' && $row['purpose_phrase'] !== '') {
                $phrases[] = $row['purpose_phrase'];
            }
            if ($retention === '' && $row['retention_phrase'] !== '') {
                $phrases[] = $row['retention_phrase'];
            }
            $entries[$row['category_code']][] = [
                'pattern' => $row['pattern'],
                'kind' => $kind,
                'provider' => $this->storeProvider->shown($row['provider'], $storeId),
                'provider_url' => $row['provider_url'],
                'purpose' => $purpose,
                'purpose_phrase' => $row['purpose_phrase'],
                'retention' => $retention,
                'retention_phrase' => $row['retention_phrase'],
            ];
        }

        $wording = $phrases === []
            ? []
            : $this->translator->inStore($storeId, array_values(array_unique($phrases)));

        $declared = [];
        foreach ($categories as $category) {
            $declared[] = $this->category($category, $entries[$category->getCode()] ?? [], $wording);
        }

        return $this->declarationFactory->create($declared);
    }

    /**
     * A category of the declaration with its trackers in display order, each worded
     *
     * @param PolicyCategoryInterface $category
     * @param list<Entry> $entries
     * @param array<string,string> $wording
     * @return DeclarationCategoryInterface
     * @throws InvalidPolicyException
     */
    private function category(
        PolicyCategoryInterface $category,
        array $entries,
        array $wording
    ): DeclarationCategoryInterface {
        usort(
            $entries,
            static fn (array $a, array $b): int => ($a['provider'] === '') <=> ($b['provider'] === '')
                ?: strcmp(mb_strtolower($a['provider'], 'UTF-8'), mb_strtolower($b['provider'], 'UTF-8'))
                ?: strcmp($a['pattern'], $b['pattern'])
                ?: strcmp($a['kind']->value, $b['kind']->value)
        );

        $trackers = [];
        foreach ($entries as $entry) {
            $trackers[] = $this->tracker($entry, $wording);
        }

        return $this->categoryFactory->create(
            $category->getCode(),
            $category->isEssential(),
            $category->getName(),
            $category->getDescription(),
            $trackers
        );
    }

    /**
     * A tracker of the declaration, a field left empty by both texts worded by its translated phrase
     *
     * @param Entry $entry
     * @param array<string,string> $wording
     * @return DeclarationTrackerInterface
     */
    private function tracker(array $entry, array $wording): DeclarationTrackerInterface
    {
        return $this->trackerFactory->create(
            $entry['pattern'],
            $entry['kind'],
            $entry['provider'],
            $entry['provider_url'],
            $entry['purpose'] !== '' ? $entry['purpose'] : $this->worded($entry['purpose_phrase'], $wording),
            $entry['retention'] !== '' ? $entry['retention'] : $this->worded($entry['retention_phrase'], $wording)
        );
    }

    /**
     * The store's text if it sets the field, else the default text's; empty when neither does
     *
     * @param string $store
     * @param string $default
     * @return string
     */
    private function typed(string $store, string $default): string
    {
        return $store !== '' ? $store : $default;
    }

    /**
     * The translated wording of a phrase; an empty phrase stays empty
     *
     * @param string $phrase
     * @param array<string,string> $wording
     * @return string
     */
    private function worded(string $phrase, array $wording): string
    {
        return $phrase === '' ? '' : ($wording[$phrase] ?? $phrase);
    }

    /**
     * Whether a stored pattern is in the tracker-pattern grammar
     *
     * @param string $pattern
     * @return bool
     */
    private function isPattern(string $pattern): bool
    {
        try {
            $this->patterns->create($pattern);
        } catch (InvalidPatternException) {
            return false;
        }

        return true;
    }
}
