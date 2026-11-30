<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Rules;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleWrites;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesLinks;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Holds back what a blocking rule recognises behind another category
 *
 * `{"id", "category"}` in; out, the listing after the write, the id of the rule written and any
 * refusal (see RuleWrites). The admin's form key travels in the query string; a body of the wrong shape answers 400
 * `{"error": reason}`.
 */
class Category extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::rules';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RulesLinks::CATEGORY_ROUTE;

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param RuleWrites $writes
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly RuleWrites $writes,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Run the write and answer the listing after it
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.rules.category',
            fn (): array => $this->writes->category($this->jsonBody->read($this->getRequest()))
        );
    }
}
