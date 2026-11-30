<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Category;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\CategoryWrites;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Offers a category to visitors or stops offering it
 *
 * `{"store", "code", "offered"}` in; out, the categories of that scope after the write,
 * with the revision and any refusal (see CategoryWrites). The admin's form key travels in the query string; a body
 * of the wrong shape answers 400 `{"error": reason}`.
 */
class Offered extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::declaration';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = DeclarationLinks::OFFERED_ROUTE;

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param CategoryWrites $writes
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly CategoryWrites $writes,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Run the write and answer the categories after it
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.category.offered',
            fn (): array => $this->writes->offered($this->jsonBody->read($this->getRequest()))
        );
    }
}
