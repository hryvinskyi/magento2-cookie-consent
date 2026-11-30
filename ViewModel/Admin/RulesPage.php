<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesListing;

/**
 * What the Blocking rules page hands its island: the first state, so the page draws without a round trip
 *
 * The data is the listing — `{"rules": [row], "contributed": [row], "uncovered": [host], "categories": [category],
 * "howItWorks": [sentence], "days", "staleDays"}`, see RulesListing — and `"links": {"setup", "observed"}`: the pages
 * the admin may open, null for one it may not. The endpoints are `list`, `save`, `toggle`, `category` and `delete`,
 * each answering as the page's first state holds the listing.
 */
class RulesPage implements PageContentInterface
{
    /**
     * @param RulesListing $listing
     * @param RulesLinks $links
     */
    public function __construct(
        private readonly RulesListing $listing,
        private readonly RulesLinks $links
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
        return $this->listing->of() + ['links' => $this->links->pages()];
    }

    /**
     * @inheritDoc
     */
    public function getLoadingText(): string
    {
        return (string) __('Loading the blocking rules…');
    }

    /**
     * @inheritDoc
     */
    public function getFailedText(): string
    {
        return (string) __('The blocking rules could not be loaded. Reload the page to try again.');
    }
}
