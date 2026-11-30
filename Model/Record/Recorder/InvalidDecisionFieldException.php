<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder;

/**
 * A decision body with a field that cannot be taken as it is
 *
 * Names the field and nothing else: the refused value is whatever an anonymous caller sent, and it is neither
 * echoed nor logged. Carries no text meant for a person; the web API refusal words it.
 */
class InvalidDecisionFieldException extends \DomainException
{
    /**
     * @param DecisionField $field
     */
    public function __construct(private readonly DecisionField $field)
    {
        parent::__construct('The decision field is refused: ' . $field->value);
    }

    /**
     * The field that was refused
     *
     * @return DecisionField
     */
    public function getField(): DecisionField
    {
        return $this->field;
    }
}
