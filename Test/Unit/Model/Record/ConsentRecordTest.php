<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionReason;
use Hryvinskyi\CookieConsent\Model\Record\InvalidRecordException;
use Hryvinskyi\CookieConsent\Model\Record\InvalidRecordReason;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A record is refused at construction unless every field is one it may hold, and compares decisions, not deliveries
 */
class ConsentRecordTest extends TestCase
{
    private const ID = '3f2b8c1e-9d4a-4e6b-a1c2-7d8e9f0a1b2c';
    private const REPLACED = '0a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d';
    private const HASH = 'a3f1c2d4e5b6978812ab34cd56ef7890a1b2c3d4e5f60718293a4b5c6d7e8f90';
    private const DECIDED = 1794528000;
    private const RECORDED = 1794528005;

    /**
     * The fields of a valid record, by parameter name
     *
     * @return array{
     *     consentId: string,
     *     storeId: int,
     *     policyHash: string,
     *     revision: int,
     *     method: DecisionMethod,
     *     grantedCodes: list<string>,
     *     decidedAt: int,
     *     recordedAt: int,
     *     userAgent: string,
     *     replacesId: string|null,
     *     ip: string|null
     * }
     */
    private static function valid(): array
    {
        return [
            'consentId' => self::ID,
            'storeId' => 1,
            'policyHash' => self::HASH,
            'revision' => 3,
            'method' => DecisionMethod::Custom,
            'grantedCodes' => ['necessary', 'statistics'],
            'decidedAt' => self::DECIDED,
            'recordedAt' => self::RECORDED,
            'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64)',
            'replacesId' => self::REPLACED,
            'ip' => '203.0.113.0',
        ];
    }

    /**
     * A record from the valid fields with some replaced
     *
     * @param array<string, mixed> $changes
     * @return ConsentRecordInterface
     */
    private function record(array $changes = []): ConsentRecordInterface
    {
        $fields = array_replace(self::valid(), $changes);
        /** @var array{consentId: string, storeId: int, policyHash: string, revision: int, method: DecisionMethod, grantedCodes: list<string>, decidedAt: int, recordedAt: int, userAgent: string, replacesId: string|null, ip: string|null} $fields */

        return (new ConsentRecordFactoryFake())->create(
            $fields['consentId'],
            $fields['storeId'],
            $fields['policyHash'],
            $fields['revision'],
            $fields['method'],
            $fields['grantedCodes'],
            $fields['decidedAt'],
            $fields['recordedAt'],
            $fields['userAgent'],
            $fields['replacesId'],
            $fields['ip']
        );
    }

    public function testAValidRecordHoldsWhatItWasGiven(): void
    {
        $record = $this->record();

        self::assertSame(self::ID, $record->getConsentId());
        self::assertSame(self::REPLACED, $record->getReplacesId());
        self::assertSame(1, $record->getStoreId());
        self::assertSame(self::HASH, $record->getPolicyHash());
        self::assertSame(3, $record->getRevision());
        self::assertSame(DecisionMethod::Custom, $record->getMethod());
        self::assertSame(['necessary', 'statistics'], $record->getGrantedCodes());
        self::assertSame(self::DECIDED, $record->getDecidedAt());
        self::assertSame(self::RECORDED, $record->getRecordedAt());
        self::assertSame('203.0.113.0', $record->getIp());
        self::assertSame('Mozilla/5.0 (X11; Linux x86_64)', $record->getUserAgent());
    }

    public function testARecordWithoutTheOptionalValuesHoldsNone(): void
    {
        $record = $this->record(['replacesId' => null, 'ip' => null, 'userAgent' => '']);

        self::assertNull($record->getReplacesId());
        self::assertNull($record->getIp());
        self::assertSame('', $record->getUserAgent());
        self::assertSame(DecisionSource::Unknown, $record->getSource(), 'A record kept without a source.');
        self::assertSame('', $record->getPage());
    }

