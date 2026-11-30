<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Plugin;

use Hryvinskyi\CookieConsent\Model\Check\CheckDocumentAddition;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Session\SessionStartChecker;

/**
 * Keeps the storefront check's report endpoint from starting a session
 *
 * A started session sends its cookie with the answer, and the report endpoint sends no cookie: the check watches the
 * window's cookies, and the endpoint is not a page of the store. The endpoint is told apart by the path of the
 * request, the way the platform itself keeps sessions off chosen controllers; any other request is left to the
 * platform's answer.
 */
class CheckReportSession
{
    /**
     * @param Http $request
     */
    public function __construct(private readonly Http $request)
    {
    }

    /**
     * No session for the report endpoint; the platform's answer for any other request
     *
     * @param SessionStartChecker $subject the checker, whose own answer is the result
     * @param bool $result
     * @return bool
     */
    public function afterCheck(SessionStartChecker $subject, bool $result): bool
    {
        if (!$result) {
            return false;
        }
        $path = strtolower(trim((string) $this->request->getPathInfo(), '/'));

        return !str_starts_with($path, CheckDocumentAddition::REPORT_PATH);
    }
}
