<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Check;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Check\StartCheckInterface;
use Hryvinskyi\CookieConsent\Model\Check\Http\CheckAdminRequests;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Starts a storefront check of a store view: `{"store_id": 1}` in, the run and the test window's address out
 *
 * Allowed to a user with the storefront check's resource. The admin's form key travels in the query string; a
 * refused request answers 400 `{"error": reason}`.
 */
class Start extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::check';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = 'hryvinskyi_cookieconsent/check/start';

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param CheckAdminRequests $requests
     * @param StartCheckInterface $startCheck
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly CheckAdminRequests $requests,
        private readonly StartCheckInterface $startCheck,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Start the check and answer the run with the address of its test window
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.check.start',
            fn (): array => $this->requests->refusalsAnswered(
                fn (): array => $this->startCheck->start(
                    $this->requests->storeId($this->jsonBody->read($this->getRequest())),
                    $this->requests->adminUserId()
                )
            )
        );
    }
}
