<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameProblem;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameRules;
use Hryvinskyi\CookieConsent\Model\Tracker\OwnTrackerMoveInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Phrase;
use Magento\Framework\Registry;

/**
 * Refuses a consent cookie name the cookie name rules refuse, with the reason worded, stores it trimmed, and moves
 * the module's own declared consent cookie tracker to the new name
 *
 * The name before the change is the one the configuration held when the save began; one the grammar refuses counts
 * as the documented default, as the storefront reads it. The tracker is moved after the value is written and inside
 * the same save, so a move the tracker rules refuse takes the new name back with it.
 */
class CookieName extends Value
{
    /**
     * The consent cookie's name before this save; null until the save begins
     *
     * @var string|null
     */
    private ?string $previousName = null;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param CookieNameRules $rules
     * @param CookieNameGrammar $grammar
     * @param OwnTrackerMoveInterface $ownTracker
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly CookieNameRules $rules,
        private readonly CookieNameGrammar $grammar,
        private readonly OwnTrackerMoveInterface $ownTracker,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Refuse a name the rules refuse; remember the name it replaces
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $value = $this->getData('value');
        $name = is_string($value) ? trim($value) : '';
        $problem = $this->rules->problemWith($name);
        if ($problem !== null) {
            throw new ValidatorException($this->reason($problem));
        }
        $previous = trim($this->getOldValue());
        $this->previousName = $this->grammar->isUsable($previous) ? $previous : VisitorConsentInterface::COOKIE_NAME;
        $this->setValue($name);

        return parent::beforeSave();
    }

    /**
     * Move the module's own declared consent cookie to the new name when the name changed
     *
     * @return $this
     * @throws ValidatorException the tracker rules refuse the move
     * @throws CouldNotSaveException
     */
    public function afterSave()
    {
        $name = (string) $this->getValue();
        if ($this->previousName !== null && $name !== $this->previousName) {
            try {
                $this->ownTracker->moveTo($this->previousName, $name);
            } catch (TrackerRuleException $e) {
                throw new ValidatorException($this->moveRefusal($e->getReason()), $e);
            }
        }

        return parent::afterSave();
    }

    /**
     * The worded reason for a refused name
     *
     * @param CookieNameProblem $problem
     * @return Phrase
     */
    private function reason(CookieNameProblem $problem): Phrase
    {
        return match ($problem) {
            CookieNameProblem::Malformed => __(
                'Enter a cookie name of 1 to %1 letters, digits or these characters: %2',
                CookieNameGrammar::MAX_LENGTH,
                "!#$%&'*+-.^_`|~"
            ),
            CookieNameProblem::TestEnding => __(
                'A cookie name cannot end in "%1" or "%2": test mode adds these endings to it.',
                CookieNameGrammar::TEST_SUFFIX,
                CookieNameGrammar::MARKER_SUFFIX
            ),
            CookieNameProblem::SessionCookie => __(
                'This is the name of the session cookie. Choose another one: the consent cookie would replace the '
                . 'session and sign every visitor out.'
            ),
            CookieNameProblem::PlatformCookie => __(
                'The store already needs a cookie of this name. Choose another one.'
            ),
        };
    }

    /**
     * The worded reason the declared consent cookie could not follow the new name
     *
     * @param TrackerRuleReason $reason
     * @return Phrase
     */
    private function moveRefusal(TrackerRuleReason $reason): Phrase
    {
        return $reason === TrackerRuleReason::PatternTaken
            ? __('A declared cookie already has this name. Choose another name, or delete that declaration first.')
            : __('The declared consent cookie cannot be moved to this name. Choose another one.');
    }
}
