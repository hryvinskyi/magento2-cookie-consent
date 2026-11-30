<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\DraftItemProviderInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionSince;

/**
 * The consent wizard's `revision` item: the policy revision every consent is given under, which a person raises to
 * ask every visitor again
 *
 * Its save sends the revision the person saw and raises from it only while it is still the current one, so a save
 * sent twice raises once. The page sends it after the categories item: a category save that changes the offered set
 * raises the revision by itself, and this item's raise then finds the revision already past the one seen and raises
 * nothing more, so one wizard save asks every visitor again once.
 */
class RevisionItem implements DraftItemProviderInterface
{
    public const ID = 'revision';
    public const ACL_RESOURCE = 'Hryvinskyi_CookieConsent::setup';
    public const SAVE_ROUTE = 'hryvinskyi_cookieconsent/wizard_revision/save';

    /**
     * @param PolicyRevisionInterface $policyRevision
     * @param RevisionSince $revisionSince
     */
    public function __construct(
        private readonly PolicyRevisionInterface $policyRevision,
        private readonly RevisionSince $revisionSince
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): string
    {
        return self::ID;
    }

    /**
     * @inheritDoc
     */
    public function getAclResource(): string
    {
        return self::ACL_RESOURCE;
    }

    /**
     * @inheritDoc
     */
    public function getEndpoints(): array
    {
        return ['save' => self::SAVE_ROUTE];
    }

    /**
     * @inheritDoc
     *
     * @return array{current: int, since: string|null}
     */
    public function state(): array
    {
        return $this->revisionSince->of($this->policyRevision->current());
    }
}
