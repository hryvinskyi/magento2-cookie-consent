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
use Hryvinskyi\CookieConsent\Model\Check\LatestCheckInterface;
use Hryvinskyi\CookieConsent\Model\Check\Http\CheckAdminRequests;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Answers a store view's newest finished storefront check: `{"store_id": 1}` in, `{"run": status or null}` out
 *
 * Allowed to a user with the storefront check's resource. The admin's form key travels in the query string; a
 * refused request answers 400 `{"error": reason}`.
 */
class Latest extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::check';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = 'hryvinskyi_cookieconsent/check/latest';

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param CheckAdminRequests $requests
     * @param LatestCheckInterface $latestCheck
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly CheckAdminRequests $requests,
        private readonly LatestCheckInterface $latestCheck,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the newest finished run
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.check.latest',
            fn (): array => $this->requests->refusalsAnswered(
                fn (): array => ['run' => $this->latestCheck->latest(
                    $this->requests->storeId($this->jsonBody->read($this->getRequest()))
                )]
            )
        );
    }
}
