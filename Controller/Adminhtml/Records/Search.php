<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Records;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Api\ConsentRecordSearchInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordPagePresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsRequest;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Answers one page of the records the filters match, newest first:
 * `?period=all|7d|today&store=<id or empty>&method=<code or empty>&test=0|1&before=<cursor or empty>` in,
 * `{"page": {"records": [row], "next": cursor or null, "total": n, "capped": bool}}` out
 *
 * A filter the page does not offer answers 400 `{"error": reason}`; any other failure is logged and answers 500
 * `{"error": "error"}`.
 */
class Search extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = RecordsPermissions::READ_RESOURCE;

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RecordsLinks::SEARCH_ROUTE;

    /**
     * @param Context $context
     * @param RecordsRequest $requests
     * @param ConsentRecordSearchInterface $search
     * @param RecordPagePresenter $presenter
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly RecordsRequest $requests,
        private readonly ConsentRecordSearchInterface $search,
        private readonly RecordPagePresenter $presenter,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the page of records
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.records.search',
            fn (): array => ['page' => $this->presenter->page(
                $this->search->search($this->requests->page($this->getRequest()->getParams()))
            )]
        );
    }
}
