<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Wizard\Revision;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Revision\SeenRevisionRaise;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Saves the consent wizard's revision item: `{"seen": 4}` in, `{"current", "since", "raised"}` out
 *
 * The admin's form key travels in the query string; a refused request answers 400 `{"error": reason}`.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param SeenRevisionRaise $seenRevisionRaise
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly SeenRevisionRaise $seenRevisionRaise,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Raise from the revision the person saw and answer the item's new slice
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.revision',
            fn (): array => $this->seenRevisionRaise->raise($this->jsonBody->read($this->getRequest()))
        );
    }
}
