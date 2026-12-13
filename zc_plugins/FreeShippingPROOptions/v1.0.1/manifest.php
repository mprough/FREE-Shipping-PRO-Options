<?php

declare(strict_types=1);

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

return [
    'pluginVersion' => 'v1.0.1',
    'pluginName' => 'FREE Shipping PRO Options',
    'pluginDescription' => 'Offer free shipping by subtotal, weight or item count with coupon adjustments and product and category exclusions. Install and configure the shipping module under Modules > Shipping.',
    'pluginAuthor' => 'PRO-Webs, Inc.',
    'pluginId' => 3042,
    'zcVersions' => ['v210', 'v220'],
    'changelog' => 'https://github.com/mprough/FREE-Shipping-PRO-Options/blob/main/README.md#change-history',
    'github_repo' => 'https://github.com/mprough/FREE-Shipping-PRO-Options',
    'pluginGroups' => [],
];
