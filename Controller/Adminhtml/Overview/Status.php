<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Overview;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Api\AttentionItemsInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\StatusPresenter;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Answers the status card and the attention list of one store view or of all: `?store=<store view id or empty>` in,
 * `{"status": …, "attention": […]}` out, as the Overview page's first state holds them
 *
 * A store view without a storefront answers 400 `{"error": "unknown_store"}`; any other failure is logged and answers
 * 500 `{"error": "error"}`.
 */
class Status extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::overview';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = OverviewLinks::STATUS_ROUTE;

    /**
     * @param Context $context
     * @param OverviewRequest $requests
     * @param ConsentStatusInterface $status
     * @param AttentionItemsInterface $attention
     * @param StatusPresenter $presenter
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly OverviewRequest $requests,
        private readonly ConsentStatusInterface $status,
        private readonly AttentionItemsInterface $attention,
        private readonly StatusPresenter $presenter,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the status and what needs attention
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.overview.status',
            function (): array {
                $storeId = $this->requests->storeId($this->getRequest());

                return [
                    'status' => $this->presenter->status($this->status->forStore($storeId)),
                    'attention' => $this->presenter->attention($this->attention->forStore($storeId)),
                ];
            }
        );
    }
}
