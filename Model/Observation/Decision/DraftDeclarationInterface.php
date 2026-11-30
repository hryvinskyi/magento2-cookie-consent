<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * A person's declaration of one waiting observation from a draft: the tracker, the observation and the rule for its
 * host in one transaction
 *
 * Every refusal is an outcome and leaves everything as it was; only a failure to store is an exception.
 */
interface DraftDeclarationInterface
{
    /**
     * Declare the observation as the draft says, stamped
     *
     * @param int $observationId
     * @param ObservationDraftInterface $draft
     * @param DecisionStamp $stamp
     * @return DeclareOutcomeInterface
     * @throws CouldNotSaveException
     */
    public function declare(
        int $observationId,
        ObservationDraftInterface $draft,
        DecisionStamp $stamp
    ): DeclareOutcomeInterface;
}
