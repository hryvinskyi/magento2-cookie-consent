<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Search\Factory;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\RecordQueryFactoryInterface;

/**
 * Delegates to the generated factory of the record query contract
 *
 * A filter that is absent is left out of the arguments rather than passed as null, so the query's own defaults
 * apply whichever object manager builds it.
 */
class RecordQueryFactoryAdapter implements RecordQueryFactoryInterface
{
    /**
     * @param RecordQueryInterfaceFactory $generated
     */
    public function __construct(private readonly RecordQueryInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $limit,
        bool $includeTest = false,
        ?int $from = null,
        ?int $to = null,
        ?int $storeId = null,
        ?DecisionMethod $method = null,
        ?int $before = null
    ): RecordQueryInterface {
        $data = ['limit' => $limit, 'includeTest' => $includeTest];
        foreach (['from' => $from, 'to' => $to, 'storeId' => $storeId, 'before' => $before] as $key => $value) {
            if ($value !== null) {
                $data[$key] = $value;
            }
        }
        if ($method !== null) {
            $data['method'] = $method;
        }

        return $this->generated->create($data);
    }
}
