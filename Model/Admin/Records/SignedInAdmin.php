<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Magento\Backend\Model\Auth\Session;

/**
 * Who asks, on the Records page: the admin user signed in to the backend session of the request
 *
 * An export belongs to the admin who started it, and every export request says whose it is. That id is read from the
 * session here, at the edge, and handed to the export service; never from anything the browser sent.
 */
class SignedInAdmin
{
    /**
     * @param Session $session
     */
    public function __construct(private readonly Session $session)
    {
    }

    /**
     * The signed-in admin user's id; 0 when none can be read, which owns no export
     *
     * @return int
     */
    public function id(): int
    {
        $id = $this->session->getUser()?->getId();

        return is_numeric($id) ? max(0, (int) $id) : 0;
    }
}
