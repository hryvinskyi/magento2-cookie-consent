<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Revision;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\Revision\SeenRevisionRaise;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Asks every visitor again from the revision the page showed: `{"seen": 4}` in, `{"current", "since", "raised"}` out
 *
 * The raise happens only while the revision seen is the current one, so a double click, a retried request or a second
 * admin pressing at the same moment asks every visitor again once; `raised` says whether this request did it. A
 * revision that never existed answers 400 `{"error": "unknown_revision"}`, one that can go no higher
 * `{"error": "exhausted"}`. The admin's form key travels in the query string.
 */
class Raise extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::declaration';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = DeclarationLinks::RAISE_ROUTE;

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
     * Raise from the revision the body names and answer the revision after it
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.revision.raise',
            fn (): array => $this->seenRevisionRaise->raise($this->jsonBody->read($this->getRequest()))
        );
    }
}
