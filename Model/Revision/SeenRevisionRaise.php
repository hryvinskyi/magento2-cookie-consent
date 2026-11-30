<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Revision;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseInterface;

/**
 * An admin's request to ask every visitor again, from the revision the admin saw
 *
 * The body is `{"seen": 4}`. The raise happens only while the revision seen is the current one, so the same body sent
 * again — a double click, a retried request, a second admin at the same moment — raises nothing more. The answer is
 * the revision after it and whether this request raised it: `{"current", "since", "raised"}`. A body without a whole
 * number is refused as a bad body, a revision that never existed as `unknown_revision`, a revision that can go no
 * higher as `exhausted`; each refusal is the admin endpoints' request refusal, which they answer with status 400.
 */
class SeenRevisionRaise
{
    private const SEEN = 'seen';

    /**
     * The refusals of a raise a request can cause, as the endpoints answer them
     */
    private const REFUSALS = [InvalidRevisionReason::UnknownRevision, InvalidRevisionReason::Exhausted];

    /**
     * @param RevisionRaiseInterface $revisionRaise
     * @param RevisionSince $revisionSince
     */
    public function __construct(
        private readonly RevisionRaiseInterface $revisionRaise,
        private readonly RevisionSince $revisionSince
    ) {
    }

    /**
     * Raise from the revision the body names and answer the revision after it
     *
     * @param array<mixed> $body the decoded request body
     * @return array{current: int, since: string|null, raised: bool}
     * @throws InvalidWizardRequestException the body names no revision, or the raise is refused
     */
    public function raise(array $body): array
    {
        $seen = $body[self::SEEN] ?? null;
        if (!is_int($seen)) {
            throw new InvalidWizardRequestException(
                InvalidWizardRequestException::REASON_BODY,
                'The revision save needs "seen" as a whole number.'
            );
        }

        try {
            $result = $this->revisionRaise->raiseFrom($seen, RevisionCause::Manual);
        } catch (InvalidRevisionException $refusal) {
            if (!in_array($refusal->getReason(), self::REFUSALS, true)) {
                throw $refusal;
            }
            throw new InvalidWizardRequestException(
                $refusal->getReason()->value,
                sprintf('The revision cannot be raised from %d.', $seen),
                $refusal
            );
        }

        return $this->revisionSince->of($result->getRevision()) + ['raised' => $result->isRaised()];
    }
}
