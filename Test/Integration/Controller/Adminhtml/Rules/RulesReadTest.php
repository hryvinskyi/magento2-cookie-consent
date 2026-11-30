<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Rules;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Blocking rules list endpoint through the real admin, as *Try again* asks for it: everything the page lists,
 * with the rules a merchant stored, and every endpoint of the page refused to an admin without the rules resource
 *
 * The parent class adds the access tests for the list's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class RulesReadTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const LIST = 'backend/cookieconsent/rules/list';
    private const SAVE = 'backend/cookieconsent/rules/save';
    private const TOGGLE = 'backend/cookieconsent/rules/toggle';
    private const CATEGORY = 'backend/cookieconsent/rules/category';
    private const DELETE = 'backend/cookieconsent/rules/delete';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::rules';

    /**
     * @var string
     */
    protected $uri = self::LIST;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testTheListAnswersEveryPartTheFirstStateHolds(): void
    {
        $factory = $this->testObjectManager()->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $repository = $this->testObjectManager()->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);
        $id = (int) $repository->save(
            $factory->create(RuleTarget::ScriptSrc, 'static.example.net/js', 'statistics', 'Analytics')
        )->getId();

        $answer = $this->read(self::LIST, []);

        foreach (['rules', 'contributed', 'uncovered', 'categories', 'howItWorks'] as $part) {
            self::assertIsArray($answer[$part] ?? null, $part);
        }
        self::assertSame(7, $answer['days']);
        self::assertSame(30, $answer['staleDays']);
        $rules = array_column((array) $answer['rules'], null, 'id');
        self::assertSame('Analytics', $this->at($rules, $id, 'label'));
        self::assertSame('script', $this->at($rules, $id, 'kind'));
        self::assertSame('statistics', $this->at($rules, $id, 'category'));
        self::assertTrue($this->at($rules, $id, 'active'));
        self::assertNull($this->at($rules, $id, 'replacement'));
        self::assertSame([], $this->at($rules, $id, 'seen'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function endpoints(): array
    {
        return [
            'the list' => [self::LIST, HttpRequest::METHOD_GET],
            'the save' => [self::SAVE, HttpRequest::METHOD_POST],
            'the toggle' => [self::TOGGLE, HttpRequest::METHOD_POST],
            'the category change' => [self::CATEGORY, HttpRequest::METHOD_POST],
            'the delete' => [self::DELETE, HttpRequest::METHOD_POST],
        ];
    }

    /**
     * One refusal per test: the refusal renders the admin's denied page, whose layout loads once per test.
     */
    #[DataProvider('endpoints')]
    public function testEveryEndpointIsRefusedToAnAdminWithoutTheRulesResource(string $path, string $method): void
    {
        $this->allowOnly(['Hryvinskyi_CookieConsent::records']);

        $this->newAdminExchange();
        $this->askAsTheBrowser($method, ['id' => 1, 'on' => true, 'category' => 'marketing']);
        $this->follow($path);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode(), $path);
    }
}
