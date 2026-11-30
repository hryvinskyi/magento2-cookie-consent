<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Request\PathInfo;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\Authorization\RoleLocatorInterface;
use Magento\Framework\Data\Form\FormKey;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * Requests to the consent wizard's admin endpoints made the way the wizard's browser code makes them: AJAX, a JSON
 * body, the form key in the query string; and the access rules of the signed-in administrator narrowed for a test
 *
 * For a class extending the platform's backend controller test case.
 */
trait AsksAsTheWizard
{
    /**
     * Start a new request and a clean response, for a test that dispatches more than once
     *
     * The application keeps the one request object it was built with, so that object is emptied rather than replaced.
     *
     * @return void
     */
    private function newExchange(): void
    {
        $this->httpRequest()->_resetState();
        $response = $this->httpResponse();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
    }

    /**
     * Ask as the browser does: AJAX, with the form key in the query string and, on a POST, a JSON body
     *
     * @param string $method
     * @param mixed $body encoded as JSON unless it is text already
     * @return void
     */
    private function askAsTheBrowser(string $method, mixed $body = ''): void
    {
        $request = $this->httpRequest();
        $request->setMethod($method);
        $request->setQueryValue('isAjax', 'true');
        $request->setQueryValue('form_key', $this->formKey());
        $request->setContent(is_string($body) ? $body : (string) json_encode($body, JSON_THROW_ON_ERROR));
    }

    /**
     * POST a JSON body to an admin path as the browser does, in a new exchange, and decode the JSON answer
     *
     * @param string $path as `backend/frontname/controller/action/...`
     * @param mixed $body
     * @param int $status the status the answer must have
     * @return array<mixed>
     */
    private function post(string $path, mixed $body, int $status = 200): array
    {
        $this->newExchange();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, $body);
        $this->follow($path);
        $response = $this->httpResponse();
        self::assertSame($status, $response->getHttpResponseCode(), (string) $response->getBody());
        $answer = json_decode((string) $response->getBody(), true);
        self::assertIsArray($answer, (string) $response->getBody());

        return $answer;
    }

    /**
     * Dispatch an admin path, working its path out from the address as the platform does for an admin address
     *
     * @param string $path as `backend/frontname/controller/action/...`
     * @return void
     */
    private function follow(string $path): void
    {
        $request = $this->httpRequest();
        $request->setRequestUri($path);
        $pathInfo = $this->testObjectManager()->get(PathInfo::class);
        self::assertInstanceOf(PathInfo::class, $pathInfo);
        $request->setPathInfo(
            $pathInfo->getPathInfo((string) $request->getRequestUri(), (string) $request->getBaseUrl())
        );
        $this->dispatch($path);
    }

    /**
     * Take access rules away from the signed-in administrator's role for the rest of the test
     *
     * @param list<string> $rules
     * @return void
     */
    private function denyRules(array $rules): void
    {
        $locator = $this->testObjectManager()->get(RoleLocatorInterface::class);
        self::assertInstanceOf(RoleLocatorInterface::class, $locator);
        $roleId = $locator->getAclRoleId();
        self::assertIsScalar($roleId, 'No administrator is signed in.');
        $acl = $this->testObjectManager()->get(AclBuilder::class);
        self::assertInstanceOf(AclBuilder::class, $acl);
        foreach ($rules as $rule) {
            if ($acl->getAcl()->hasResource($rule)) {
                $acl->getAcl()->deny((string) $roleId, $rule);
            }
        }
    }

    /**
     * Leave the signed-in administrator's role only the access rules given
     *
     * Every resource is denied to the role, the ones given allowed again: a rule the role is denied stays denied
     * even when no resource of that name is declared, which the platform otherwise answers as the role's rule for
     * all resources.
     *
     * @param list<string> $rules
     * @return void
     */
    private function allowOnly(array $rules): void
    {
        $locator = $this->testObjectManager()->get(RoleLocatorInterface::class);
        self::assertInstanceOf(RoleLocatorInterface::class, $locator);
        $roleId = $locator->getAclRoleId();
        self::assertIsScalar($roleId, 'No administrator is signed in.');
        $roleId = (string) $roleId;
        $builder = $this->testObjectManager()->get(AclBuilder::class);
        self::assertInstanceOf(AclBuilder::class, $builder);
        $acl = $builder->getAcl();
        $acl->deny($roleId);
        foreach ($rules as $rule) {
            if ($acl->hasResource($rule)) {
                $acl->allow($roleId, $rule);
            }
        }
    }

    /**
     * The member of a decoded JSON document at a path of names, or null when there is none
     *
     * @param mixed $document
     * @param string|int ...$path
     * @return mixed
     */
    private function at(mixed $document, string|int ...$path): mixed
    {
        foreach ($path as $name) {
            if (!is_array($document) || !array_key_exists($name, $document)) {
                return null;
            }
            $document = $document[$name];
        }

        return $document;
    }

    /**
     * The session's form key
     *
     * @return string
     */
    private function formKey(): string
    {
        $formKey = $this->testObjectManager()->get(FormKey::class);
        self::assertInstanceOf(FormKey::class, $formKey);

        return $formKey->getFormKey();
    }

    /**
     * The default store view's id
     *
     * @return int
     */
    private function storeViewId(): int
    {
        $storeManager = $this->testObjectManager()->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getStore('default')->getId();
    }

    /**
     * The request
     *
     * @return HttpRequest
     */
    private function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);

        return $request;
    }

    /**
     * The response
     *
     * @return HttpResponse
     */
    private function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }

    /**
     * The test framework's object manager
     *
     * @return ObjectManager
     */
    private function testObjectManager(): ObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objectManager);

        return $objectManager;
    }
}
