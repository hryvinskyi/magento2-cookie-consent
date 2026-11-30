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
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\TextHelp\Translate;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Wizard\Categories\Save as CategoriesSaveAction;
use Hryvinskyi\CookieConsent\Controller\Adminhtml\Wizard\Revision\Save as RevisionSaveAction;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;
use Hryvinskyi\CookieConsent\Model\TextHelp\Result;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextTranslation;
use Hryvinskyi\CookieConsent\Test\Unit\Controller\Adminhtml\TextHelp\GuardedTranslate;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake\StoreIdsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TextHelpFake;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\RequestContentInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;
use PHPUnit\Framework\TestCase;

/**
 * The consent wizard's endpoints read the JSON body, hand it to their use case and answer what it returns: the item's
 * new slice for the two item saves, the outcome for a translation; a refused request answers 400 with its reason; a
 * failure answers 500 and is logged. The translate action is allowed to a user who may open any screen that
 * translates texts.
 */
class WizardEndpointsTest extends TestCase
{
    use ConsentWizardScenario;

    /**
     * What each endpoint answered: the status code set, if any, and the data
     *
     * @var list<array{code: int|null, data: mixed}>
     */
    private array $answers = [];

    /**
     * The revision save answers the fixture's slices: raised, then not raised for the same body; an unknown revision
     * answers 400 `unknown_revision`
     *
     * @return void
     */
    public function testRevisionSaveAnswersTheContract(): void
    {
        foreach (['save', 'repeat', 'unknown'] as $case) {
            $this->revisionAction($this->contract('items', 'revision', $case, 'body'))->execute();
        }

        $this->assertAnswers([
            [null, $this->contract('items', 'revision', 'save', 'answer')],
            [null, $this->contract('items', 'revision', 'repeat', 'answer')],
            [400, $this->contract('items', 'revision', 'unknown', 'answer')],
        ]);
    }

    /**
     * The categories save answers the fixture's slices: the saved one, the same again, the stored one with a refused
     * category, and 400 `text_scope` for a text that names a website
     *
     * @return void
     */
    public function testCategoriesSaveAnswersTheContract(): void
    {
        $body = $this->contract('items', 'categories', 'save', 'body');
        $this->categoriesAction($body)->execute();
        $this->categoriesAction($body)->execute();
        $this->categoriesAction($this->contract('items', 'categories', 'invalid', 'body'))->execute();

        $this->assertAnswers([
            [null, $this->contract('items', 'categories', 'save', 'answer')],
            [null, $this->contract('items', 'categories', 'save', 'answer')],
            [400, $this->contract('items', 'categories', 'invalid', 'answer')],
        ]);
        self::assertSame(5, $this->revision()->current());
    }

    /**
     * A body that is not JSON answers 400 `body`, and a failure of the storage answers 500 and is logged without
     * reaching the answer
     *
     * @return void
     */
    public function testUnreadableBodyAndFailure(): void
    {
        $this->categoriesAction('categories=all')->execute();
        $this->batchSave()->refusal = new \RuntimeException('SQLSTATE[HY000]: database gone');
        $this->categoriesAction($this->contract('items', 'categories', 'save', 'body'))->execute();

        $this->assertAnswers([[400, ['error' => 'body']], [500, ['error' => 'error']]]);
        self::assertCount(1, $this->logger()->records);
        self::assertSame('cookie_consent.categories', $this->logger()->records[0]['context']['endpoint'] ?? null);
    }

