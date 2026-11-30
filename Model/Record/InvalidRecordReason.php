<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

/**
 * Why a consent record was refused, for what the record adds to the decision it proves
 *
 * The decision itself — the consent id, the revision, the decided time and the granted codes — is refused by the
 * consent state, with its own reasons.
 */
enum InvalidRecordReason: string
{
    /** The replaced consent is not a lower-case UUID v4 */
    case ReplacesId = 'replaces_id';

    /** The store id is outside what the store id column holds, 0 to 65 535 */
    case StoreId = 'store_id';

    /** The policy hash is not 64 lower-case hexadecimal characters */
    case PolicyHash = 'policy_hash';

    /** The server's time is outside what the record's time column holds, 1 to 2 147 483 647 */
    case RecordedAt = 'recorded_at';

    /** The address is not an address with its host part zeroed, spelled as the anonymiser spells it */
    case Ip = 'ip';

    /** The user agent is not valid UTF-8, holds a control character or is longer than 255 bytes */
    case UserAgent = 'user_agent';

    /** The page is neither empty nor a bare path as a record keeps it */
    case Page = 'page';
}
