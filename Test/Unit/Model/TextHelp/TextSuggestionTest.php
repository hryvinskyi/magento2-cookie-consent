<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreIdsInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\Draft;
use Hryvinskyi\CookieConsent\Model\TextHelp\Result;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextSuggestion;
use Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake\AskedTextHelp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A suggestion is asked with what the drawer holds of the tracker and answered as text help answered it: the texts it
 * suggested when it answered, its reason when it did not; a request of the wrong shape never reaches it
 */
class TextSuggestionTest extends TestCase
{
    /**
     * @var AskedTextHelp
     */
    private AskedTextHelp $textHelp;

    public function testWhatTheDrawerHoldsIsAskedForTheStoreViewAndTheAnswerCarriesOnlyWhatWasSuggested(): void
    {
        $result = new Result(TextHelpOutcome::Answered, 'Zählt Besuche.', 'statistics', 'Google', '', '2 Jahre');

        $answer = $this->suggestion($result)
            ->answer([
                'store' => 2,
                'name' => ' _ga ',
                'kind' => 'local_storage',
                'provider' => ' Google ',
                'initiatorHost' => 'www.googletagmanager.com',
                'category' => '',
                'purpose' => 'Counts visits.',
            ]);

        self::assertSame(
            [
                'outcome' => 'answered',
                'text' => 'Zählt Besuche.',
                'category' => 'statistics',
                'provider' => 'Google',
                'retention' => '2 Jahre',
            ],
            $answer
        );
        self::assertCount(1, $this->textHelp->asked);
        [$draft, $store] = $this->textHelp->asked[0];
        self::assertSame(2, $store);
        self::assertSame('_ga', $draft->getName());
        self::assertSame(StorageKind::LocalStorage, $draft->getStorageKind());
        self::assertSame('Google', $draft->getProvider());
        self::assertSame('www.googletagmanager.com', $draft->getInitiatorHost());
        self::assertSame('Counts visits.', $draft->getPurpose());
    }

    public function testTheOptionalFieldsMayBeLeftOut(): void
    {
        $answer = $this->suggestion(new Result(TextHelpOutcome::Answered, 'Counts.'))
            ->answer(['store' => 0, 'name' => '_ga', 'kind' => 'cookie']);

        self::assertSame(['outcome' => 'answered', 'text' => 'Counts.'], $answer);
    }

    public function testAnUnansweredRequestAnswersItsOutcomeAndItsReasonWhenItHasOne(): void
    {
        $body = ['store' => 0, 'name' => '_ga', 'kind' => 'cookie'];

        self::assertSame(
            ['outcome' => 'paused', 'reason' => 'The daily limit is reached.'],
            $this->suggestion(new Result(TextHelpOutcome::Paused, reason: 'The daily limit is reached.'))->answer($body)
        );
        self::assertSame(
            ['outcome' => 'not_configured'],
            $this->suggestion(new Result(TextHelpOutcome::NotConfigured))->answer($body)
        );
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('refusedBodies')]
    public function testARequestOfTheWrongShapeIsRefusedBeforeTextHelpIsAsked(array $body, string $reason): void
    {
        try {
            $this->suggestion(new Result(TextHelpOutcome::Answered, 'x'))->answer($body);
            self::fail('The body was not refused.');
        } catch (InvalidWizardRequestException $refusal) {
            self::assertSame($reason, $refusal->getReason());
        }
        self::assertSame([], $this->textHelp->asked);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function refusedBodies(): array
    {
        $good = ['store' => 1, 'name' => '_ga', 'kind' => 'cookie'];

        return [
            'no name' => [array_diff_key($good, ['name' => 1]), 'body'],
            'a name of spaces' => [['name' => '   '] + $good, 'body'],
            'a store that is text' => [['store' => '1'] + $good, 'body'],
            'a provider that is a number' => [['provider' => 4] + $good, 'body'],
            'a kind that does not exist' => [['kind' => 'beacon'] + $good, TextSuggestion::REASON_UNKNOWN_KIND],
            'a store that does not exist' => [['store' => 99] + $good, TextSuggestion::REASON_UNKNOWN_STORE],
        ];
    }

    private function suggestion(TextHelpResultInterface $result): TextSuggestion
    {
        $this->textHelp = new AskedTextHelp($result);
        $drafts = new class implements TextHelpDraftFactoryInterface {
            public function create(
                string $name,
                StorageKind $storageKind,
                string $provider = '',
                string $initiatorHost = '',
                string $categoryCode = '',
                string $purpose = ''
            ): TextHelpDraftInterface {
                return new Draft($name, $storageKind, $provider, $initiatorHost, $categoryCode, $purpose);
            }
        };
        $stores = new class implements StoreIdsInterface {
            public function all(): array
            {
                return [0, 1, 2];
            }
        };

        return new TextSuggestion($this->textHelp, $drafts, $stores);
    }
}
