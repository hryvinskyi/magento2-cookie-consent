<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;

/**
 * What a rule source says about itself, refused at creation unless it is whole
 *
 * The label is not empty; a held-back source names a category in the category-code grammar and any other names
 * none; every address is a string that is not empty, kept once in the order first given.
 */
class RuleSourceDescription implements RuleSourceDescriptionInterface
{
    /**
     * @var list<string>
     */
    private readonly array $addresses;

    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param string $label
     * @param RuleSourceStatus $status
     * @param string $categoryCode
     * @param string $reason
     * @param array<mixed> $addresses
     * @param string $howItWorks
     * @throws \InvalidArgumentException
     */
    public function __construct(
        CategoryCodeGrammarInterface $grammar,
        private readonly string $label,
        private readonly RuleSourceStatus $status,
        private readonly string $categoryCode,
        private readonly string $reason,
        array $addresses,
        private readonly string $howItWorks = ''
    ) {
        if ($label === '') {
            throw new \InvalidArgumentException('A rule source description has a label.');
        }
        if ($status->holdsBack() && !$grammar->isValid($categoryCode)) {
            throw new \InvalidArgumentException('A held-back rule source names the category it waits for.');
        }
        if (!$status->holdsBack() && $categoryCode !== '') {
            throw new \InvalidArgumentException('A rule source that holds nothing back names no category.');
        }

        $unique = [];
        foreach ($addresses as $address) {
            if (!is_string($address) || $address === '') {
                throw new \InvalidArgumentException('A rule source address is a string that is not empty.');
            }
            $unique[$address] = true;
        }
        $this->addresses = array_map('strval', array_keys($unique));
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): RuleSourceStatus
    {
        return $this->status;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    /**
     * @inheritDoc
     */
    public function getReason(): string
    {
        return $this->reason;
    }

    /**
     * @inheritDoc
     */
    public function getAddresses(): array
    {
        return $this->addresses;
    }

    /**
     * @inheritDoc
     */
    public function getHowItWorks(): string
    {
        return $this->howItWorks;
    }
}
