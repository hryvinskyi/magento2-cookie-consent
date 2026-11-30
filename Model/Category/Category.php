<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * A category as a row of the category table, with its texts from the text table
 *
 * The flags are stored as 0 and 1. The texts are held here and written by the resource in the same transaction as
 * the row; the repository attaches them when it reads the category.
 */
class Category extends AbstractModel implements CategoryInterface
{
    public const ID = 'category_id';
    public const CODE = 'code';
    public const IS_ESSENTIAL = 'is_essential';
    public const IS_ACTIVE = 'is_active';
    public const SORT_ORDER = 'sort_order';
    public const NAME_PHRASE = 'name_phrase';
    public const DESCRIPTION_PHRASE = 'description_phrase';

    /**
     * @var array<int, CategoryTextInterface>
     */
    private array $texts = [];

    /**
     * @param Context $context
     * @param Registry $registry
     * @param CategoryTextFactoryInterface $textFactory
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        private readonly CategoryTextFactoryInterface $textFactory,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Bind the model to its resource
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(CategoryResource::class);
    }

    /**
     * @inheritDoc
     */
    public function getId(): ?int
    {
        $id = $this->_getData(self::ID);

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->stringField(self::CODE);
    }

    /**
     * @inheritDoc
     */
    public function isEssential(): bool
    {
        return (bool) $this->_getData(self::IS_ESSENTIAL);
    }

    /**
     * @inheritDoc
     */
    public function isActive(): bool
    {
        return (bool) $this->_getData(self::IS_ACTIVE);
    }

    /**
     * @inheritDoc
     */
    public function setActive(bool $active): CategoryInterface
    {
        return $this->setData(self::IS_ACTIVE, (int) $active);
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        $sortOrder = $this->_getData(self::SORT_ORDER);

        return is_numeric($sortOrder) ? (int) $sortOrder : 0;
    }

    /**
     * @inheritDoc
     */
    public function setSortOrder(int $sortOrder): CategoryInterface
    {
        return $this->setData(self::SORT_ORDER, $sortOrder);
    }

    /**
     * @inheritDoc
     */
    public function getNamePhrase(): string
    {
        return $this->stringField(self::NAME_PHRASE);
    }

    /**
     * @inheritDoc
     */
    public function getDescriptionPhrase(): string
    {
        return $this->stringField(self::DESCRIPTION_PHRASE);
    }

    /**
     * @inheritDoc
     */
    public function getTexts(): array
    {
        return $this->texts;
    }

    /**
     * @inheritDoc
     */
    public function getText(int $storeId): ?CategoryTextInterface
    {
        return $this->texts[$storeId] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function setText(int $storeId, string $name, string $description): CategoryInterface
    {
        $name = trim($name);
        $description = trim($description);
        if ($name === '' && $description === '') {
            return $this->removeText($storeId);
        }

        $this->texts[$storeId] = $this->textFactory->create($storeId, $name, $description);
        ksort($this->texts);
        $this->setDataChanges(true);

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function removeText(int $storeId): CategoryInterface
    {
        if (isset($this->texts[$storeId])) {
            unset($this->texts[$storeId]);
            $this->setDataChanges(true);
        }

        return $this;
    }

    /**
     * A text column read as a string; a null column reads as empty
     *
     * @param string $field
     * @return string
     */
    private function stringField(string $field): string
    {
        $value = $this->_getData($field);

        return is_string($value) ? $value : '';
    }
}
