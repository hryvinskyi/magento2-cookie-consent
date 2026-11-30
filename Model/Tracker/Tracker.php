<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * A tracker as a row of the tracker table, with its texts from the text table
 *
 * The flags are stored as 0 and 1, the storage kind as its value, a missing confidence as null. The texts are held
 * here and written by the resource in the same transaction as the row; the repository attaches them when it reads
 * the tracker.
 */
class Tracker extends AbstractModel implements TrackerInterface
{
    public const ID = 'tracker_id';
    public const PATTERN = 'pattern';
    public const STORAGE_KIND = 'storage_kind';
    public const CATEGORY_CODE = 'category_code';
    public const PROVIDER = 'provider';
    public const PROVIDER_URL = 'provider_url';
    public const IS_REQUIRED = 'is_required';
    public const ORIGIN = 'origin';
    public const CONFIDENCE = 'confidence';
    public const IS_REVIEWED = 'is_reviewed';
    public const PURPOSE_PHRASE = 'purpose_phrase';
    public const RETENTION_PHRASE = 'retention_phrase';
    public const SOURCE = 'source';
    public const CREATED_AT = 'created_at';

    /**
     * @var array<int, TrackerTextInterface>
     */
    private array $texts = [];

    /**
     * @param Context $context
     * @param Registry $registry
     * @param TrackerTextFactoryInterface $textFactory
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        private readonly TrackerTextFactoryInterface $textFactory,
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
        $this->_init(TrackerResource::class);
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
    public function getPattern(): string
    {
        return $this->stringField(self::PATTERN);
    }

    /**
     * @inheritDoc
     */
    public function setPattern(string $pattern): TrackerInterface
    {
        return $this->setData(self::PATTERN, $pattern);
    }

    /**
     * The storage kind the row holds
     *
     * The factory always sets one and the column is never written otherwise, so a value that is no storage kind
     * means the row or the model was edited by hand.
     *
     * @return StorageKind
     * @throws \UnexpectedValueException the row holds no storage kind
     */
    public function getStorageKind(): StorageKind
    {
        return StorageKind::tryFrom($this->stringField(self::STORAGE_KIND))
            ?? throw new \UnexpectedValueException(
                'The tracker "' . $this->getPattern() . '" holds no valid storage kind.'
            );
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->stringField(self::CATEGORY_CODE);
    }

    /**
     * @inheritDoc
     */
    public function setCategoryCode(string $categoryCode): TrackerInterface
    {
        return $this->setData(self::CATEGORY_CODE, $categoryCode);
    }

    /**
     * @inheritDoc
     */
    public function getProvider(): string
    {
        return $this->stringField(self::PROVIDER);
    }

    /**
     * @inheritDoc
     */
    public function getProviderUrl(): string
    {
        return $this->stringField(self::PROVIDER_URL);
    }

    /**
     * @inheritDoc
     */
    public function setProvider(string $name, string $url = ''): TrackerInterface
    {
        $this->setData(self::PROVIDER, trim($name));

        return $this->setData(self::PROVIDER_URL, trim($url));
    }

    /**
     * @inheritDoc
     */
    public function isRequired(): bool
    {
        return (bool) $this->_getData(self::IS_REQUIRED);
    }

    /**
     * @inheritDoc
     */
    public function getOrigin(): string
    {
        return $this->stringField(self::ORIGIN);
    }

    /**
     * @inheritDoc
     */
    public function getConfidence(): ?float
    {
        $confidence = $this->_getData(self::CONFIDENCE);

        return is_numeric($confidence) ? (float) $confidence : null;
    }

    /**
     * @inheritDoc
     */
    public function getSource(): string
    {
        return $this->stringField(self::SOURCE);
    }

    /**
     * @inheritDoc
     */
    public function isReviewed(): bool
    {
        return (bool) $this->_getData(self::IS_REVIEWED);
    }

    /**
     * @inheritDoc
     */
    public function markReviewed(): TrackerInterface
    {
        return $this->setData(self::IS_REVIEWED, 1);
    }

    /**
     * @inheritDoc
     */
    public function getPurposePhrase(): string
    {
        return $this->stringField(self::PURPOSE_PHRASE);
    }

    /**
     * @inheritDoc
     */
    public function getRetentionPhrase(): string
    {
        return $this->stringField(self::RETENTION_PHRASE);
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
    public function getText(int $storeId): ?TrackerTextInterface
    {
        return $this->texts[$storeId] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function setText(int $storeId, string $purpose, string $retention): TrackerInterface
    {
        $purpose = trim($purpose);
        $retention = trim($retention);
        if ($purpose === '' && $retention === '') {
            return $this->removeText($storeId);
        }

        $this->texts[$storeId] = $this->textFactory->create($storeId, $purpose, $retention);
        ksort($this->texts);
        $this->setDataChanges(true);

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function removeText(int $storeId): TrackerInterface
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
