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
use Hryvinskyi\CookieConsent\Model\Check\StopCheckInterface;
use Hryvinskyi\CookieConsent\Model\Check\Http\CheckAdminRequests;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Stops a storefront check run: `{"run_id": 7}` in, the run as it stands after out; later reports are refused
 *
 * Allowed to a user with the storefront check's resource. The admin's form key travels in the query string; a
 * refused request answers 400 `{"error": reason}`.
 */
class Stop extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::check';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = 'hryvinskyi_cookieconsent/check/stop';

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param CheckAdminRequests $requests
     * @param StopCheckInterface $stopCheck
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly CheckAdminRequests $requests,
        private readonly StopCheckInterface $stopCheck,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Stop the run and answer its status
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.check.stop',
            fn (): array => $this->requests->refusalsAnswered(
                fn (): array => $this->stopCheck->stop(
                    $this->requests->runId($this->jsonBody->read($this->getRequest()))
                )
            )
        );
    }
}
