<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidDeclarationException;
use Hryvinskyi\AdminSetupWizard\Api\Exception\UnknownSettingException;
use Hryvinskyi\AdminSetupWizard\Api\SettingDescriptorsInterface;
use Hryvinskyi\CookieConsent\Api\Wizard\ContributedRuleSwitchInterface;
use Psr\Log\LoggerInterface;

/**
 * The contributed rule rows of the setup wizard's Blocking step, as modules declared them, the usable ones only
 *
 * The pool is the `rows` argument, filled from any module's global di.xml, keyed by source code. A row is usable
 * when it is a contributed rule switch keyed by its own source code, a source of the blocking rule source pool has
 * that code, its kind is a script or an embed, it has a title, distinct non-empty on and off values and a list of
 * addresses, and every setting it names — the switch, the category, a fallback when it names one, each enabled key —
 * is a setting of the consent wizard. A row that is not usable is logged and left out; the others, and the page,
 * stand.
 */
class ContributedRuleSwitches
{
    /**
     * The id of the wizard whose settings the rows edit
     */
    public const WIZARD_ID = 'cookie_consent';

    private const KINDS = [
        ContributedRuleSwitchInterface::KIND_SCRIPT,
        ContributedRuleSwitchInterface::KIND_EMBED,
    ];

    /**
     * @param SettingDescriptorsInterface $descriptors
     * @param RuleSourceCodes $ruleSources
     * @param LoggerInterface $logger
     * @param array<array-key,mixed> $rows the rows, keyed by source code
     */
    public function __construct(
        private readonly SettingDescriptorsInterface $descriptors,
        private readonly RuleSourceCodes $ruleSources,
        private readonly LoggerInterface $logger,
        private readonly array $rows = []
    ) {
    }

    /**
     * Every usable row, in pool order
     *
     * @return list<ContributedRuleSwitchInterface>
     */
    public function rows(): array
    {
        if ($this->rows === []) {
            return [];
        }

        $sources = $this->ruleSources->byCode();
        $usable = [];
        foreach ($this->rows as $name => $row) {
            $checked = $this->usable((string) $name, $row, $sources);
            if ($checked !== null) {
                $usable[] = $checked;
            }
        }

        return $usable;
    }

    /**
     * The row when it is usable; null, logged, when it is not
     *
     * @param string $name the row's name in the pool
     * @param mixed $row
     * @param array<string,mixed> $sources the rule sources by code
     * @return ContributedRuleSwitchInterface|null
     */
    private function usable(string $name, mixed $row, array $sources): ?ContributedRuleSwitchInterface
    {
        if (!$row instanceof ContributedRuleSwitchInterface) {
            $this->leaveOut($name, 'it is not a contributed rule switch');

            return null;
        }

        try {
            $problem = $this->problem($name, $row, $sources);
        } catch (\Throwable $failure) {
            $this->leaveOut($name, 'it could not be read', $failure);

            return null;
        }
        if ($problem !== null) {
            $this->leaveOut($name, $problem);

            return null;
        }

        return $row;
    }

    /**
     * What makes the row unusable; null when nothing does
     *
     * @param string $name
     * @param ContributedRuleSwitchInterface $row
     * @param array<string,mixed> $sources
     * @return string|null
     * @throws \UnexpectedValueException the row's addresses or enabled keys are not texts
     */
    private function problem(string $name, ContributedRuleSwitchInterface $row, array $sources): ?string
    {
        $source = $row->getSource();
        if ($source !== $name) {
            return 'it is not keyed by its source code';
        }
        if (!array_key_exists($source, $sources)) {
            return 'no blocking rule source has its code';
        }
        if (!in_array($row->getKind(), self::KINDS, true)) {
            return 'its kind is neither a script nor an embed';
        }
        if ($row->getTitle() === '') {
            return 'it has no title';
        }
        if ($row->getOnValue() === '' || $row->getOffValue() === '' || $row->getOnValue() === $row->getOffValue()) {
            return 'its on and off values are empty or the same';
        }
        $row->getAddresses();

        foreach ($this->settingKeys($row) as $key) {
            $problem = $this->settingProblem($key);
            if ($problem !== null) {
                return $problem;
            }
        }

        return null;
    }

    /**
     * Every setting key the row names; the fallbacks only when it names them
     *
     * @param ContributedRuleSwitchInterface $row
     * @return list<string>
     * @throws \UnexpectedValueException the enabled keys are not texts
     */
    private function settingKeys(ContributedRuleSwitchInterface $row): array
    {
        $keys = [$row->getSwitchSetting(), $row->getCategorySetting()];
        foreach ([$row->getSwitchFallbackSetting(), $row->getCategoryFallbackSetting()] as $fallback) {
            if ($fallback !== '') {
                $keys[] = $fallback;
            }
        }

        return [...$keys, ...$row->getEnabledSettings()];
    }

    /**
     * Why the key cannot be used; null when it is a setting of the wizard
     *
     * @param string $key
     * @return string|null
     */
    private function settingProblem(string $key): ?string
    {
        try {
            $this->descriptors->get(self::WIZARD_ID, $key);
        } catch (UnknownSettingException) {
            return sprintf('"%s" is no setting of the wizard', $key);
        } catch (InvalidDeclarationException) {
            return 'the wizard\'s settings cannot be used';
        }

        return null;
    }

    /**
     * Log a row that is left out
     *
     * @param string $name
     * @param string $why
     * @param \Throwable|null $failure
     * @return void
     */
    private function leaveOut(string $name, string $why, ?\Throwable $failure = null): void
    {
        $context = ['row' => $name];
        if ($failure !== null) {
            $context['exception'] = $failure;
        }
        $this->logger->error(
            'A contributed rule row of the consent wizard is left out because ' . $why . ': ' . $name,
            $context
        );
    }
}
