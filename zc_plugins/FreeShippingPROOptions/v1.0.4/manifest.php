<?php

declare(strict_types=1);

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

return [
    'pluginVersion' => 'v1.0.4',
    'pluginName' => 'FREE Shipping PRO Options',
    'pluginDescription' => 'Offer free shipping by subtotal, weight or item count with coupon adjustments and product and category exclusions. Install and configure the shipping module under Modules > Shipping. Keep this plugin enabled while the shipping module is installed.',
    'pluginAuthor' => 'PRO-Webs, Inc.',
    'pluginId' => 3042,
    'zcVersions' => ['v2.1.0', 'v2.1.1', 'v2.2.0', 'v2.2.1', 'v2.2.2', 'v2.2.3'],
    'changelog' => 'https://github.com/mprough/FREE-Shipping-PRO-Options/blob/main/README.md#change-history',
    'github_repo' => 'https://github.com/mprough/FREE-Shipping-PRO-Options',
    'pluginGroups' => [],
];
