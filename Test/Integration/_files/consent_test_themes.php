<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

/*
 * Three frontend themes of the test's own vendor, registered as components and as theme records: "plain" has no
 * parent, overrides no runtime part and sets the size of its JavaScript bundles, "override" has no parent and
 * overrides the clock part, "child" inherits from "override" and has no file of its own.
 */

use Magento\Framework\Component\ComponentRegistrar;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Theme\Model\Theme\Registration;

$objectManager = Bootstrap::getObjectManager();
$registrar = $objectManager->get(ComponentRegistrar::class);
$registration = $objectManager->get(Registration::class);
if (!$registrar instanceof ComponentRegistrar || !$registration instanceof Registration) {
    throw new LogicException('The theme registration services cannot be built.');
}
foreach (['plain', 'override', 'child'] as $name) {
    if ($registrar->getPath(ComponentRegistrar::THEME, 'frontend/HryvinskyiConsentTest/' . $name) === null) {
        require __DIR__ . '/design/frontend/HryvinskyiConsentTest/' . $name . '/registration.php';
    }
}

$registration->register();
