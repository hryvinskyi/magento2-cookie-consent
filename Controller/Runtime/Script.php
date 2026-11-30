<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Runtime;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\ScriptFingerprintInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers the store's runtime script, for the external delivery
 *
 * The address carries the static-content version and the script's fingerprint, so a changed script is a new
 * address and the answer may be cached for a year. An address whose fingerprint is not the current script's still
 * gets the current script — a page cached before the change keeps a working runtime — but uncached, so the old
 * address never keeps the new content. Where the module does not manage consent on the store for the request, or
 * the script is unavailable, the answer is "not found", which nothing caches. The script is the same for every
 * visitor: nothing of the request but the store and whether it is a test request is read, and the address a test
 * page names carries the test parameter, so a cache keyed by the address never hands a test answer to an
 * ordinary request.
 */
class Script implements HttpGetActionInterface
{
    public const FINGERPRINT_PARAM = 'h';

    private const CONTENT_TYPE = 'application/javascript; charset=utf-8';
    private const CACHED = 'public, max-age=31536000, immutable';
    private const UNCACHED = 'no-store';
    private const NOT_FOUND = 404;

    /**
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param CurrentStoreInterface $currentStore
     * @param ConsentActivityInterface $activity
     * @param RuntimeScriptInterface $runtime
     * @param ScriptFingerprintInterface $fingerprint
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResultFactory $resultFactory,
        private readonly CurrentStoreInterface $currentStore,
        private readonly ConsentActivityInterface $activity,
        private readonly RuntimeScriptInterface $runtime,
        private readonly ScriptFingerprintInterface $fingerprint
    ) {
    }

    /**
     * The script, or "not found"
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        if (!$result instanceof Raw) {
            throw new \LogicException('The result factory answered no raw result.');
        }
        $storeId = $this->currentStore->id();
        $script = $this->activity->isActive($storeId) ? $this->runtime->forStore($storeId) : '';
        if ($script === '') {
            $result->setHttpResponseCode(self::NOT_FOUND);
            $result->setHeader('Cache-Control', self::UNCACHED, true);

            return $result->setContents('');
        }
        $sent = $this->request->getParam(self::FINGERPRINT_PARAM);
        $current = is_string($sent) && $this->fingerprint->matches($script, $sent);
        $result->setHeader('Content-Type', self::CONTENT_TYPE, true);
        $result->setHeader('Cache-Control', $current ? self::CACHED : self::UNCACHED, true);

        return $result->setContents($script);
    }
}
