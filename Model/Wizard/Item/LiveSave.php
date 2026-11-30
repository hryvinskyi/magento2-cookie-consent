<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\ConfigFieldPathInterface;
use Hryvinskyi\AdminSetupWizard\Api\ConfigGroupsBuilderInterface;
use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\AdminSetupWizard\Api\ScopeIdFactoryInterface;
use Hryvinskyi\AdminSetupWizard\Api\ScopeTreeInterface;
use Hryvinskyi\AdminSetupWizard\Api\SectionWriterInterface;
use Hryvinskyi\AdminSetupWizard\Api\SettingAccessInterface;
use Hryvinskyi\CookieConsent\Api\SetupProgressInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Saves the setup wizard's `live` item: shows the banner to visitors, or keeps it off, at the one scope the body
 * names, and marks setup finished
 *
 * `{"on": true, "scope": "store:2"}` writes the switch at that scope — the default scope, one website or one store
 * view — through the configuration's own section save, so the field's save rule (which remembers when the banner was
 * switched on), the deployment configuration's locks and the configuration section's access rule apply exactly as on
 * the configuration page. No other scope is written: a scope below it with a value of its own keeps it, and the
 * scopes above it and beside it stay as they are. A scope outside the tree is refused. A body without `scope` is the
 * default scope's. A body that asks for the value the scope already reads writes nothing.
 *
 * Every answered save that stored the choice — whatever it is, and whether or not it had to write — marks setup
 * finished: keeping the banner off is a finished setup too. A refused one leaves setup as it was and answers why:
 * `locked` with the deployment configuration's reason, `refused` with the field's own message, or `not_allowed`.
 * The same body sent again stores nothing new and answers the same.
 *
 * @phpstan-import-type ScopeSwitch from LiveSwitchState
 * @phpstan-type LiveAnswer array{
 *     stored: bool,
 *     setupFinished: bool,
 *     scopes: list<ScopeSwitch>,
 *     outcome: string,
 *     reason: string|null,
 *     message: string|null
 * }
 */
class LiveSave
{
    public const FIELD_ON = 'on';
    public const FIELD_SCOPE = 'scope';

    public const OUTCOME_SAVED = 'saved';
    public const OUTCOME_REFUSED = 'refused';

    /** The deployment configuration fixes the switch at the scope */
    public const REASON_LOCKED = 'locked';

    /** The field's save rule refused the value */
    public const REASON_REFUSED = 'refused';

    /** The signed-in user may not open the configuration section the switch sits in */
    public const REASON_NOT_ALLOWED = 'not_allowed';

    /**
     * @param LiveSwitchState $switchState
     * @param SettingAccessInterface $settingAccess
     * @param ConfigFieldPathInterface $fieldPath
     * @param ConfigGroupsBuilderInterface $groupsBuilder
     * @param SectionWriterInterface $sectionWriter
     * @param ScopeIdFactoryInterface $scopeIds
     * @param SetupProgressInterface $setupProgress
     */
    public function __construct(
        private readonly LiveSwitchState $switchState,
        private readonly SettingAccessInterface $settingAccess,
        private readonly ConfigFieldPathInterface $fieldPath,
        private readonly ConfigGroupsBuilderInterface $groupsBuilder,
        private readonly SectionWriterInterface $sectionWriter,
        private readonly ScopeIdFactoryInterface $scopeIds,
        private readonly SetupProgressInterface $setupProgress
    ) {
    }

    /**
     * Store the choice and answer the item's new slice with the outcome
     *
     * @param array<mixed> $body
     * @return LiveAnswer
     * @throws InvalidWizardRequestException when the body carries no yes-or-no `on`, or a scope outside the tree
     * @throws \Exception when the write fails for another reason than the field's own refusal
     */
    public function save(array $body): array
    {
        $on = $body[self::FIELD_ON] ?? null;
        if (!is_bool($on)) {
            throw new InvalidWizardRequestException(
                InvalidWizardRequestException::REASON_BODY,
                'The banner switch takes {"on": true} or {"on": false}.'
            );
        }
        $scope = $body[self::FIELD_SCOPE] ?? ScopeTreeInterface::DEFAULT_SCOPE;
        $stored = is_string($scope) ? $this->switchState->storedAt($this->switchState->read(), $scope) : null;
        if (!is_string($scope) || $stored === null) {
            throw new InvalidWizardRequestException(
                InvalidWizardRequestException::REASON_BODY,
                'The banner switch is held at the default scope, per website and per store view; "scope" names one.'
            );
        }

        $refusal = $stored === $on ? null : $this->write($on, $scope);
        if ($refusal !== null) {
            return [...$this->switchState->read(), ...$refusal];
        }
        $this->setupProgress->markSetupFinished();

        return [
            ...$this->switchState->read(),
            'outcome' => self::OUTCOME_SAVED,
            'reason' => null,
            'message' => null,
        ];
    }

    /**
     * Write the switch at a scope; the refusal when it may not or cannot be written
     *
     * @param bool $on
     * @param string $scopeId the default scope, a website or a store view
     * @return array{outcome: string, reason: string, message: string|null}|null
     * @throws \Exception when the write fails for another reason than the field's own refusal
     */
    private function write(bool $on, string $scopeId): ?array
    {
        if (!$this->settingAccess->isAllowed(LiveSwitchState::PATH)) {
            return $this->refused(
                self::REASON_NOT_ALLOWED,
                (string) __('Your role may not change the cookie consent settings.')
            );
        }
        $lock = $this->switchState->lockAt($scopeId);
        if ($lock !== null) {
            return $this->refused(self::REASON_LOCKED, $lock);
        }

        $sections = $this->groupsBuilder->build([[
            'path' => $this->fieldPath->locate(LiveSwitchState::PATH),
            'field' => ['value' => $on ? '1' : '0'],
        ]]);
        $scope = $this->scopeIds->create($scopeId);
        try {
            foreach ($sections as $section => $groups) {
                $this->sectionWriter->write($scope, $section, $groups);
            }
        } catch (LocalizedException $refusal) {
            return $this->refused(self::REASON_REFUSED, $refusal->getMessage());
        }

        return null;
    }

    /**
     * A refusal with its reason and the sentence for the person saving
     *
     * @param string $reason
     * @param string|null $message
     * @return array{outcome: string, reason: string, message: string|null}
     */
    private function refused(string $reason, ?string $message): array
    {
        return ['outcome' => self::OUTCOME_REFUSED, 'reason' => $reason, 'message' => $message];
    }
}
