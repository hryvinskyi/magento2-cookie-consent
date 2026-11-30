<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\CollectionState;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedListing;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedTextHelp;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleCategories;
use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;
use Magento\Framework\App\RequestInterface;

/**
 * What the Observed page hands its island: the first state, so the page draws without a round trip
 *
 * The data is `{"tab", "flagged", "listing": the first page of that tab, "counts", "categories": [{"code", "name",
 * "essential"}], "collection": {"on", "sampleEvery", "keepDays"}, "stores": [{"id", "name"}], "textHelp",
 * "permissions": {"startCollecting", "raise"}, "links": {"settings", "declaration"}, "revision", "pageSize"}`. The
 * page opens on the tab and the filter its address asks for (`?tab=declared`, `?flagged=1`), the waiting names
 * otherwise. The endpoints are the list, the seven acts on observations and trackers, text help's suggestion and the
 * revision raise.
 */
class ObservedPage implements PageContentInterface
{
    /**
     * @param RequestInterface $request The request that opened the page
     * @param ObservedRequest $requests
     * @param ObservedListing $listing
     * @param RuleCategories $categories
     * @param CollectionState $collection
     * @param StoreViewsInterface $storeViews
     * @param ObservedTextHelp $textHelp
     * @param ObservedPermissions $permissions
     * @param ObservedLinks $links
     * @param PolicyRevisionInterface $policyRevision
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ObservedRequest $requests,
        private readonly ObservedListing $listing,
        private readonly RuleCategories $categories,
        private readonly CollectionState $collection,
        private readonly StoreViewsInterface $storeViews,
        private readonly ObservedTextHelp $textHelp,
        private readonly ObservedPermissions $permissions,
        private readonly ObservedLinks $links,
        private readonly PolicyRevisionInterface $policyRevision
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
        $start = $this->requests->start($this->request);
        $stores = [];
        foreach ($this->storeViews->all() as $store) {
            $stores[] = ['id' => $store['id'], 'name' => $store['name']];
        }

        return [
            'tab' => $start['tab']->value,
            'flagged' => $start['flagged'],
            ...$this->listing->page($this->requests->firstPage($start['tab'], $start['flagged'])),
            'categories' => $this->categories->all(),
            'collection' => $this->collection->state(),
            'stores' => $stores,
            'textHelp' => $this->textHelp->data(),
            'permissions' => [
                'startCollecting' => $this->permissions->mayStartCollecting(),
                'raise' => $this->permissions->mayRaise(),
            ],
            'links' => $this->links->pages(),
            'revision' => $this->policyRevision->current(),
            'pageSize' => ObservedRequest::PAGE_SIZE,
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLoadingText(): string
    {
        return (string) __('Loading what browsers reported…');
    }

    /**
     * @inheritDoc
     */
    public function getFailedText(): string
    {
        return (string) __('The observed trackers could not be loaded. Reload the page to try again.');
    }
}
