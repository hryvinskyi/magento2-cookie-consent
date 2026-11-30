<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Http;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Magento\Backend\Model\Auth\Session;

/**
 * Reads the ids the storefront check's admin endpoints take and the signed-in user's, and turns a refusal of the
 * check into the wizard's refusal, which the wizard's JSON answer gives as `{"error": reason}` with status 400
 *
 * A body carries `store_id` or `run_id`, a positive whole number. One that does not is refused with `unknown_store`
 * or `unknown_run`, like an id that names nothing.
 */
class CheckAdminRequests
{
    public const STORE_ID = 'store_id';
    public const RUN_ID = 'run_id';

    /**
     * @param Session $adminSession
     */
    public function __construct(private readonly Session $adminSession)
    {
    }

    /**
     * The signed-in admin user's id; 0 when it cannot be read
     *
     * @return int
     */
    public function adminUserId(): int
    {
        $id = $this->adminSession->getUser()?->getId();

        return is_numeric($id) ? max(0, (int) $id) : 0;
    }

    /**
     * The store view id of a body
     *
     * @param array<mixed> $body
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function storeId(array $body): int
    {
        return $this->positive($body[self::STORE_ID] ?? null, CheckRefusedException::UNKNOWN_STORE);
    }

    /**
     * The run id of a body
     *
     * @param array<mixed> $body
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function runId(array $body): int
    {
        return $this->positive($body[self::RUN_ID] ?? null, CheckRefusedException::UNKNOWN_RUN);
    }

    /**
     * Run a use case, answering its refusal as the wizard's
     *
     * @template T
     * @param callable():T $work
     * @return T
     * @throws InvalidWizardRequestException
     */
    public function refusalsAnswered(callable $work): mixed
    {
        try {
            return $work();
        } catch (CheckRefusedException $e) {
            throw new InvalidWizardRequestException($e->getReason(), $e->getMessage(), $e);
        }
    }

    /**
     * A positive whole number, given as a number or as digits
     *
     * @param mixed $value
     * @param string $reason the refusal when it is none
     * @return int
     * @throws InvalidWizardRequestException
     */
    private function positive(mixed $value, string $reason): int
    {
        $id = is_string($value) && ctype_digit($value) ? (int) $value : $value;
        if (!is_int($id) || $id <= 0) {
            throw new InvalidWizardRequestException($reason, 'The storefront check request names no ' . $reason . '.');
        }

        return $id;
    }
}
