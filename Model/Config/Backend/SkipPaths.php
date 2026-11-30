<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\SkipPathProblem;
use Hryvinskyi\CookieConsent\Model\Config\SkipPathRules;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Phrase;
use Magento\Framework\Registry;

/**
 * Checks the list of pages where nothing is held back and stores it normalised
 *
 * Each line is trimmed and blank lines are dropped; a line that is not a page path is refused with its line
 * number. Duplicates are removed, keeping the first; more than the allowed number of distinct paths is refused.
 * The paths are stored one per line, joined by `\n`.
 */
class SkipPaths extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param SkipPathRules $rules
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly SkipPathRules $rules,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Refuse a line that is not a page path, or too many paths
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $paths = [];
        foreach ($this->rules->lines($this->getData('value')) as $number => $line) {
            $problem = $this->rules->problem($line);
            if ($problem !== null) {
                throw new ValidatorException($this->refusal($problem, $number));
            }
            $paths[$line] = true;
        }
        if (count($paths) > SkipPathRules::MAX_PATHS) {
            throw new ValidatorException(
                __('List at most %1 pages where nothing is held back.', SkipPathRules::MAX_PATHS)
            );
        }
        $this->setValue(implode("\n", array_keys($paths)));

        return parent::beforeSave();
    }

    /**
     * What the person saving reads about a line that is not a page path
     *
     * @param SkipPathProblem $problem
     * @param int $line the line's number, counted from 1
     * @return Phrase
     */
    private function refusal(SkipPathProblem $problem, int $line): Phrase
    {
        return match ($problem) {
            SkipPathProblem::Start => __('Line %1 of the pages where nothing is held back must start with /.', $line),
            SkipPathProblem::Character => __(
                'Line %1 of the pages where nothing is held back may hold no ?, # or space.',
                $line
            ),
            SkipPathProblem::Length => __(
                'Line %1 of the pages where nothing is held back is longer than %2 characters.',
                $line,
                SkipPathRules::MAX_LENGTH
            ),
        };
    }
}
