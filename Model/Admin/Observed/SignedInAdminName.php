<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Magento\Backend\Model\Auth\Session;

/**
 * Who acts on the Observed page: the user name of the admin signed in to the backend session of the request
 *
 * Every decision about an observation is stamped with the person who took it. The name is read from the session
 * here, at the edge, and handed to the inbox; never from anything the browser sent.
 */
class SignedInAdminName
{
    /**
     * @param Session $session
     */
    public function __construct(private readonly Session $session)
    {
    }

    /**
     * The signed-in admin's user name; empty when none can be read, which the inbox refuses to stamp
     *
     * @return string
     */
    public function name(): string
    {
        $name = $this->session->getUser()?->getUserName();

        return is_string($name) ? $name : '';
    }
}
