<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Wizard\Trackers;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackersSave;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\DataObject;

/**
 * Saves the consent wizard's trackers item and answers its new slice with an outcome per row
 *
 * The signed-in admin user's name stamps every waiting name the body classifies. The admin's form key travels in the
 * query string; a body of another shape answers 400 `{"error": reason}`, a row the rules refuse answers 200 with that
 * row's outcome `refused`.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::setup';

    private const USER_NAME = 'username';

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param TrackersSave $trackersSave
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly TrackersSave $trackersSave,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Store the changes the body asks for and answer the item's new slice
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.trackers',
            fn (): array => $this->trackersSave->save($this->jsonBody->read($this->getRequest()), $this->actor())
        );
    }

    /**
     * The signed-in admin user's name; empty when none can be read
     *
     * @return string
     */
    private function actor(): string
    {
        $user = $this->_auth->getUser();
        $name = $user instanceof DataObject ? $user->getData(self::USER_NAME) : null;

        return is_string($name) ? $name : '';
    }
}
