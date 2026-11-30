<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\TextHelp;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextSuggestion;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Suggests a purpose for a tracker: what the drawer holds of it in, `{"outcome", "text"?, ...}` out (see
 * TextSuggestion)
 *
 * The drawer of a declared tracker and the drawer of an observed name both ask here, so a user who may open either
 * screen may ask. The admin's form key travels in the query string; a refused request answers 400
 * `{"error": reason}`. The texts are a person's draft: nothing is stored and nothing of them is logged.
 */
class Suggest extends Action implements HttpPostActionInterface
{
    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = DeclarationLinks::SUGGEST_ROUTE;

    /**
     * The access rules any one of which allows the action
     */
    public const ALLOWED_RESOURCES = [
        'Hryvinskyi_CookieConsent::declaration',
        'Hryvinskyi_CookieConsent::observed',
    ];

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param TextSuggestion $textSuggestion
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly TextSuggestion $textSuggestion,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Suggest the purpose and answer the outcome
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.suggest',
            fn (): array => $this->textSuggestion->answer($this->jsonBody->read($this->getRequest()))
        );
    }

    /**
     * Whether the signed-in user may open any screen that asks for a suggestion
     *
     * @return bool
     */
    protected function _isAllowed(): bool
    {
        foreach (self::ALLOWED_RESOURCES as $resource) {
            if ($this->_authorization->isAllowed($resource)) {
                return true;
            }
        }

        return false;
    }
}
