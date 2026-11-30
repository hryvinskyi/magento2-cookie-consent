<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Api\ConsentRecordSearchInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordExportPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordNoticePresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordPagePresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Records\SignedInAdmin;
use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;

/**
 * What the Records page hands its island: the newest records, so the page draws without a round trip, and what the
 * page needs to word and to offer
 *
 * The data is `{"stores": [store view], "methods": [the decision methods in the order the choice filter lists them],
 * "page": the first page of every record, test-mode records left out, "pageSize": n, "notice": the facts of the notice
 * under the list, "live": whether the banner is on anywhere, "permissions": {"export": bool, "delete": bool},
 * "export": the signed-in admin's latest export that is neither cancelled nor expired, or null, "links": {"rules":
 * the setup wizard or null}}`. The endpoints are the page's search, find, detail, PDF, delete and four export
 * addresses.
 */
class RecordsPage implements PageContentInterface
{
    /** The choice filter's methods, in the order the page lists them */
    private const METHODS = [
        DecisionMethod::AcceptAll,
        DecisionMethod::Custom,
        DecisionMethod::RejectAll,
        DecisionMethod::PrivacySignal,
        DecisionMethod::Withdraw,
    ];

    /**
     * @param ConsentRecordSearchInterface $search
     * @param RecordsRequest $requests
     * @param RecordPagePresenter $pagePresenter
     * @param RecordNoticePresenter $noticePresenter
     * @param RecordExportInterface $exports
     * @param RecordExportPresenter $exportPresenter
     * @param ConsentStatusInterface $status
     * @param StoreViewsInterface $storeViews
     * @param RecordsPermissions $permissions
     * @param RecordsLinks $links
     * @param SignedInAdmin $admin
     */
    public function __construct(
        private readonly ConsentRecordSearchInterface $search,
        private readonly RecordsRequest $requests,
        private readonly RecordPagePresenter $pagePresenter,
        private readonly RecordNoticePresenter $noticePresenter,
        private readonly RecordExportInterface $exports,
        private readonly RecordExportPresenter $exportPresenter,
        private readonly ConsentStatusInterface $status,
        private readonly StoreViewsInterface $storeViews,
        private readonly RecordsPermissions $permissions,
        private readonly RecordsLinks $links,
        private readonly SignedInAdmin $admin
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
     *
     * @throws \Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException never for the page's own
     *     first filters
     */
    public function getData(): array
    {
        $mayExport = $this->permissions->mayExport();
        $latest = $mayExport ? $this->exports->latest($this->admin->id()) : null;

        return [
            'stores' => $this->storeViews->all(),
            'methods' => array_map(static fn (DecisionMethod $method): string => $method->value, self::METHODS),
            'page' => $this->pagePresenter->page($this->search->search($this->requests->page([]))),
            'pageSize' => RecordsRequest::PAGE_SIZE,
            'notice' => $this->noticePresenter->notice(),
            'live' => $this->status->forStore()->isLive(),
            'permissions' => ['export' => $mayExport, 'delete' => $this->permissions->mayDelete()],
            'export' => $latest === null ? null : $this->exportPresenter->export($latest),
            'links' => $this->links->pages(),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLoadingText(): string
    {
        return (string) __('Loading the consent records…');
    }

    /**
     * @inheritDoc
     */
    public function getFailedText(): string
    {
        return (string) __('The consent records could not be loaded. Reload the page to try again.');
    }
}
