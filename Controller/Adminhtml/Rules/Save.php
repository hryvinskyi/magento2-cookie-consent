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
 * Adds a blocking rule or changes a stored one
 *
 * `{"id", "kind", "name", "patterns", "category", "placeholder", "title", "origin"}` in (`id` is left out
 * for a new rule); out, the listing after the write, the id of the rule written and any
 * refusal (see RuleWrites). The admin's form key travels in the query string; a body of the wrong shape answers 400
 * `{"error": reason}`.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::rules';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = RulesLinks::SAVE_ROUTE;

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
            'cookie_consent.rules.save',
            fn (): array => $this->writes->save($this->jsonBody->read($this->getRequest()))
        );
    }
}
