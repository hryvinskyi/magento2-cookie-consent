<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Observed;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedListing;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedRequest;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Answers one page of a tab of the inbox: `?tab=waiting|declared|ignored&q=&flagged=1&offset=` in, `{"listing":
 * {"rows", "total", "more"}, "counts"}` out (see ObservedListing)
 *
 * `list` is a reserved word, so the action `observed/list` is this class. A tab that does not exist answers 400
 * `{"error": "unknown_tab"}`, an offset that is not a whole number `{"error": "offset"}`.
 */
class ListAction extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::observed';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = ObservedLinks::LIST_ROUTE;

    /**
     * @param Context $context
     * @param ObservedRequest $requests
     * @param ObservedListing $listing
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly ObservedRequest $requests,
        private readonly ObservedListing $listing,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the page asked for
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.observed.list',
            fn (): array => $this->listing->page($this->requests->listQuery($this->getRequest()))
        );
    }
}
