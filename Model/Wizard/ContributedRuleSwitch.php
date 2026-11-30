<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard;

use Hryvinskyi\CookieConsent\Api\Wizard\ContributedRuleSwitchInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;

/**
 * A contributed rule row of the setup wizard's Blocking step, configured by di.xml arguments alone
 *
 * A module declares a virtual type of this class with its row's values, so it writes no class of its own. The title,
 * the provider and the off note are source phrases of that module, worded for the admin user when they are read.
 * Every argument has a default so that a row missing one is still built: the row pool then finds it incomplete,
 * logs it and leaves it out, instead of failing the wizard's page.
 */
class ContributedRuleSwitch implements ContributedRuleSwitchInterface
{
    /**
     * @param PhraseTranslatorInterface $translator
     * @param string $source the rule source's code
     * @param string $title a source phrase
     * @param string $provider a source phrase
     * @param string $kind `script` or `embed`
     * @param array<mixed> $addresses the address fragments, as texts
     * @param string $switchSetting
     * @param string $onValue
     * @param string $offValue
     * @param string $categorySetting
     * @param string $switchFallbackSetting
     * @param string $categoryFallbackSetting
     * @param array<mixed> $enabledSettings the setting keys, as texts
     * @param string $offNote a source phrase
     */
    public function __construct(
        private readonly PhraseTranslatorInterface $translator,
        private readonly string $source = '',
        private readonly string $title = '',
        private readonly string $provider = '',
        private readonly string $kind = '',
        private readonly array $addresses = [],
        private readonly string $switchSetting = '',
        private readonly string $onValue = '',
        private readonly string $offValue = '',
        private readonly string $categorySetting = '',
        private readonly string $switchFallbackSetting = '',
        private readonly string $categoryFallbackSetting = '',
        private readonly array $enabledSettings = [],
        private readonly string $offNote = ''
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getSource(): string
    {
        return $this->source;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->worded($this->title);
    }

    /**
     * @inheritDoc
     */
    public function getProvider(): string
    {
        return $this->worded($this->provider);
    }

    /**
     * @inheritDoc
     */
    public function getKind(): string
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getAddresses(): array
    {
        return $this->texts($this->addresses, 'addresses');
    }

    /**
     * @inheritDoc
     */
    public function getSwitchSetting(): string
    {
        return $this->switchSetting;
    }

    /**
     * @inheritDoc
     */
    public function getOnValue(): string
    {
        return $this->onValue;
    }

    /**
     * @inheritDoc
     */
    public function getOffValue(): string
    {
        return $this->offValue;
    }

    /**
     * @inheritDoc
     */
    public function getCategorySetting(): string
    {
        return $this->categorySetting;
    }

    /**
     * @inheritDoc
     */
    public function getSwitchFallbackSetting(): string
    {
        return $this->switchFallbackSetting;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryFallbackSetting(): string
    {
        return $this->categoryFallbackSetting;
    }

    /**
     * @inheritDoc
     */
    public function getEnabledSettings(): array
    {
        return $this->texts($this->enabledSettings, 'enabled settings');
    }

    /**
     * @inheritDoc
     */
    public function getOffNote(): string
    {
        return $this->worded($this->offNote);
    }

    /**
     * A source phrase in the wording of the current admin user; empty stays empty
     *
     * @param string $phrase
     * @return string
     */
    private function worded(string $phrase): string
    {
        if ($phrase === '') {
            return '';
        }

        return $this->translator->inCurrentLocale([$phrase])[$phrase] ?? $phrase;
    }

    /**
     * The values of a list argument, in the order given; di.xml keys them by item name
     *
     * @param array<mixed> $values
     * @param string $what
     * @return list<string>
     * @throws \UnexpectedValueException a value is not a text
     */
    private function texts(array $values, string $what): array
    {
        $texts = [];
        foreach ($values as $value) {
            if (!is_string($value)) {
                throw new \UnexpectedValueException(
                    sprintf('The %s of the row "%s" hold a value that is not text.', $what, $this->source)
                );
            }
            $texts[] = $value;
        }

        return $texts;
    }
}
