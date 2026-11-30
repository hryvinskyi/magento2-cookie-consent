<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Declaration;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerListing;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Answers the declared trackers as one scope's texts show them, with what changed since the revision: `?store=<store
 * view id, or 0 or empty for the default texts>` in, `{"trackers": [row], "changes": {...}, "lifetimeDays"}` out
 *
 * A store view without a storefront answers 400 `{"error": "unknown_store"}`; any other failure is logged and answers
 * 500 `{"error": "error"}`.
 */
class Trackers extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::declaration';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = DeclarationLinks::TRACKERS_ROUTE;

    /**
     * @param Context $context
     * @param DeclarationRequest $requests
     * @param TrackerListing $listing
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly DeclarationRequest $requests,
        private readonly TrackerListing $listing,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the trackers of the scope asked about
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.declaration.trackers',
            fn (): array => $this->listing->of($this->requests->storeOf($this->getRequest()))
        );
    }
}
