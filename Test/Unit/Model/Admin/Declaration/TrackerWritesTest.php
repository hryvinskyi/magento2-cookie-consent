<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerEditorListInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerListing;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerRowsPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerWrites;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerDraft;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration\Fake\TrackerEditingFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\ChangesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A tracker write is read from its body, run through the editor, and answered with the trackers of the scope after
 * it: the id written on success, the refusal as part of the answer, and a body of the wrong shape refused whole
 */
class TrackerWritesTest extends TestCase
{
    /**
     * @var TrackerEditingFake
     */
    private TrackerEditingFake $editing;

    public function testASaveWithoutAnIdAddsAndAnswersTheIdAndTheListing(): void
    {
        $answer = $this->writes()->save($this->body(['id' => null, 'pattern' => '_new', 'store' => 2]));

        self::assertSame(['add _new store 2'], $this->editing->calls);
        self::assertSame(7, $answer['id']);
        self::assertNull($answer['refused']);
        self::assertSame(['trackers', 'changes', 'lifetimeDays', 'id', 'refused'], array_keys($answer));
    }

    public function testASaveWithAnIdUpdatesThatTracker(): void
    {
        $answer = $this->writes()->save($this->body(['id' => 7, 'pattern' => '_ga']));

        self::assertSame(['update 7 _ga store 0'], $this->editing->calls);
        self::assertSame(7, $answer['id']);
    }

    public function testARefusalIsPartOfTheAnswerWithoutAnId(): void
    {
        $refused = $this->writes(new TrackerRuleException(TrackerRuleReason::PatternTaken))
            ->save($this->body(['pattern' => '_ga']));

        self::assertNull($refused['id']);
        self::assertSame(['reason' => 'pattern_taken', 'patternReason' => null], $refused['refused']);
    }

    public function testAPatternOutsideTheGrammarCarriesItsOwnReason(): void
    {
        $refusal = new TrackerRuleException(TrackerRuleReason::PatternInvalid, InvalidPatternReason::Empty);

        $refused = $this->writes($refusal)->save($this->body(['pattern' => '']));

        self::assertSame(['reason' => 'pattern_invalid', 'patternReason' => 'empty'], $refused['refused']);
    }

    public function testATrackerThatIsGoneIsRefusedAsUnknown(): void
    {
        $refused = $this->writes(new NoSuchEntityException(__('Gone.')))->remove(['store' => 0, 'id' => 3]);

        self::assertSame(['reason' => 'unknown_tracker', 'patternReason' => null], $refused['refused']);
    }

    public function testARemoveRunsTheEditorAndAnswersNoId(): void
    {
        $answer = $this->writes()->remove(['store' => 0, 'id' => 3]);

        self::assertSame(['remove 3'], $this->editing->calls);
        self::assertNull($answer['id']);
        self::assertNull($answer['refused']);
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('malformedBodies')]
    public function testABodyOfTheWrongShapeIsRefusedWholeAndNothingRuns(array $body, string $reason): void
    {
        try {
            $this->writes()->save($body);
            self::fail('The body was not refused.');
        } catch (InvalidWizardRequestException $refusal) {
            self::assertSame($reason, $refusal->getReason());
        }
        self::assertSame([], $this->editing->calls);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function malformedBodies(): array
    {
        $good = self::bodyOf();

        return [
            'no store' => [array_diff_key($good, ['store' => 1]), 'body'],
            'a store view without a storefront' => [['store' => 9] + $good, DeclarationRequest::UNKNOWN_STORE],
            'an id that is text' => [['id' => '7'] + $good, 'body'],
            'an id below one' => [['id' => 0] + $good, 'body'],
            'a kind that does not exist' => [['kind' => 'beacon'] + $good, TrackerRequest::REASON_UNKNOWN_KIND],
            'a pattern that is a number' => [['pattern' => 5] + $good, 'body'],
            'no category' => [array_diff_key($good, ['category' => 1]), 'body'],
            'a purpose that is null' => [['purpose' => null] + $good, 'body'],
        ];
    }

    /**
     * @param array<string, mixed> $change
     * @return array<string, mixed>
     */
    private function body(array $change = []): array
    {
        return $change + self::bodyOf();
    }

    /**
     * @return array<string, mixed>
     */
    private static function bodyOf(): array
    {
        return [
            'store' => 0,
            'id' => null,
            'pattern' => '_ga',
            'kind' => 'cookie',
            'category' => 'statistics',
            'provider' => 'Google',
            'providerUrl' => '',
            'purpose' => 'Counts visits.',
            'retention' => '2 years',
        ];
    }

    private function writes(?\Throwable $refusal = null): TrackerWrites
    {
        $this->editing = new TrackerEditingFake($refusal);
        $drafts = new class implements TrackerDraftFactoryInterface {
            public function create(
                string $pattern,
                StorageKind $storageKind,
                string $categoryCode,
                string $provider = '',
                string $providerUrl = '',
                string $purpose = '',
                string $retention = ''
            ): TrackerDraftInterface {
                return new TrackerDraft(
                    $pattern,
                    $storageKind,
                    $categoryCode,
                    $provider,
                    $providerUrl,
                    $purpose,
                    $retention
                );
            }
        };
        $list = new class implements TrackerEditorListInterface {
            public function forStore(int $storeId): array
            {
                return [];
            }
        };

        return new TrackerWrites(
            $this->editing,
            new TrackerListing(
                $list,
                new TrackerRowsPresenter(new StoreProviderFake()),
                new ChangesFake(4, [], new \DateTimeImmutable('@0')),
                new PhraseTranslatorFake(),
                new ConsentSettingsFake()
            ),
            new TrackerRequest($drafts),
            new DeclarationRequest(new StorefrontStoresFake([1, 2]))
        );
    }
}
