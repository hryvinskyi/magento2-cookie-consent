<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Plugin;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Config\GateSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Gate\PagePathInterface;
use Hryvinskyi\CookieConsent\Model\Gate\SkipPathMatcherInterface;
use Hryvinskyi\CookieConsent\Model\Gate\StoreSkipPathsInterface;
use Hryvinskyi\CookieConsent\Model\Html\HtmlGateInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Psr\Log\LoggerInterface;

/**
 * Holds back, in the HTML page a storefront result has just rendered, the scripts and frames the store's blocking
 * rules name, before the page cache stores the page
 *
 * It runs after the head tag manager has added its elements, so it sees them, and before the page cache's own
 * plugin stores the response; with a caching proxy in front, the proxy stores the body this leaves. Only an HTML
 * body is read: a JSON answer, a file, a redirect or an empty body is left as it is. Where the module does not
 * manage consent on the store for the request, the store does not hold scripts and embeds back, the page is one of
 * the store's never-block pages, or the store has no blocking rule, the plugin returns before reading the page.
 *
 * Whether a page is a never-block page depends on the path of its address alone, so a cached copy is right for
 * every visitor it is served to. Markup a page holds back by hand is never touched here, so it stays held back on
 * every page.
 *
 * When the rules cannot be read or the page cannot be gated, the page is sent as it was rendered, so the
 * storefront keeps working, but marked not cacheable and logged as critical: a copy whose scripts are not held
 * back must never be stored by the page cache or a proxy.
 */
class HtmlGate
{
    private const HTML = 'text/html';

    /**
     * @param ConsentActivityInterface $activity
     * @param StoreRuleSetInterface $rules
     * @param CurrentStoreInterface $currentStore
     * @param HtmlGateInterface $gate
     * @param LoggerInterface $logger
     * @param GateSettingsInterface $settings
     * @param StoreSkipPathsInterface $skipPaths
     * @param SkipPathMatcherInterface $matcher
     * @param PagePathInterface $pagePath
     */
    public function __construct(
        private readonly ConsentActivityInterface $activity,
        private readonly StoreRuleSetInterface $rules,
        private readonly CurrentStoreInterface $currentStore,
        private readonly HtmlGateInterface $gate,
        private readonly LoggerInterface $logger,
        private readonly GateSettingsInterface $settings,
        private readonly StoreSkipPathsInterface $skipPaths,
        private readonly SkipPathMatcherInterface $matcher,
        private readonly PagePathInterface $pagePath
    ) {
    }

    /**
     * Hold back what the store's rules name in the rendered page
     *
     * @param ResultInterface $subject the intercepted result; the signature of an after plugin requires it
     * @param ResultInterface $result
     * @param ResponseInterface $response
     * @return ResultInterface
     */
    public function afterRenderResult(
        ResultInterface $subject,
        ResultInterface $result,
        ResponseInterface $response
    ): ResultInterface {
        if (!$response instanceof HttpResponse) {
            return $result;
        }
        $page = $this->htmlPage($response);
        if ($page === null) {
            return $result;
        }
        $storeId = $this->currentStore->id();
        if (!$this->activity->isActive($storeId) || !$this->settings->holdsBack($storeId)) {
            return $result;
        }

        try {
            if ($this->matcher->matches($this->pagePath->current(), $this->skipPaths->forStore($storeId))
                || $this->rules->rulesForStore($storeId) === []
            ) {
                return $result;
            }
            $gated = $this->gate->gate($page, $this->rules->forStore($storeId));
        } catch (\Throwable $e) {
            $response->setNoCacheHeaders();
            $this->logger->critical(
                'The page is sent without its scripts and embeds held back, and is not cached: the consent gate '
                . 'could not be applied.',
                ['store' => $storeId, 'exception' => $e]
            );

            return $result;
        }
        if ($gated !== $page) {
            $response->setContent($gated);
        }

        return $result;
    }

    /**
     * The response's body when it is a non-empty HTML document
     *
     * A response that names no content type is sent as HTML, so it counts as HTML.
     *
     * @param HttpResponse $response
     * @return string|null
     */
    private function htmlPage(HttpResponse $response): ?string
    {
        $type = $response->getHeader('Content-Type');
        if ($type instanceof HeaderInterface && !$this->isHtml($type->getFieldValue())) {
            return null;
        }
        $body = $response->getContent();

        return is_string($body) && $body !== '' ? $body : null;
    }

    /**
     * Whether a content type names HTML, whatever parameters follow it
     *
     * @param string $contentType
     * @return bool
     */
    private function isHtml(string $contentType): bool
    {
        $semicolon = strpos($contentType, ';');
        $mediaType = $semicolon === false ? $contentType : substr($contentType, 0, $semicolon);

        return strtolower(trim($mediaType)) === self::HTML;
    }
}
