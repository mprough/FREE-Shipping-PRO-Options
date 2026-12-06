<?php

/**
 * @copyright Copyright 2003-2025 Zen Cart Development Team
 * @copyright Portions Copyright 2003 osCommerce
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: lat9 2025 Oct 01 Modified in v2.2.0 $
 * @since ZC v1.3.0
 */
use Zencart\FileSystem\FileSystem;
use Zencart\ResourceLoaders\ModuleFinder;

class freeshippingprooptions extends ZenShipping
{
    public function __construct()
    {
        $this->code = 'freeshippingprooptions';
        $this->title = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TEXT_TITLE;
        $this->description = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TEXT_DESCRIPTION;
        $this->sort_order = defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SORT_ORDER') ? MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SORT_ORDER : null;
        if (null === $this->sort_order) {
            return false;
        }

        $this->icon = '';
        $this->tax_class = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_CLASS;
        $this->tax_basis = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_BASIS;

        // disable only when entire cart is free shipping
        if (zen_get_shipping_enabled($this->code)) {
            $this->enabled = ((MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_STATUS == 'True') ? true : false);
        } else {
            $this->enabled = false;
        }

        $this->update_status();
    }

    /**
     * Perform various checks to see whether this module should be visible
     * @since ZC v1.5.7a
     */
    public function update_status()
    {
        if ($this->enabled === false || IS_ADMIN_FLAG === true) {
            return;
        }

        $this->checkEnabledForZone(MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ZONE);

        // -----
        // If still enabled, check to see if any "Free Options" should be presented to the customer.
        //
        if ($this->enabled === true) {
            $this->checkForFreeOptions();
        }
    }

