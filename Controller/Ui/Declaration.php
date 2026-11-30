<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Ui;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\Layout;
use Psr\Log\LoggerInterface;

/**
 * Answers the store's cookie declaration as an HTML fragment, for the preferences dialog to insert
 *
 * The answer is a layout result with the fragment's own handle and without the default one: only a result that
 * builds a layout gets the page cache's public headers and the tags of the blocks it rendered, and without the
 * default handle no page chrome and no other module's block is in it. The fragment is the same for every visitor
 * of the store: nothing of the request but the store is read, and the block carries the store's policy tag, so the
 * clean after a policy change drops the cached fragment. Where the module does not manage consent on the store for
 * the request, or the declaration is unavailable, the answer is "not found" and is not cached; a test request is
 * answered as on a store with the module on, and the page cache keeps its answer apart by the test flag it varies on.
 */
class Declaration implements HttpGetActionInterface
{
    public const HANDLE = 'hryvinskyi_cookie_consent_ui_declaration';

    private const UNCACHED = 'no-store';
    private const NOT_FOUND = 404;

    /**
     * @param ResultFactory $resultFactory
     * @param CurrentStoreInterface $currentStore
     * @param ConsentActivityInterface $activity
     * @param DeclarationInterface $declaration
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ResultFactory $resultFactory,
        private readonly CurrentStoreInterface $currentStore,
        private readonly ConsentActivityInterface $activity,
        private readonly DeclarationInterface $declaration,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * The fragment, or "not found"
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $storeId = $this->currentStore->id();
        if (!$this->activity->isActive($storeId)) {
            return $this->notFound();
        }
        try {
            $this->declaration->forStore($storeId);
        } catch (PolicyUnavailableException $e) {
            $this->logger->critical(
                'The cookie declaration is not answered: the store\'s declaration is unavailable.',
                ['store' => $storeId, 'exception' => $e]
            );

            return $this->notFound();
        }

        $result = $this->resultFactory->create(ResultFactory::TYPE_LAYOUT);
        if (!$result instanceof Layout) {
            throw new \LogicException('The result factory answered no layout result.');
        }
        $result->addHandle(self::HANDLE);

        return $result;
    }

    /**
     * An empty "not found" that no cache keeps
     *
     * @return ResultInterface
     */
    private function notFound(): ResultInterface
    {
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        if (!$result instanceof Raw) {
            throw new \LogicException('The result factory answered no raw result.');
        }
        $result->setHttpResponseCode(self::NOT_FOUND);
        $result->setHeader('Cache-Control', self::UNCACHED, true);

        return $result->setContents('');
    }
}
