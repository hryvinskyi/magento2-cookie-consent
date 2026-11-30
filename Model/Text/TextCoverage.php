<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TextCoverageInterface;
use Hryvinskyi\CookieConsent\Api\TextCoverageSourceInterface;

/**
 * Applies the own-text rule to one tracker, and counts every part's texts per store view through the part pool
 *
 * The parts come from the `textCoverageSources` argument, in its order. Each part is a coverage source with a code
 * of its own; a pool item that is not one, or a code given twice, fails when the coverage is built, rather than
 * miscounting later.
 */
class TextCoverage implements TextCoverageInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @var list<TextCoverageSourceInterface>
     */
    private readonly array $sources;

    /**
     * @param OwnTexts $ownTexts
     * @param StoreLanguagesInterface $languages
     * @param StoreCoverageFactoryInterface $coverages
     * @param array<array-key,mixed> $textCoverageSources
     * @throws \InvalidArgumentException a pool item that is no coverage source, or two with one code
     */
    public function __construct(
        private readonly OwnTexts $ownTexts,
        private readonly StoreLanguagesInterface $languages,
        private readonly StoreCoverageFactoryInterface $coverages,
        array $textCoverageSources = []
    ) {
        $sources = [];
        $codes = [];
        foreach ($textCoverageSources as $name => $source) {
            if (!$source instanceof TextCoverageSourceInterface) {
                throw new \InvalidArgumentException(
                    'The text coverage part "' . $name . '" does not implement '
                    . TextCoverageSourceInterface::class . '.'
                );
            }
            if (isset($codes[$source->code()])) {
                throw new \InvalidArgumentException(
                    'Two text coverage parts have the code "' . $source->code() . '".'
                );
            }
            $codes[$source->code()] = true;
            $sources[] = $source;
        }
        $this->sources = $sources;
    }

    /**
     * @inheritDoc
     *
     * @throws StoreEnvironmentException the store view's storefront could not be entered to translate the phrase
     */
    public function trackerHasOwnText(TrackerInterface $tracker, int $storeId): bool
    {
        $field = [
            'store' => $storeId === self::DEFAULT_STORE_ID ? '' : ($tracker->getText($storeId)?->getPurpose() ?? ''),
            'default' => $tracker->getText(self::DEFAULT_STORE_ID)?->getPurpose() ?? '',
            'phrase' => $tracker->getPurposePhrase(),
        ];

        return $this->ownTexts->of($storeId, [$field])[0];
    }

    /**
     * @inheritDoc
     *
     * @throws StoreEnvironmentException
     */
    public function storesShowingOtherLanguage(): array
    {
        $coverages = [];
        foreach ($this->languages->storeLocales() as $storeId => $locale) {
            if ($this->languages->speaksDefaultLanguage($storeId)) {
                continue;
            }
            $missing = [];
            foreach ($this->sources as $source) {
                $missing[$source->code()] = $source->missing($storeId);
            }
            $coverage = $this->coverages->create($storeId, $locale, $missing);
            if ($coverage->getMissing() > 0) {
                $coverages[] = $coverage;
            }
        }

        return $coverages;
    }
}
