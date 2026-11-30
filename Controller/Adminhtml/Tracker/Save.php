<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Tracker;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerWrites;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Declares a tracker, or changes one, for one scope
 *
 * `{"store", "id", "pattern", "kind", "category", "provider", "providerUrl", "purpose", "retention"}` in, with `id`
 * null for a new tracker; out, the trackers of that scope after the write with the changes since the revision and any
 * refusal (see TrackerWrites). The admin's form key travels in the query string; a body of the wrong shape answers
 * 400 `{"error": reason}`.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::declaration';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = DeclarationLinks::SAVE_TRACKER_ROUTE;

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param TrackerWrites $writes
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly TrackerWrites $writes,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Run the write and answer the trackers after it
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.tracker.save',
            fn (): array => $this->writes->save($this->jsonBody->read($this->getRequest()))
        );
    }
}