    public function testARecordHoldsWhereTheDecisionWasMade(): void
    {
        $record = $this->placed('/women/tops.html', DecisionSource::Embed);

        self::assertSame(DecisionSource::Embed, $record->getSource());
        self::assertSame('/women/tops.html', $record->getPage());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusedPages(): array
    {
        return [
            'a query string' => ['/checkout?email=jane@example.com'],
            'a fragment' => ['/account#token'],
            'a control character' => ["/cart\n"],
            'no leading slash' => ['cart'],
            'two hundred and fifty-six bytes' => ['/' . str_repeat('a', 255)],
            'invalid UTF-8' => ["/caf\xe9"],
        ];
    }

    #[DataProvider('refusedPages')]
    public function testAPageThatIsNotABarePathIsRefused(string $page): void
    {
        try {
            $this->placed($page, DecisionSource::Banner);
            self::fail('The record was built.');
        } catch (InvalidRecordException $e) {
            self::assertSame(InvalidRecordReason::Page, $e->getReason());
        }
    }

    public function testWhereTheDecisionWasMadeIsNoPartOfTheDecision(): void
    {
        $first = $this->placed('/women.html', DecisionSource::Banner);
        $replay = $this->placed('/men.html', DecisionSource::Api);

        self::assertTrue($first->sameDecisionAs($replay));
        self::assertTrue($first->sameDecisionAs($this->record()));
    }

    public function testAnIpv6AddressWithItsHostPartZeroedIsAccepted(): void
    {
        self::assertSame('2001:db8:abcd::', $this->record(['ip' => '2001:db8:abcd::'])->getIp());
    }

    /**
     * @return array<string, array{array<string, mixed>, InvalidDecisionReason}>
     */
    public static function refusedDecisions(): array
    {
        return [
            'an upper-case consent id' => [['consentId' => strtoupper(self::ID)], InvalidDecisionReason::InvalidId],
            'a consent id that is not version 4' => [
                ['consentId' => '3f2b8c1e-9d4a-1e6b-a1c2-7d8e9f0a1b2c'],
                InvalidDecisionReason::InvalidId,
            ],
            'an empty consent id' => [['consentId' => ''], InvalidDecisionReason::InvalidId],
            'revision 0' => [['revision' => 0], InvalidDecisionReason::InvalidRevision],
            'a revision of ten digits' => [['revision' => 1000000000], InvalidDecisionReason::InvalidRevision],
            'a decided time of nine digits' => [['decidedAt' => 999999999], InvalidDecisionReason::InvalidTime],
            'no granted code' => [['grantedCodes' => []], InvalidDecisionReason::InvalidCode],
            'a code outside the grammar' => [['grantedCodes' => ['Necessary']], InvalidDecisionReason::InvalidCode],
            'a code holding the separator' => [['grantedCodes' => ['a-b']], InvalidDecisionReason::InvalidCode],
            'a repeated code' => [['grantedCodes' => ['necessary', 'necessary']], InvalidDecisionReason::InvalidCode],
            '33 codes' => [
                ['grantedCodes' => array_map(static fn (int $i): string => 'c' . $i, range(1, 33))],
                InvalidDecisionReason::InvalidCode,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $changes
     * @param InvalidDecisionReason $reason
     */
    #[DataProvider('refusedDecisions')]
    public function testADecisionTheConsentCookieCouldNotHoldIsRefused(
        array $changes,
        InvalidDecisionReason $reason
    ): void {
        try {
            $this->record($changes);
            self::fail('The record was built.');
        } catch (InvalidDecisionException $exception) {
            self::assertSame($reason, $exception->getReason());
        }
    }

    /**
     * @return array<string, array{array<string, mixed>, InvalidRecordReason}>
     */
    public static function refusedRecords(): array
    {
        return [
            'a replaced consent in upper case' => [
                ['replacesId' => strtoupper(self::REPLACED)],
                InvalidRecordReason::ReplacesId,
            ],
            'an empty replaced consent' => [['replacesId' => ''], InvalidRecordReason::ReplacesId],
            'a negative store id' => [['storeId' => -1], InvalidRecordReason::StoreId],
            'a store id the column cannot hold' => [['storeId' => 65536], InvalidRecordReason::StoreId],
            'an upper-case hash' => [['policyHash' => strtoupper(self::HASH)], InvalidRecordReason::PolicyHash],
            'a short hash' => [['policyHash' => substr(self::HASH, 1)], InvalidRecordReason::PolicyHash],
            'a hash with a line break' => [['policyHash' => self::HASH . "\n"], InvalidRecordReason::PolicyHash],
            'a server time of zero' => [['recordedAt' => 0], InvalidRecordReason::RecordedAt],
            'a server time the column cannot hold' => [['recordedAt' => 2147483648], InvalidRecordReason::RecordedAt],
            'a full IPv4 address' => [['ip' => '203.0.113.77'], InvalidRecordReason::Ip],
            'a full IPv6 address' => [['ip' => '2001:db8:abcd:12::1'], InvalidRecordReason::Ip],
            'an anonymised IPv4-mapped address' => [['ip' => '::ffff:203.0.113.0'], InvalidRecordReason::Ip],
            'an anonymised address spelled otherwise' => [['ip' => '2001:0db8:abcd::'], InvalidRecordReason::Ip],
            'a host name' => [['ip' => 'shop.example.com'], InvalidRecordReason::Ip],
            'an empty address' => [['ip' => ''], InvalidRecordReason::Ip],
            'a user agent of 256 bytes' => [['userAgent' => str_repeat('a', 256)], InvalidRecordReason::UserAgent],
            'a user agent with a line break' => [['userAgent' => "Agent\r\nX: y"], InvalidRecordReason::UserAgent],
            'a user agent that is not UTF-8' => [['userAgent' => "Agent\xFF"], InvalidRecordReason::UserAgent],
        ];
    }

    /**
     * @param array<string, mixed> $changes
     * @param InvalidRecordReason $reason
     */
    #[DataProvider('refusedRecords')]
    public function testAFieldTheRecordMayNotHoldIsRefused(array $changes, InvalidRecordReason $reason): void
    {
        try {
            $this->record($changes);
            self::fail('The record was built.');
        } catch (InvalidRecordException $exception) {
            self::assertSame($reason, $exception->getReason());
            self::assertStringNotContainsString('203.0.113', $exception->getMessage(), 'The value is not repeated.');
        }
    }

    /**
     * The valid record, made on the page and from the source given
     *
     * @param string $page
     * @param DecisionSource $source
     * @return ConsentRecordInterface
     */
    private function placed(string $page, DecisionSource $source): ConsentRecordInterface
    {
        return (new ConsentRecordFactoryFake())->create(
            self::ID,
            1,
            self::HASH,
            3,
            DecisionMethod::Custom,
            ['necessary', 'statistics'],
            self::DECIDED,
            self::RECORDED,
            'Mozilla/5.0 (X11; Linux x86_64)',
            self::REPLACED,
            '203.0.113.0',
            false,
            $page,
            $source
        );
    }

    public function testAUserAgentOfExactly255BytesIsAccepted(): void
    {
        self::assertSame(255, strlen($this->record(['userAgent' => str_repeat('a', 255)])->getUserAgent()));
    }

    public function testTheSameDecisionDeliveredAgainIsTheSameDecision(): void
    {
        $first = $this->record();
        $again = $this->record([
            'recordedAt' => self::RECORDED + 3600,
            'ip' => '198.51.100.0',
            'userAgent' => 'Another browser',
        ]);

        self::assertTrue($first->sameDecisionAs($again));
        self::assertTrue($again->sameDecisionAs($first));
        self::assertTrue($first->sameDecisionAs($this->record(['ip' => null, 'userAgent' => ''])));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function otherDecisions(): array
    {
        return [
            'another store' => [['storeId' => 2]],
            'another policy hash' => [['policyHash' => str_repeat('0', 64)]],
            'another revision' => [['revision' => 4]],
            'another method' => [['method' => DecisionMethod::AcceptAll]],
            'other granted codes' => [['grantedCodes' => ['necessary']]],
            'the granted codes in another order' => [['grantedCodes' => ['statistics', 'necessary']]],
            'another decided time' => [['decidedAt' => self::DECIDED + 1]],
            'another replaced consent' => [['replacesId' => '1a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d']],
            'no replaced consent' => [['replacesId' => null]],
            'another consent id' => [['consentId' => '4f2b8c1e-9d4a-4e6b-a1c2-7d8e9f0a1b2c']],
        ];
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('otherDecisions')]
    public function testADifferenceInTheDecisionIsAnotherDecision(array $changes): void
    {
        $first = $this->record();
        $other = $this->record($changes);

        self::assertFalse($first->sameDecisionAs($other));
        self::assertFalse($other->sameDecisionAs($first));
    }
}
