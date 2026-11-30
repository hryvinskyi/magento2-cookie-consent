<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Rules;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesListing;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Answers everything the Blocking rules page lists, as its first state holds it: `{"rules": [row], "contributed":
 * [row], "uncovered": [host], "categories": [category], "howItWorks": [sentence], "days", "staleDays"}`
 *
 * It is what *Try again* asks for. A failure is logged and answers 500 `{"error": "error"}`. The class carries the
 * suffix the platform adds to an action named after a reserved word (`list`).
 */
class ListAction extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::rules';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RulesLinks::LIST_ROUTE;

    /**
     * @param Context $context
     * @param RulesListing $listing
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly RulesListing $listing,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the listing as it is now
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer('cookie_consent.rules.list', fn (): array => $this->listing->of());
    }
}
