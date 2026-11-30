<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Api\AttentionItemsInterface;
use Hryvinskyi\CookieConsent\Api\ConsentOverviewInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\ChoicesPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\StatusPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;

/**
 * What the Overview page hands its island: the first state, so the page draws without a round trip
 *
 * The data is `{"stores": [store view], "links": {setup, observed, records, settings}, "status": status card,
 * "attention": [item], "choices": the choices of the last 7 days over every store view}`; the endpoints are `choices`
 * (`?days=&store=`) and `status` (`?store=`), both answering what this first state holds for another period or store
 * view.
 */
class OverviewPage implements PageContentInterface
{
    /** The period the page opens on */
    public const FIRST_PERIOD = 7;

    /**
     * @param ConsentOverviewInterface $overview
     * @param ConsentStatusInterface $status
     * @param AttentionItemsInterface $attention
     * @param ChoicesPresenter $choicesPresenter
     * @param StatusPresenter $statusPresenter
     * @param StoreViewsInterface $storeViews
     * @param OverviewLinks $links
     */
    public function __construct(
        private readonly ConsentOverviewInterface $overview,
        private readonly ConsentStatusInterface $status,
        private readonly AttentionItemsInterface $attention,
        private readonly ChoicesPresenter $choicesPresenter,
        private readonly StatusPresenter $statusPresenter,
        private readonly StoreViewsInterface $storeViews,
        private readonly OverviewLinks $links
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
        return [
            'stores' => $this->storeViews->all(),
            'links' => $this->links->pages(),
            'status' => $this->statusPresenter->status($this->status->forStore()),
            'attention' => $this->statusPresenter->attention($this->attention->forStore()),
            'choices' => $this->choicesPresenter->present($this->overview->choices(self::FIRST_PERIOD)),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLoadingText(): string
    {
        return (string) __('Loading the overview…');
    }

    /**
     * @inheritDoc
     */
    public function getFailedText(): string
    {
        return (string) __('The overview could not be loaded. Reload the page to try again.');
    }
}
