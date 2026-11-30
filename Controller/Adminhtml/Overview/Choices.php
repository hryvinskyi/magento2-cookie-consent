<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Overview;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\CookieConsent\Api\ConsentOverviewInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\ChoicesPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewRequest;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Answers how visitors chose over a period: `?days=7|30|90&store=<store view id or empty>` in,
 * `{"choices": …}` out, as the Overview page's first state holds it
 *
 * A period or store view the overview does not offer answers 400 `{"error": reason}`; any other failure is logged and
 * answers 500 `{"error": "error"}`.
 */
class Choices extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::overview';

    /** The route path an address of this endpoint is built from: the route id, never the front name */
    public const ROUTE = OverviewLinks::CHOICES_ROUTE;

    /**
     * @param Context $context
     * @param OverviewRequest $requests
     * @param ConsentOverviewInterface $overview
     * @param ChoicesPresenter $presenter
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly OverviewRequest $requests,
        private readonly ConsentOverviewInterface $overview,
        private readonly ChoicesPresenter $presenter,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Answer the period's choices
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.overview.choices',
            function (): array {
                $request = $this->getRequest();

                return ['choices' => $this->presenter->present($this->overview->choices(
                    $this->requests->days($request),
                    $this->requests->storeId($request)
                ))];
            }
        );
    }
}
