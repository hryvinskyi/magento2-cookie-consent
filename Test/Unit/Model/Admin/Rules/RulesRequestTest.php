<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleKind;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the Blocking rules page's writes are sent is read field by field: a body of the wrong shape, a kind or an
 * origin the page does not send are refused with their reasons before anything is stored
 */
class RulesRequestTest extends TestCase
{
    public function testASaveOfANewRuleReadsEveryFieldAndDefaultsTheOriginToHand(): void
    {
        $submission = $this->request()->save([
            'kind' => 'embed',
            'name' => 'Video',
            'patterns' => ['video.example.net/embed', '*.example.org'],
            'category' => 'marketing',
            'placeholder' => false,
            'title' => 'Example video',
        ]);

        self::assertSame(
            [
                'id' => null,
                'kind' => RuleKind::Embed,
                'label' => 'Video',
                'patterns' => ['video.example.net/embed', '*.example.org'],
                'category' => 'marketing',
                'placeholder' => false,
                'title' => 'Example video',
                'origin' => RuleOrigin::Hand,
            ],
            $submission
        );
    }

    public function testARuleOpenedFromAHostCarriesTheObservedOrigin(): void
    {
        $submission = $this->request()->save($this->body(['origin' => 'observed']));

        self::assertSame(RuleOrigin::Observed, $submission['origin']);
    }

    public function testAnEditNamesTheRuleAndMayBeAnInlineScript(): void
    {
        $submission = $this->request()->save($this->body(['id' => 9, 'kind' => 'inline']));

        self::assertSame(9, $submission['id']);
        self::assertSame(RuleKind::Inline, $submission['kind']);
    }

    public function testAnInlineScriptIsNeverAdded(): void
    {
        $this->assertRefusedAs(RulesRequest::INVALID_KIND, $this->body(['kind' => 'inline']));
    }

    public function testTheSetupIsNotAnOriginThePageSends(): void
    {
        $this->assertRefusedAs(RulesRequest::INVALID_ORIGIN, $this->body(['origin' => 'setup']));
    }

    public function testAKindThePageDoesNotKnowIsRefusedAsAKind(): void
    {
        $this->assertRefusedAs(RulesRequest::INVALID_KIND, $this->body(['kind' => 'iframe']));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function badSaves(): array
    {
        return [
            'no kind' => [['kind' => null]],
            'a name that is no text' => [['name' => 4]],
            'no name' => [['name' => null]],
            'patterns that are no list' => [['patterns' => 'a.example.net']],
            'patterns that are an object' => [['patterns' => ['first' => 'a.example.net']]],
            'a pattern that is no text' => [['patterns' => ['a.example.net', 3]]],
            'an empty category' => [['category' => '']],
            'a category that is no text' => [['category' => 7]],
            'a placeholder that is no flag' => [['placeholder' => 'yes']],
            'a title that is no text' => [['title' => false]],
            'an id of zero' => [['id' => 0]],
            'an id that is text' => [['id' => '5']],
        ];
    }

    /**
     * @param array<string, mixed> $change
     */
    #[DataProvider('badSaves')]
    public function testASaveOfTheWrongShapeIsRefused(array $change): void
    {
        $this->expectException(InvalidWizardRequestException::class);

        $this->request()->save($this->body($change));
    }

    public function testNoPatternsIsNotAnInvalidBodyButARefusalOfTheRulesOfARule(): void
    {
        self::assertSame([], $this->request()->save($this->body(['patterns' => []]))['patterns']);
    }

    public function testATitleAndAPlaceholderMayBeLeftOut(): void
    {
        $body = $this->body();
        unset($body['title'], $body['placeholder']);

        $submission = $this->request()->save($body);

        self::assertSame('', $submission['title']);
        self::assertTrue($submission['placeholder']);
    }

    public function testATogglePlacesARuleOnOrOff(): void
    {
        self::assertSame(['id' => 5, 'on' => false], $this->request()->toggle(['id' => 5, 'on' => false]));
    }

    public function testACategoryChangeNamesTheRuleAndTheCategory(): void
    {
        self::assertSame(
            ['id' => 5, 'category' => 'statistics'],
            $this->request()->category(['id' => 5, 'category' => 'statistics'])
        );
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function badOthers(): array
    {
        return [
            'a toggle without an id' => ['toggle', ['on' => true]],
            'a toggle without the state' => ['toggle', ['id' => 5]],
            'a toggle with a text state' => ['toggle', ['id' => 5, 'on' => 'true']],
            'a category change without a category' => ['category', ['id' => 5]],
            'a category change without an id' => ['category', ['category' => 'marketing']],
            'a delete without an id' => ['id', []],
            'a delete with a negative id' => ['id', ['id' => -1]],
        ];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('badOthers')]
    public function testAToggleACategoryChangeOrADeleteOfTheWrongShapeIsRefused(string $method, array $body): void
    {
        $this->expectException(InvalidWizardRequestException::class);

        $this->request()->{$method}($body);
    }

    private function request(): RulesRequest
    {
        return new RulesRequest();
    }

    /**
     * A body that is a save of a new script, with the changes given
     *
     * @param array<string, mixed> $change
     * @return array<string, mixed>
     */
    private function body(array $change = []): array
    {
        return $change + [
            'kind' => 'script',
            'name' => 'Analytics',
            'patterns' => ['static.example.net'],
            'category' => 'statistics',
            'placeholder' => true,
            'title' => '',
        ];
    }

    /**
     * @param array<string, mixed> $body
     */
    private function assertRefusedAs(string $reason, array $body): void
    {
        try {
            $this->request()->save($body);
        } catch (InvalidWizardRequestException $refusal) {
            self::assertSame($reason, $refusal->getReason());

            return;
        }
        self::fail('The save was not refused.');
    }
}
