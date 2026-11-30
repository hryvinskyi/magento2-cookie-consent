<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Adminhtml\Wizard\Categories;

use Hryvinskyi\AdminSetupWizard\Api\Http\JsonAnswerInterface;
use Hryvinskyi\AdminSetupWizard\Api\Http\JsonBodyInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoriesSave;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;

/**
 * Saves the consent wizard's categories item in one batch and answers its new slice with the categories it refused
 *
 * The admin's form key travels in the query string; a body of another shape answers 400 `{"error": reason}`, a
 * category the rules refuse answers 200 with that category under `refused`.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @param Context $context
     * @param JsonBodyInterface $jsonBody
     * @param CategoriesSave $categoriesSave
     * @param JsonAnswerInterface $jsonAnswer
     */
    public function __construct(
        Context $context,
        private readonly JsonBodyInterface $jsonBody,
        private readonly CategoriesSave $categoriesSave,
        private readonly JsonAnswerInterface $jsonAnswer
    ) {
        parent::__construct($context);
    }

    /**
     * Store the categories the body names and answer the item's new slice
     *
     * @return Json
     */
    public function execute(): Json
    {
        return $this->jsonAnswer->answer(
            'cookie_consent.categories',
            fn (): array => $this->categoriesSave->save($this->jsonBody->read($this->getRequest()))
        );
    }
}
