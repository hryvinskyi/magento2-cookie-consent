<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Takes a report of the check agent and answers its next instruction
 *
 * @phpstan-import-type CheckAnswer from CheckLoop
 */
interface ReportCheckInterface
{
    /** The request header the agent sends its token in */
    public const TOKEN_HEADER = 'X-Consent-Check-Token';

    /** The largest body taken, in bytes */
    public const BODY_LIMIT = 65536;

    /**
     * Take the report into the run the token names
     *
     * The token is checked before the body is read: a token that names no running run is refused whatever the body
     * holds, and an unknown token, an expired run, a finished one, a stopped one and one past its report limit are
     * refused alike. A cookie's or a storage entry's value has no field and is never kept.
     *
     * A report taken in another store view than the run's comes from a page that store view rendered: the platform
     * served the test window another store view than the one under check. The run then stops with the error
     * `other_store` and the answer ends the loop, rather than judging one store view by what another one did.
     *
     * @param string $token
     * @param callable():string $body reads the request's body
     * @param int $storeId the store view the report was taken in
     * @return CheckAnswer
     * @throws CheckReportRefusedException the token names no running run
     * @throws InvalidCheckReportException the body is too large or no JSON object, or the run waits for another stage
     */
    public function report(string $token, callable $body, int $storeId): array;
}
