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
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Undoes a tracker the advising run declared and nobody reviewed: `{"tracker"}` in, `{"counts"}` out (see
 * ObservedWrites)
 *
 * The tracker is removed and its name waits again, never to be declared automatically again. A tracker that was
 * reviewed answers 400 `{"error": "not_undoable"}`, one that no longer exists `{"error": "unknown_tracker"}`. The
 * admin's form key travels in the query string.
 */
class Undo extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::observed';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = ObservedLinks::UNDO_ROUTE;

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param ObservedWrites $writes
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly ObservedWrites $writes,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Undo and answer the counts
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.observed.undo',
            fn (): array => $this->writes->undo($this->jsonBody->read($this->getRequest()))
        );
    }
}
