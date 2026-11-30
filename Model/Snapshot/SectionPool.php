<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\SnapshotSectionInterface;

/**
 * The sections the global di.xml declares, keyed by the code each section gives itself
 *
 * A code outside the category-code grammar, or one two sections share, fails when the pool is built: two sections
 * under one key would silently drop one of them from every snapshot.
 */
class SectionPool implements SectionPoolInterface
{
    /**
     * @var array<string, SnapshotSectionInterface>
     */
    private readonly array $byCode;

    /**
     * Key the sections by their codes, refusing a malformed or repeated code
     *
     * @param CategoryCodeGrammarInterface $grammar
     * @param array<array-key,SnapshotSectionInterface> $sections
     * @throws \LogicException a code is malformed or taken twice
     */
    public function __construct(CategoryCodeGrammarInterface $grammar, array $sections = [])
    {
        $byCode = [];
        foreach ($sections as $name => $section) {
            $code = $section->getCode();
            if (!$grammar->isValid($code)) {
                throw new \LogicException(
                    'The snapshot section "' . $name . '" has a code outside the category-code grammar.'
                );
            }
            if (isset($byCode[$code])) {
                throw new \LogicException('Two snapshot sections have the code "' . $code . '".');
            }
            $byCode[$code] = $section;
        }
        $this->byCode = $byCode;
    }

    /**
     * @inheritDoc
     */
    public function sections(): array
    {
        return $this->byCode;
    }
}
