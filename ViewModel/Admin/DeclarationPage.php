<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Model\Admin\Declaration\CategoryListing;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationTextHelp;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\StorefrontLinks;
use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRules;
use Hryvinskyi\CookieConsent\Model\Text\StoreLanguagesInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCountsInterface;

/**
 * What the Declaration page hands its island: the first state, so the page draws without a round trip
 *
 * The data is `{"stores": [store view], "defaultLocale", "categories": [row] for the default texts, "revision":
 * {"current", "since"}, "trackers": the number of declared trackers, "storefront": [{"store", "url"}], "limits":
 * {"name", "description", "descriptionHint"}, "textHelp": …}`. The endpoints are `categories` (`?store=`), the five
 * category writes and the revision raise, each answering as the page's first state holds them; the Trackers tab's
 * `trackers` (`?store=`), `saveTracker` and `removeTracker`; and `suggest`, which text help answers at.
 */
class DeclarationPage implements PageContentInterface
{
    /** A description past this many characters gets a hint that it is long; past the rules' limit it is refused */
    public const DESCRIPTION_HINT = 200;

    private const DEFAULT_STORE_ID = 0;

    /**
     * @param CategoryListing $listing
     * @param TrackerCountsInterface $trackerCounts
     * @param StoreViewsInterface $storeViews
     * @param StoreLanguagesInterface $languages
     * @param StorefrontLinks $storefrontLinks
     * @param DeclarationTextHelp $textHelp
     * @param DeclarationLinks $links
     */
    public function __construct(
        private readonly CategoryListing $listing,
        private readonly TrackerCountsInterface $trackerCounts,
        private readonly StoreViewsInterface $storeViews,
        private readonly StoreLanguagesInterface $languages,
        private readonly StorefrontLinks $storefrontLinks,
        private readonly DeclarationTextHelp $textHelp,
        private readonly DeclarationLinks $links
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getUrls(): array
    {
        return $this->links->endpoints();
    }

    /**
     * @inheritDoc
     */
    public function getData(): array
    {
        return $this->listing->of(self::DEFAULT_STORE_ID) + [
            'stores' => $this->storeViews->all(),
            'defaultLocale' => $this->languages->localeOf(self::DEFAULT_STORE_ID),
            'trackers' => array_sum($this->trackerCounts->countByCategory()),
            'storefront' => $this->storefrontLinks->all(),
            'limits' => [
                'name' => CategoryRules::MAX_NAME_LENGTH,
                'description' => CategoryRules::MAX_DESCRIPTION_LENGTH,
                'descriptionHint' => self::DESCRIPTION_HINT,
            ],
            'textHelp' => $this->textHelp->data(),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLoadingText(): string
    {
        return (string) __('Loading the declaration…');
    }

    /**
     * @inheritDoc
     */
    public function getFailedText(): string
    {
        return (string) __('The declaration could not be loaded. Reload the page to try again.');
    }
}
