<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Observed;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedWrites;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\SignedInAdminName;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Declares one waiting observation with what the drawer filled in, and holds back its host when asked
 *
 * `{"id", "category", "pattern", "provider", "providerUrl", "purpose", "retention", "holdBackHost"}` in, `{"outcome",
 * "counts"}` out (see ObservedWrites). `declare` is a reserved word, so the action `observed/declare` is this class.
 * The signed-in admin is the actor. The admin's form key travels in the query string; a body of the wrong shape
 * answers 400 `{"error": "body"}`.
 */
class DeclareAction extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::observed';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = ObservedLinks::DECLARE_ROUTE;

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param ObservedWrites $writes
     * @param SignedInAdminName $admin
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly ObservedWrites $writes,
        private readonly SignedInAdminName $admin,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Declare and answer the outcome
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.observed.declare',
            fn (): array => $this->writes->declare($this->jsonBody->read($this->getRequest()), $this->admin->name())
        );
    }
}
