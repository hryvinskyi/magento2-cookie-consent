<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DraftDeclarationInterface;

/**
 * A declaration that answers as the test scripted it for each observation, and keeps every call
 *
 * An observation the script does not name is gone.
 */
class ScriptedDraftDeclaration implements DraftDeclarationInterface
{
    /**
     * Observation id → the result it ends in, or the error it throws
     *
     * @var array<int, DeclareResult|\Exception>
     */
    public array $script = [];

    /**
     * Every declaration asked for: the observation id, the draft and the stamp
     *
     * @var list<array{0: int, 1: ObservationDraftInterface, 2: DecisionStamp}>
     */
    public array $declared = [];

    public function declare(
        int $observationId,
        ObservationDraftInterface $draft,
        DecisionStamp $stamp
    ): DeclareOutcomeInterface {
        $this->declared[] = [$observationId, $draft, $stamp];
        $answer = $this->script[$observationId] ?? DeclareResult::Gone;
        if ($answer instanceof \Exception) {
            throw $answer;
        }
        $outcomes = new DeclareOutcomeFactoryFake();

        return $answer === DeclareResult::Declared
            ? $outcomes->declared($answer, $observationId, '_name', 900 + $observationId, '_name', 'statistics')
            : $outcomes->refused($answer, $observationId, '_name');
    }
}
