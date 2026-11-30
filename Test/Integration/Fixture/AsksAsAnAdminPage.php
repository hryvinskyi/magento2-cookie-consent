<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Magento\Backend\Model\UrlInterface;
use Magento\Framework\App\Request\Http as HttpRequest;

/**
 * Asks a consent admin page's endpoints as its island does, for tests that extend the platform's backend controller
 * test: a read is an AJAX GET with its query; a write that leaves the form key out is refused by the platform before
 * the action runs.
 */
trait AsksAsAnAdminPage
{
    use AsksAsTheWizard;

    /**
     * GET an admin path as the island does, in a new exchange, and decode the JSON answer
     *
     * @param string $path as `backend/frontname/controller/action`
     * @param array<string, string> $query
     * @param int $status the status the answer must have
     * @return array<mixed>
     */
    private function read(string $path, array $query, int $status = 200): array
    {
        $this->newAdminExchange();
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_GET);
        $request->setQueryValue('isAjax', 'true');
        foreach ($query as $name => $value) {
            $request->setQueryValue($name, $value);
        }
        $this->follow($path);
        $response = $this->httpResponse();
        self::assertSame($status, $response->getHttpResponseCode(), (string) $response->getBody());
        $answer = json_decode((string) $response->getBody(), true);
        self::assertIsArray($answer, (string) $response->getBody());

        return $answer;
    }

    /**
     * POST an admin path without the form key and prove the platform refused it before the action ran: the answer is
     * the platform's refusal of a form key (`{"error": true, …}`), which the island reads as an expired session
     *
     * The island sends the form key in the query string, which the platform reads before the body; the test
     * framework writes a valid key into the body of every POST it dispatches, so the key is left out where the
     * island puts it — an empty query value, which the platform reads in place of the body's.
     *
     * @param string $path as `backend/frontname/controller/action`
     * @param mixed $body
     * @return void
     */
    private function assertPostWithoutFormKeyIsRefused(string $path, mixed $body = []): void
    {
        $this->newAdminExchange();
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setQueryValue('isAjax', 'true');
        $request->setQueryValue('form_key', '');
        $request->setContent((string) json_encode($body, JSON_THROW_ON_ERROR));
        $this->follow($path);
        $answer = json_decode((string) $this->httpResponse()->getBody(), true);
        self::assertIsArray($answer, (string) $this->httpResponse()->getBody());
        self::assertTrue(
            ($answer['error'] ?? null) === true || isset($answer['ajaxExpired']),
            (string) json_encode($answer)
        );
    }

    /**
     * Start a new exchange with the admin's secret keys off again, as the backend controller test starts each test
     *
     * The backend URL builder is one shared object, and building an address with route parameters switches its
     * secret keys back on; an endpoint that answers with addresses would otherwise leave the next request of the same
     * test refused for a key it was never meant to carry.
     *
     * @return void
     */
    private function newAdminExchange(): void
    {
        $this->newExchange();
        $url = $this->testObjectManager()->get(UrlInterface::class);
        self::assertInstanceOf(UrlInterface::class, $url);
        $url->turnOffSecretKey();
    }
}
