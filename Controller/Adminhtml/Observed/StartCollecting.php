<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Observed;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\CollectionSwitch;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedLinks;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Switches the collection of observed names on for the whole installation: `{"collection", "offWebsites"}` out (see
 * CollectionSwitch)
 *
 * Only an admin who may switch collection on may ask, whatever else they may open. The setting is saved as the
 * configuration page saves it. The admin's form key travels in the query string.
 */
class StartCollecting extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::observation_settings';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = ObservedLinks::START_COLLECTING_ROUTE;

    /**
     * @param Context $context
     * @param CollectionSwitch $collection
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly CollectionSwitch $collection,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Switch collection on and answer how it stands
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.observed.start_collecting',
            fn (): array => $this->collection->start()
        );
    }
}
