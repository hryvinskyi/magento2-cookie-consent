<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\DraftItemProviderInterface;
use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionSince;
use Hryvinskyi\CookieConsent\Model\Revision\SeenRevisionRaise;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\RevisionItem;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\RevisionDateFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\RevisionRaiseFake;
use PHPUnit\Framework\TestCase;

/**
 * The revision item: its id, access rule and endpoint; its slice, the current revision and the date it was written;
 * its save, which raises from the revision seen only while that is the current one, so the same body raises once
 */
class RevisionItemTest extends TestCase
{
    use ConsentWizardScenario;

    /**
     * The item is `revision` under the setup's access rule, saved at its own endpoint, and its slice is the fixture's
     *
     * @return void
     */
    public function testItemAndSliceAreTheContracts(): void
    {
        $item = new RevisionItem($this->revision(), $this->revisionSince());

        self::assertMatchesRegularExpression(DraftItemProviderInterface::ID_PATTERN, $item->getId());
        self::assertSame('revision', $item->getId());
        self::assertSame('Hryvinskyi_CookieConsent::setup', $item->getAclResource());
        $this->assertContract($item->getEndpoints(), 'items', 'revision', 'endpoints');
        $this->assertContract($item->state(), 'items', 'revision', 'state');
    }

    /**
     * A revision the history holds no row for has no date
     *
     * @return void
     */
    public function testUndatedRevisionHasNoSince(): void
    {
        $item = new RevisionItem($this->revision(), new RevisionSince(new RevisionDateFake()));

        self::assertSame(['current' => 4, 'since' => null], $item->state());
    }

    /**
     * The save raises from the revision seen with the manual cause and answers the new slice; the same body again
     * answers "not raised" and raises nothing more
     *
     * @return void
     */
    public function testSaveRaisesOnceFromTheRevisionSeen(): void
    {
        $raise = new RevisionRaiseFake($this->revision());
        $save = new SeenRevisionRaise($raise, $this->revisionSince());

        $this->assertContract(
            $save->raise($this->contractBody('items', 'revision', 'save', 'body')),
            'items',
            'revision',
            'save',
            'answer'
        );
        $this->assertContract(
            $save->raise($this->contractBody('items', 'revision', 'repeat', 'body')),
            'items',
            'revision',
            'repeat',
            'answer'
        );
        self::assertSame(5, $this->revision()->current());
        self::assertSame([[4, RevisionCause::Manual], [4, RevisionCause::Manual]], $raise->calls);
    }

    /**
     * A revision that never existed is refused as `unknown_revision`, one that can go no higher as `exhausted`, and
     * a body without a whole number as `body`
     *
     * @return void
     */
    public function testRefusals(): void
    {
        self::assertSame('unknown_revision', $this->refusal($this->contract('items', 'revision', 'unknown', 'body')));
        self::assertSame('body', $this->refusal(['seen' => '4']));
        self::assertSame('body', $this->refusal([]));

        $exhausted = new SeenRevisionRaise(new RevisionRaiseFake($this->revision(), 4), $this->revisionSince());
        try {
            $exhausted->raise(['seen' => 4]);
            self::fail('A revision that can go no higher was raised.');
        } catch (InvalidWizardRequestException $refusal) {
            self::assertSame('exhausted', $refusal->getReason());
        }
        self::assertSame(4, $this->revision()->current());
    }

    /**
     * The reason the save refuses a body with
     *
     * @param mixed $body
     * @return string
     */
    private function refusal(mixed $body): string
    {
        self::assertIsArray($body);
        try {
            $this->seenRevisionRaise()->raise($body);
        } catch (InvalidWizardRequestException $refusal) {
            return $refusal->getReason();
        }
        self::fail('The body was not refused.');
    }
}
