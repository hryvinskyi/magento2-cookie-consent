<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Wizard;

/**
 * How the setup wizard's Blocking step shows a contributed blocking rule source: one row whose switch and category
 * select edit the contributing module's own settings
 *
 * A contributed source's rules are not stored rows a person edits: they follow the settings of the module that
 * contributes them. The row maps its two controls onto two of those settings, which must be settings of the consent
 * wizard (descriptors of wizard `cookie_consent`), saved by the wizard at the default scope like any other, so their
 * save rules, locks and review apply. The switch's "on" value means the source's scripts are held back until the
 * category is allowed; its "off" value means they load and are told the visitor's choice. The switch never maps onto
 * a module's master switch: that one only makes the row read-only (getEnabledSettings()).
 *
 * A module registers a row as an item of the `rows` argument of
 * `Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitches` in its own global `etc/di.xml`, named after the
 * source code. It writes no class: a virtual type of `Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitch`
 * with these values as its arguments is enough. A row naming a source the blocking rule source pool lacks, or a
 * setting the wizard lacks, is logged and left out; the wizard still opens.
 *
 * @api
 */
interface ContributedRuleSwitchInterface
{
    /**
     * The kind of a row whose source holds back external scripts
     */
    public const KIND_SCRIPT = 'script';

    /**
     * The kind of a row whose source holds back embedded frames
     */
    public const KIND_EMBED = 'embed';

    /**
     * The code of the blocking rule source the row stands for, as its getCode() returns it
     *
     * @return string
     */
    public function getSource(): string;

    /**
     * What the row is called, such as "Video tags", in the wording of the current admin user
     *
     * @return string
     */
    public function getTitle(): string;

    /**
     * Who serves what the source holds back, such as "Example Video", in the wording of the current admin user
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * What the source holds back: KIND_SCRIPT or KIND_EMBED
     *
     * @return string
     */
    public function getKind(): string;

    /**
     * The address fragments the source's rules cover, shown read-only
     *
     * @return list<string>
     * @throws \UnexpectedValueException when the addresses are not a list of texts
     */
    public function getAddresses(): array;

    /**
     * The key of the wizard setting the row's switch edits
     *
     * @return string
     */
    public function getSwitchSetting(): string;

    /**
     * The switch setting's value meaning "held back until the category is allowed"
     *
     * @return string
     */
    public function getOnValue(): string;

    /**
     * The switch setting's value meaning "loads and is told the visitor's choice"
     *
     * @return string
     */
    public function getOffValue(): string;

    /**
     * The key of the wizard setting holding the code of the category the source waits for
     *
     * @return string
     */
    public function getCategorySetting(): string;

    /**
     * The key of a wizard setting whose value the switch shows while its own setting holds none
     *
     * For a module whose per-row setting falls back to a shared one. Saving always writes the row's own setting,
     * never this one.
     *
     * @return string empty for none
     */
    public function getSwitchFallbackSetting(): string;

    /**
     * The key of a wizard setting whose value the category select shows while its own setting holds none
     *
     * Saving always writes the row's own setting, never this one.
     *
     * @return string empty for none
     */
    public function getCategoryFallbackSetting(): string;

    /**
     * The keys of the wizard's yes/no settings that must all be on for the row to be editable
     *
     * The module's master switch, and the tag's own "used" flag where the module has one. While one is off, the row
     * is read-only: the step offers neither its switch nor its select.
     *
     * @return list<string>
     * @throws \UnexpectedValueException when the keys are not a list of texts
     */
    public function getEnabledSettings(): array;

    /**
     * What "off" means for this source, in one sentence, in the wording of the current admin user
     *
     * @return string empty for none
     */
    public function getOffNote(): string;
}
