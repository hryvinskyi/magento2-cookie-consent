<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Controller\Check;

use Hryvinskyi\CookieConsent\Model\Check\CheckReportRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\InvalidCheckReportException;
use Hryvinskyi\CookieConsent\Model\Check\ReportCheckInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Takes a report of the storefront check's agent: JSON in, the next instruction out
 *
 * POST only. The check's token, sent in a request header, stands in for the form key, so the platform's form key
 * check is skipped and the token is checked instead, before the body is read. A token that names no running run is
 * answered 403 `{"error": "refused"}` whatever the reason; a body that cannot be taken 400 `{"error": "invalid"}`;
 * anything else that goes wrong is logged and answered 500 `{"error": "error"}`. The report is taken in the store
 * view the request is served in, which its address names as the reporting page's own address did. No answer is kept
 * by a cache, and nothing here sets a cookie.
 */
class Report implements HttpPostActionInterface, CsrfAwareActionInterface
{
    private const REFUSED = ['error' => 'refused'];
    private const INVALID = ['error' => 'invalid'];
    private const FAILED = ['error' => 'error'];

    /**
     * @param Http $request
     * @param ResultFactory $resultFactory
     * @param ReportCheckInterface $reports
     * @param LoggerInterface $logger
     * @param CurrentStoreInterface $currentStore
     */
    public function __construct(
        private readonly Http $request,
        private readonly ResultFactory $resultFactory,
        private readonly ReportCheckInterface $reports,
        private readonly LoggerInterface $logger,
        private readonly CurrentStoreInterface $currentStore
    ) {
    }

    /**
     * Take the report and answer
     *
     * @return Json
     */
    public function execute(): Json
    {
        $token = $this->request->getHeader(ReportCheckInterface::TOKEN_HEADER);
        try {
            return $this->json(
                $this->reports->report(
                    is_string($token) ? trim($token) : '',
                    fn (): string => (string) $this->request->getContent(),
                    $this->currentStore->id()
                ),
                200
            );
        } catch (CheckReportRefusedException) {
            return $this->json(self::REFUSED, 403);
        } catch (InvalidCheckReportException) {
            return $this->json(self::INVALID, 400);
        } catch (\Exception $e) {
            $this->logger->error('A storefront check report failed.', ['exception' => $e]);

            return $this->json(self::FAILED, 500);
        }
    }

    /**
     * @inheritDoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }

    /**
     * A JSON answer no cache keeps
     *
     * @param array<string,int|string|array<mixed>> $data
     * @param int $status
     * @return Json
     */
    private function json(array $data, int $status): Json
    {
        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);
        if (!$result instanceof Json) {
            throw new \LogicException('The result factory answered no JSON result.');
        }
        $result->setHttpResponseCode($status);
        $result->setHeader('Cache-Control', 'no-store', true);

        return $result->setData($data);
    }
}