    // -----
    // This function checks to see if the order's total, weight or number-of-items qualifies for the
    // Free Options shipping method.
    //
    /**
     * @since ZC v1.5.8
     */
    protected function checkForFreeOptions()
    {
        // -----
        // Convert each of the min/max configured values into their floating-point equivalent.
        //
        $total_min = (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MIN;
        $total_max = (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MAX;
        $weight_min = (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MIN;
        $weight_max = (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MAX;
        $items_min = (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MIN;
        $items_max = (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MAX;

        // -----
        // First, see if any of the 3 options for free shipping are configured.  If none are configured, there's no quote
        // to be returned.
        //
        $freeshippingprooptions_total = ($total_min != 0 || $total_max != 0);
        $freeshippingprooptions_weight = ($weight_min != 0 || $weight_max != 0);
        $freeshippingprooptions_items = ($items_min != 0 || $items_max != 0);
        $this->debug[] = [$freeshippingprooptions_total, $freeshippingprooptions_weight, $freeshippingprooptions_items];

        $this->enabled = ($freeshippingprooptions_total === true || $freeshippingprooptions_weight === true || $freeshippingprooptions_items === true);
        if ($this->enabled === false) {
            return;
        }

        $cart = $_SESSION['cart'];
        $category_number = defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_CATEGORY_NUMBER')
            ? (int)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_CATEGORY_NUMBER : 0;
        $exclude_gifts = defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDE_GIFTS')
            && MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDE_GIFTS === 'True';

        if ($exclude_gifts && $category_number > 0) {
            // Reuse Zen Cart's calculations on the qualifying lines without changing the shopper's cart.
            $cart = clone $cart;
            foreach (array_keys($cart->contents ?? []) as $uprid) {
                if (zen_product_in_category((int)zen_get_prid($uprid), $category_number)) {
                    unset($cart->contents[$uprid]);
                }
            }

            if (empty($cart->contents)) {
                $this->enabled = false;
                return;
            }
        }

        // -----
        // If freeshippingprooptions on the order's total is requested ...
        //
        if ($freeshippingprooptions_total === true) {
            $cart_total = $cart->show_total();
            if (!empty($_SESSION['cc_id'])
                && defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_DISALLOW_COUPONS')
                && MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_DISALLOW_COUPONS === 'True') {
                $discount = $this->getMerchandiseCouponDiscount();
                if ($discount > 0) {
                    global $currencies;
                    $decimals = $currencies !== null ? $currencies->get_decimal_places($_SESSION['currency']) : 2;
                    $cart_total = max(0, zen_round($cart_total - $discount, $decimals));
                }
            }
            if ($total_min != 0 && $total_max != 0) {
                $freeshippingprooptions_total = ($cart_total >= $total_min && $cart_total <= $total_max);
            } elseif ($total_min != 0) {
                $freeshippingprooptions_total = ($cart_total >= $total_min);
            } else {
                $freeshippingprooptions_total = ($cart_total <= $total_max);
            }
            $this->debug[] = ['total', $cart_total, $freeshippingprooptions_total, MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MIN, MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MAX];
        }

        // -----
        // If freeshippingprooptions on the order's weight is requested ...
        //
        if ($freeshippingprooptions_weight === true) {
            $order_weight = round($cart->show_weight(), 9);
            if ($weight_min != 0 && $weight_max != 0) {
                $freeshippingprooptions_weight = ($order_weight >= $weight_min && $order_weight <= $weight_max);
            } elseif ($weight_min != 0) {
                $freeshippingprooptions_weight = ($order_weight >= $weight_min);
            } else {
                $freeshippingprooptions_weight = ($order_weight <= $weight_max);
            }
            $this->debug[] = ['weight', $order_weight, $freeshippingprooptions_weight, MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MIN, MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MAX];
        }

        // -----
        // If freeshippingprooptions on the order's number of items is requested ...
        //
        if ($freeshippingprooptions_items === true) {
            $num_items = $cart->count_contents();
            if ($items_min != 0 && $items_max != 0) {
                $freeshippingprooptions_items = ($num_items >= $items_min && $num_items <= $items_max);
            } elseif ($items_min != 0) {
                $freeshippingprooptions_items = ($num_items >= $items_min);
            } else {
                $freeshippingprooptions_items = ($num_items <= $items_max);
            }
            $this->debug[] = ['items', $num_items, $freeshippingprooptions_items, MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MIN, MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MAX];
        }

        // -----
        // The 'freeshippingprooptions' shipping method is enabled if at least one of the 3 configured options
        // are met.
        //
        $this->enabled = ($freeshippingprooptions_total === true || $freeshippingprooptions_weight === true || $freeshippingprooptions_items === true);

        if ($this->enabled) {
            // -----
            // Give a watching observer the opportunity to disable the overall shipping module.
            //
            $this->notify('NOTIFY_SHIPPING_FREESHIPPINGPROOPTIONS_UPDATE_STATUS', [], $this->enabled);
        }
    }

    protected function getMerchandiseCouponDiscount(): float
    {
        global $installedPlugins, $languageLoader, $order;

        if (!defined('MODULE_ORDER_TOTAL_INSTALLED')
            || !in_array('ot_coupon.php', explode(';', MODULE_ORDER_TOTAL_INSTALLED), true)) {
            return 0.0;
        }

        if (!class_exists('ot_coupon', false)) {
            if (!$languageLoader->loadModuleLanguageFile('ot_coupon.php', 'order_total')) {
                return 0.0;
            }
            $finder = new ModuleFinder('order_total', new FileSystem());
            $modules = $finder->findFromFilesystem($installedPlugins);
            if (!isset($modules['ot_coupon.php'])) {
                return 0.0;
            }
            require_once DIR_FS_CATALOG . $modules['ot_coupon.php'] . 'ot_coupon.php';
        }

        // Feed Zen Cart's coupon calculation the full merchandise cart with zero shipping.
        // The shipping estimate can run before checkout has populated an order.
        $cart = $_SESSION['cart'];
        $merchandise_total = $cart->show_total();
        $tax_groups = [];
        foreach ($cart->get_products() as $product) {
            $tax_class = $product['tax_class_id'];
            $tax_description = zen_get_tax_description($tax_class);
            $line_total = $product['final_price'] * $product['quantity'] + $product['onetime_charges'];
            $tax_groups[$tax_description] = ($tax_groups[$tax_description] ?? 0)
                + zen_calculate_tax($line_total, zen_get_tax_rate($tax_class));
        }
        $tax = array_sum($tax_groups);

        $original_order = $order;
        $coupon_order = is_object($order) ? clone $order : new stdClass();
        $coupon_order->info = array_replace($coupon_order->info ?? [], [
            'subtotal' => $merchandise_total,
            'total' => $merchandise_total + (DISPLAY_PRICE_WITH_TAX === 'true' ? 0 : $tax),
            'tax' => $tax,
            'tax_groups' => $tax_groups,
            'shipping_cost' => 0,
            'shipping_tax' => 0,
        ]);

        $coupon = new ot_coupon();
        try {
            $order = $coupon_order;
            $deductions = $coupon->calculate_deductions();
        } finally {
            $order = $original_order;
        }

        return (float)($deductions['total'] ?? 0);
    }

    // -----
    // Return the "Free Options" quote, as requested.
    //
    /**
     * @since ZC v1.3.0
     */
    public function quote($method = ''): array
    {
        global $order;

        // -----
        // Note: Only requested by the shipping class if previous processing has indicated that the
        // module is enabled!
        //
        $this->quotes = [
            'id' => $this->code,
            'module' => MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TEXT_TITLE,
            'methods' => [
                [
                    'id' => $this->code,
                    'title' => MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TEXT_WAY,
                    'cost' => (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_COST + (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_HANDLING,
                ],
            ],
        ];

        if ($this->tax_class > '0') {
            $this->quotes['tax'] = zen_get_tax_rate($this->tax_class, $order->delivery['country']['id'], $order->delivery['zone_id']);
        }

        if (!empty($this->icon)) {
            $this->quotes['icon'] = zen_image($this->icon, $this->title);
        }

        return $this->quotes;
    }

    /**
     * @since ZC v1.3.0
     */
    public function check()
    {
        global $db;
        if (!isset($this->_check)) {
            $check_query = $db->Execute("SELECT configuration_value FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_STATUS'");
            $this->_check = $check_query->RecordCount();
            if ($this->_check && IS_ADMIN_FLAG === true
                && (!defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_CATEGORY_NUMBER')
                    || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDE_GIFTS')
                    || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_DISALLOW_COUPONS')
                    || $db->Execute("SELECT configuration_key FROM " . TABLE_CONFIGURATION . "
                        WHERE (configuration_key = 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDE_GIFTS'
                               AND configuration_title = 'Exclude Gift Certificates')
                           OR (configuration_key = 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_DISALLOW_COUPONS'
                               AND configuration_title = 'Disallow Coupons')")->RecordCount())) {
                $this->installTriggerSettings();
            }
        }
        return $this->_check;
    }

    /**
     * @since ZC v1.5.8
     */
    public function get_configuration_errors()
    {
        if (!zen_check_for_misconfigured_downloads()) {
            return TEXT_DOWNLOADABLE_PRODUCTS_MISCONFIGURED;
        }
    }

    /**
     * @since ZC v1.3.0
     */
    public function install(): void
    {
        global $db;
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, set_function, date_added) VALUES ('Enable Free Options Shipping', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_STATUS', 'True', 'Free Options is used to display a Free Shipping option when other Shipping Modules are displayed.
It can be based on: Always show, Order Total, Order Weight or Order Item Count.
The Free Options module does not show when Free Shipper is displayed.<br><br>
Setting Total to >= 0.00 and <= nothing (leave blank) will activate this module to show with all shipping modules, except for Free Shipping - freeshipper.<br><br>
NOTE: Leaving all settings for Total, Weight and Item count blank will deactivate this module.<br><br>
NOTE: Free Shipping Options does not display if Free Shipping is used based on 0 weight is Free Shipping.
See: freeshipper<br><br>Do you want to offer per freeshippingprooptions rate shipping?', '6', '0', 'zen_cfg_select_option(array(\'True\', \'False\'), ', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Shipping Cost', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_COST', '0.00', 'The shipping cost will be $0.00', '6', '0', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Handling Fee', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_HANDLING', '0', 'Handling fee for this shipping method.', '6', '0', now())");

        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Total >=', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MIN', '0.00', 'Free Shipping when Total >=', '6', '0', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Total <=', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MAX', '', 'Free Shipping when Total <=', '6', '0', now())");

        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Weight >=', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MIN', '', 'Free Shipping when Weight >=', '6', '0', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Weight <=', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MAX', '', 'Free Shipping when Weight <=', '6', '0', now())");

        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Item Count >=', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MIN', '', 'Free Shipping when Item Count >=', '6', '0', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Item Count <=', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MAX', '', 'Free Shipping when Item Count <=', '6', '0', now())");

        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, use_function, set_function, date_added) VALUES ('Tax Class', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_CLASS', '0', 'Use the following tax class on the shipping fee.', '6', '0', 'zen_get_tax_class_title', 'zen_cfg_pull_down_tax_classes(', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, set_function, date_added) VALUES ('Tax Basis', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_BASIS', 'Shipping', 'On what basis is Shipping Tax calculated. Options are<br>Shipping - Based on customers Shipping Address<br>Billing Based on customers Billing address<br>Store - Based on Store address if Billing/Shipping Zone equals Store zone', '6', '0', 'zen_cfg_select_option(array(\'Shipping\', \'Billing\', \'Store\'), ', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, use_function, set_function, date_added) VALUES ('Shipping Zone', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ZONE', '0', 'If a zone is selected, only enable this shipping method for that zone.', '6', '0', 'zen_get_zone_class_title', 'zen_cfg_pull_down_zone_classes(', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Sort Order', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SORT_ORDER', '0', 'Sort order of display.', '6', '0', now())");

        $this->installTriggerSettings();
    }

    protected function installTriggerSettings(): void
    {
        global $db;

        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . "
            (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, set_function, date_added)
            VALUES
            ('Category Number', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_CATEGORY_NUMBER', '0',
                'Enter the category ID to exclude when Exclude Category Products is True. Enter 0 to leave category filtering off.', '6', '0', NULL, now()),
            ('Exclude Category Products', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDE_GIFTS', 'False',
                'Exclude every product in the specified category and its subcategories from the free-shipping order total, weight, and item count. This applies to all product types.', '6', '0', 'zen_cfg_select_option(array(\'True\', \'False\'), ', now()),
            ('Deduct Coupon Discounts', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_DISALLOW_COUPONS', 'False',
                'True deducts the applied merchandise coupon discount before checking the free-shipping order total. False checks the order total before the coupon discount. Weight and item count are independent triggers.', '6', '0', 'zen_cfg_select_option(array(\'True\', \'False\'), ', now())
            ON DUPLICATE KEY UPDATE configuration_title = VALUES(configuration_title),
                configuration_description = VALUES(configuration_description)");
    }

    /**
     * @since ZC v1.5.8
     */
    public function help()
    {
        return ['link' => 'https://docs.zen-cart.com/user/shipping/free_shipping/'];
    }

    /**
     * @since ZC v1.3.0
     */
    public function keys(): array
    {
        return [
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_STATUS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_COST',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_HANDLING',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MIN',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MAX',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MIN',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MAX',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MIN',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MAX',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_CATEGORY_NUMBER',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDE_GIFTS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_DISALLOW_COUPONS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_CLASS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_BASIS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ZONE',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SORT_ORDER',
        ];
    }
}