    /**
     * The translate action answers each of the fixture's cases: a translated text, a paused one with its reason, one
     * nothing is set up for, and 400 for an unknown kind or store; the text help is asked once per accepted request
     *
     * @return void
     */
    public function testTranslateAnswersTheContract(): void
    {
        $answered = new TextHelpFake(null, null, new Result(TextHelpOutcome::Answered, 'Wir verwenden Cookies'));
        $paused = new TextHelpFake(
            null,
            null,
            new Result(TextHelpOutcome::Paused, '', '', '', '', '', 'Today’s limit is reached.')
        );
        $absent = new TextHelpFake(null, null, new Result(TextHelpOutcome::NotConfigured));

        $this->translateAction($answered, $this->contract('translate', 'answered', 'body'))->execute();
        $this->translateAction($paused, $this->contract('translate', 'paused', 'body'))->execute();
        $this->translateAction($absent, $this->contract('translate', 'notConfigured', 'body'))->execute();
        $this->translateAction($absent, $this->contract('translate', 'unknownKind', 'body'))->execute();
        $this->translateAction($absent, $this->contract('translate', 'unknownStore', 'body'))->execute();
        $this->translateAction($absent, ['text' => 'Reject all', 'kind' => 'button_label', 'from' => '0', 'to' => 2])
            ->execute();

        $this->assertAnswers([
            [null, $this->contract('translate', 'answered', 'answer')],
            [null, $this->contract('translate', 'paused', 'answer')],
            [null, $this->contract('translate', 'notConfigured', 'answer')],
            [400, $this->contract('translate', 'unknownKind', 'answer')],
            [400, $this->contract('translate', 'unknownStore', 'answer')],
            [400, ['error' => 'body']],
        ]);
        self::assertSame([['We use cookies', TextHelpTextKind::BannerTitle, 0, 2]], $answered->translations);
        self::assertCount(1, $absent->translations);
        self::assertSame([], $this->logger()->records);
    }

    /**
     * The translate action is allowed when the user may open the setup, the declaration or the observed names, and
     * only then
     *
     * @return void
     */
    public function testTranslateIsAllowedForAnyScreenThatTranslates(): void
    {
        foreach (Translate::ALLOWED_RESOURCES as $resource) {
            self::assertTrue($this->guardedTranslate([$resource])->allowed(), $resource);
        }
        self::assertFalse($this->guardedTranslate(['Hryvinskyi_CookieConsent::config'])->allowed());
        self::assertFalse($this->guardedTranslate([])->allowed());
        self::assertSame(
            [
                'Hryvinskyi_CookieConsent::setup',
                'Hryvinskyi_CookieConsent::declaration',
                'Hryvinskyi_CookieConsent::observed',
            ],
            Translate::ALLOWED_RESOURCES
        );
    }

    /**
     * Assert the answers given, in order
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
     * The revision save over a request with the body
     *
     * @param mixed $body
     * @return RevisionSaveAction
     */
    private function revisionAction(mixed $body): RevisionSaveAction
    {
        return new RevisionSaveAction(
            $this->context($body),
            $this->jsonBody(),
            $this->seenRevisionRaise(),
            $this->jsonAnswer()
        );
    }

    /**
     * The categories save over a request with the body
     *
     * @param mixed $body
     * @return CategoriesSaveAction
     */
    private function categoriesAction(mixed $body): CategoriesSaveAction
    {
        return new CategoriesSaveAction(
            $this->context($body),
            $this->jsonBody(),
            $this->categoriesSave(),
            $this->jsonAnswer()
        );
    }

    /**
     * The translate action over text help as given and a request with the body; stores 0, 1 and 2 exist
     *
     * @param TextHelpFake $textHelp
     * @param mixed $body
     * @return Translate
     */
    private function translateAction(TextHelpFake $textHelp, mixed $body): Translate
    {
        return new Translate(
            $this->context($body),
            $this->jsonBody(),
            new TextTranslation($textHelp, new StoreIdsFake([0, 1, 2])),
            $this->jsonAnswer()
        );
    }

    /**
     * The translate action for a user allowed exactly the resources given
     *
     * @param list<string> $allowed
     * @return GuardedTranslate
     */
    private function guardedTranslate(array $allowed): GuardedTranslate
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => in_array($resource, $allowed, true)
        );

        return new GuardedTranslate(
            $this->context([], $authorization),
            $this->jsonBody(),
            new TextTranslation(
                new TextHelpFake(null, new Availability(TextHelpAvailability::NotConfigured)),
                new StoreIdsFake()
            ),
            $this->jsonAnswer()
        );
    }

    /**
     * An admin action context whose request carries the body, as JSON unless given as text
     *
     * @param mixed $body
     * @param AuthorizationInterface|null $authorization
     * @return Context
     */
    private function context(mixed $body, ?AuthorizationInterface $authorization = null): Context
    {
        $request = $this->createMock(RequestContentInterface::class);
        $request->method('getContent')->willReturn(
            is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
        );
        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getAuthorization')->willReturn(
            $authorization ?? $this->createMock(AuthorizationInterface::class)
        );

        return $context;
    }

    /**
     * The real JSON body reader
     *
     * @return JsonBody
     */
    private function jsonBody(): JsonBody
    {
        return new JsonBody(new JsonSerializer());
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
