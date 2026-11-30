<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture;

use Laminas\Http\Headers;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Webapi\Rest\Request as RestRequest;
use Magento\Framework\Webapi\Rest\Response as RestResponse;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Webapi\Controller\Rest;
use PHPUnit\Framework\Assert;

/**
 * POSTs a JSON body to a REST address through the platform's own REST front controller, anonymously, the way a web
 * server would
 *
 * The front controller reads only the path from the request it is handed; its router and input processor read the
 * shared REST request, so the method, body and headers go there, and the body that request parsed for an earlier
 * call is forgotten first. The shared response is cleared of its status, headers and body before each call.
 */
class RestCall
{
    /**
     * POST a body to the address
     *
     * @param string $path the address's path, `/rest/<store code>/V1/…`
     * @param string $body
     * @return RestResponse
     */
    public static function post(string $path, string $body): RestResponse
    {
        $restRequest = GuardScene::service(RestRequest::class);
        $restRequest->setMethod(HttpRequest::METHOD_POST);
        $restRequest->setContent($body);
        (new \ReflectionProperty(RestRequest::class, '_bodyParams'))->setValue($restRequest, null);
        $headers = $restRequest->getHeaders();
        Assert::assertInstanceOf(Headers::class, $headers);
        $headers->clearHeaders();
        $headers->addHeaderLine('Content-Type', 'application/json');
        $headers->addHeaderLine('Accept', 'application/json');

        $response = GuardScene::service(RestResponse::class);
        $response->setHttpResponseCode(200);
        $response->clearHeaders();
        $response->setBody('');

        $request = Bootstrap::getObjectManager()->create(HttpRequest::class);
        Assert::assertInstanceOf(HttpRequest::class, $request);
        $request->setRequestUri($path);
        $request->setPathInfo($path);
        $request->setUri('http://localhost' . $path);
        $request->setMethod(HttpRequest::METHOD_POST);

        $answered = GuardScene::service(Rest::class)->dispatch($request);
        Assert::assertInstanceOf(RestResponse::class, $answered);

        return $answered;
    }
}
