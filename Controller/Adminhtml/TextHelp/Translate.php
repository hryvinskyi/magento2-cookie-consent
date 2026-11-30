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
use Hryvinskyi\CookieConsent\Model\TextHelp\TextTranslation;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Translates one text for an admin screen: `{"text", "kind", "from", "to"}` in, `{"outcome", "text"?, "reason"?}` out
 *
 * Every screen that translates texts asks here: the setup's texts step, the declaration's tracker drawer and the
 * drawer of an observed name, so a user who may open any of the three may ask. The admin's form key travels in the
 * query string; a refused request answers 400 `{"error": reason}`. The texts are a person's draft: nothing is stored
 * and nothing of them is logged.
 */
class Translate extends Action implements HttpPostActionInterface
{
    /**
     * The access rules any one of which allows the action
     */
    public const ALLOWED_RESOURCES = [
        'Hryvinskyi_CookieConsent::setup',
        'Hryvinskyi_CookieConsent::declaration',
        'Hryvinskyi_CookieConsent::observed',
    ];

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param TextTranslation $textTranslation
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly TextTranslation $textTranslation,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Translate the text and answer the outcome
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.translate',
            fn (): array => $this->textTranslation->answer($this->jsonBody->read($this->getRequest()))
        );
    }

    /**
     * Whether the signed-in user may open any screen that translates texts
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
