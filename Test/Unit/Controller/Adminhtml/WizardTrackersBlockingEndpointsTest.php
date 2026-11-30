<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Controller\Adminhtml;

use Hryvinskyi\AdminSetupWizard\Model\Http\JsonAnswer;
use Hryvinskyi\AdminSetupWizard\Model\Http\JsonBody;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Wizard\Blocking\Save as BlockingSaveAction;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Wizard\Trackers\Save as TrackersSaveAction;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\TrackersBlockingScenario;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth;
use Magento\Framework\App\RequestContentInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\DataObject;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;
use PHPUnit\Framework\TestCase;

/**
 * The trackers and blocking endpoints read the JSON body, hand it to their save and answer what it returns: the
 * item's new slice with an outcome per row, the same body again answering "already"; a body of another shape answers
 * 400 with its reason. The trackers endpoint stamps classified names with the signed-in admin user's name.
 */
class WizardTrackersBlockingEndpointsTest extends TestCase
{
    use ConsentWizardScenario;
    use TrackersBlockingScenario;

    /**
     * What each endpoint answered: the status code set, if any, and the data
     *
     * @var list<array{code: int|null, data: mixed}>
     */
    private array $answers = [];

    public function testTheTrackersSaveAnswersTheContract(): void
    {
        $body = $this->contract('items', 'trackers', 'save', 'body');
        $this->trackersAction($body)->execute();
        $this->trackersAction($body)->execute();
        $this->trackersAction($this->contract('items', 'trackers', 'invalid', 'body'))->execute();

        $this->assertAnswers([
            [null, $this->contract('items', 'trackers', 'save', 'answer')],
            [null, $this->contract('items', 'trackers', 'repeat', 'answer')],
            [400, $this->contract('items', 'trackers', 'invalid', 'answer')],
        ]);
        self::assertSame(['sample.admin'], array_unique(array_column($this->inbox()->declared, 2)));
    }

    public function testClassifiedNamesWithNoSignedInUserAreRefused(): void
    {
        $this->trackersAction($this->contract('items', 'trackers', 'save', 'body'), null)->execute();

        $this->assertAnswers([[400, ['error' => 'actor']]]);
        self::assertSame([], $this->inbox()->declared);
    }

    public function testTheBlockingSaveAnswersTheContract(): void
    {
        $body = $this->contract('items', 'blocking', 'save', 'body');
        $this->blockingAction($body)->execute();
        $this->blockingAction($body)->execute();
        $this->blockingAction($this->contract('items', 'blocking', 'invalid', 'body'))->execute();

        $this->assertAnswers([
            [null, $this->contract('items', 'blocking', 'save', 'answer')],
            [null, $this->contract('items', 'blocking', 'repeat', 'answer')],
            [400, $this->contract('items', 'blocking', 'invalid', 'answer')],
        ]);
    }

    /**
     * Assert the endpoints answered these, in order
     *
     * @param list<array{0: int|null, 1: mixed}> $expected
     * @return void
     */
    private function assertAnswers(array $expected): void
    {
        self::assertSame(
            json_encode(
                array_map(
                    static fn (array $answer): array => ['code' => $answer[0], 'data' => $answer[1]],
                    $expected
                ),
                JSON_UNESCAPED_UNICODE
            ),
            json_encode($this->answers, JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * The trackers save over a request with the body, signed in as the user named, or as nobody for null
     *
     * @param mixed $body
     * @param string|null $userName
     * @return TrackersSaveAction
     */
    private function trackersAction(mixed $body, ?string $userName = 'sample.admin'): TrackersSaveAction
    {
        return new TrackersSaveAction(
            $this->context($body, $userName),
            new JsonBody(new JsonSerializer()),
            $this->trackersSave(),
            $this->jsonAnswer()
        );
    }

    /**
     * The blocking save over a request with the body
     *
     * @param mixed $body
     * @return BlockingSaveAction
     */
    private function blockingAction(mixed $body): BlockingSaveAction
    {
        return new BlockingSaveAction(
            $this->context($body, 'sample.admin'),
            new JsonBody(new JsonSerializer()),
            $this->blockingSave(),
            $this->jsonAnswer()
        );
    }

    /**
     * An admin action context whose request carries the body as JSON, signed in as the user named
     *
     * @param mixed $body
     * @param string|null $userName
     * @return Context
     */
    private function context(mixed $body, ?string $userName): Context
    {
        $request = $this->createMock(RequestContentInterface::class);
        $request->method('getContent')->willReturn(json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $auth = $this->createMock(Auth::class);
        $auth->method('getUser')->willReturn($userName === null ? null : new DataObject(['username' => $userName]));
        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getAuth')->willReturn($auth);
        $context->method('getAuthorization')->willReturn($this->createMock(AuthorizationInterface::class));

        return $context;
    }

    /**
     * The real JSON answer over a recording result factory and the scenario's logger
     *
     * @return JsonAnswer
     */
    private function jsonAnswer(): JsonAnswer
    {
        $factory = $this->createMock(JsonFactory::class);
        $factory->method('create')->willReturnCallback(function (): Json {
            $code = null;
            $json = $this->createMock(Json::class);
            $json->method('setHttpResponseCode')->willReturnCallback(
                static function (int $status) use (&$code, $json): Json {
                    $code = $status;

                    return $json;
                }
            );
            $json->method('setData')->willReturnCallback(function (mixed $data) use (&$code, $json): Json {
                $this->answers[] = ['code' => $code, 'data' => $data];

                return $json;
            });

            return $json;
        });

        return new JsonAnswer($factory, $this->logger());
    }
}
