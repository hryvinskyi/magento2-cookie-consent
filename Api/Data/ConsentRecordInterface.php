<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The server's proof of one consent: which decision, under which policy, what was granted, how and when, and the
 * little the server noted about the caller
 *
 * A record is valid by construction and never changes: the consent id is a lower-case UUID v4, the policy hash 64
 * lower-case hexadecimal characters, the revision 1 to 999 999 999, the decided time ten digits of unix seconds,
 * the granted codes one to 32 distinct category codes. The address is anonymised or absent — a record never holds
 * a full address. The user agent and the page are the only texts the caller chose: valid UTF-8 without control
 * characters and at most 255 bytes, the page a bare path or empty, and both still client text wherever they are
 * shown or exported.
 *
 * Nothing in a record links it to a customer, an order or a session.
 *
 * @api
 */
interface ConsentRecordInterface
{
    /**
     * The id the browser gave the consent, a lower-case UUID v4
     *
     * @return string
     */
    public function getConsentId(): string;

    /**
     * The consent this one replaced, as the browser said; never checked against a stored record
     *
     * @return string|null
     */
    public function getReplacesId(): ?string;

    /**
     * The store view the consent was given on; the store view may have been deleted since
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * The hash of the policy snapshot the visitor was shown
     *
     * @return string
     */
    public function getPolicyHash(): string;

    /**
     * The policy revision the consent was given under
     *
     * @return int
     */
    public function getRevision(): int;

    /**
     * What the visitor did
     *
     * @return DecisionMethod
     */
    public function getMethod(): DecisionMethod;

    /**
     * The granted category codes, in the order the record was given them
     *
     * @return list<string>
     */
    public function getGrantedCodes(): array;

    /**
     * When the browser says the decision was made, in unix seconds
     *
     * @return int
     */
    public function getDecidedAt(): int;

    /**
     * When the server recorded it, by the server's clock, in unix seconds
     *
     * @return int
     */
    public function getRecordedAt(): int;

    /**
     * The caller's address with its host part zeroed, or null when the store keeps none
     *
     * @return string|null
     */
    public function getIp(): ?string;

    /**
     * The caller's user agent, cleaned and cut; client text, to be escaped wherever it goes
     *
     * @return string
     */
    public function getUserAgent(): string;

    /**
     * Whether the decision was made in test mode
     *
     * The server decides it from the request the decision arrived in, never from what the caller sent. A test
     * record is the proof a tester's check looks for; it is never counted in the decision statistics.
     *
     * @return bool
     */
    public function isTest(): bool;

    /**
     * Where on the storefront the decision was made, as the browser said
     *
     * Unknown for a record kept before the source was, and for a source the server does not know.
     *
     * @return DecisionSource
     */
    public function getSource(): DecisionSource;

    /**
     * The path of the page the decision was made on, without query or fragment; empty when not known
     *
     * Client text, to be escaped wherever it goes.
     *
     * @return string
     */
    public function getPage(): string;

    /**
     * Whether the other record holds the same decision
     *
     * Compares the consent id, the store, the policy hash, the revision, the method, the granted codes (their
     * order included), the decided time and the replaced consent. The server's time, the address and the user
     * agent are left out: an honest repeat of the same decision arrives later, and possibly over another
     * connection. The source and the page are left out too: an honest repeat carries the same ones, and a replay
     * that differs only in where the browser says it was made is still the same decision.
     *
     * @param ConsentRecordInterface $other
     * @return bool
     */
    public function sameDecisionAs(ConsentRecordInterface $other): bool;
}
