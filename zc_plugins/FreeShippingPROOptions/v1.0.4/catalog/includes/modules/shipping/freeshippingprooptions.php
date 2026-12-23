<?php

/**
 * @copyright Copyright 2003-2025 Zen Cart Development Team
 * @copyright Portions Copyright 2003 osCommerce
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @copyright Copyright 2026 PRO-Webs, Inc.
 * @version 1.0.4
 */
use Zencart\FileSystem\FileSystem;
use Zencart\ResourceLoaders\ModuleFinder;

if (!defined('IS_ADMIN_FLAG')) {
    exit;
}

class freeshippingprooptions extends ZenShipping
{
    public const VERSION = '1.0.4';

    private float $remainingSubtotal = 0.0;

    public function __construct()
    {
        $this->code = 'freeshippingprooptions';
        $this->title = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TEXT_TITLE;
        $this->description = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TEXT_DESCRIPTION;
        $this->sort_order = defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SORT_ORDER') ? MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SORT_ORDER : null;
        $this->enabled = false;
        if ($this->sort_order === null) {
            return;
        }

        $this->icon = '';
        $this->tax_class = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_CLASS;
        $this->tax_basis = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_BASIS;

        $this->enabled = MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_STATUS === 'True'
            && zen_get_shipping_enabled($this->code);

        $this->update_status();
    }

    /**
     * Perform various checks to see whether this module should be visible
     * @since ZC v1.5.7a
     */
    public function update_status()
    {
        $this->remainingSubtotal = 0.0;
        if ($this->enabled === false || IS_ADMIN_FLAG === true) {
            return;
        }

        $zoneId = (int)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ZONE;
        if ($zoneId > 0) {
            if (method_exists($this, 'checkEnabledForZone')) {
                $this->checkEnabledForZone((string)$zoneId);
            } else {
                $this->enabled = $this->matchesLegacyShippingZone($zoneId);
            }
        }

        if ($this->enabled === true) {
            $this->checkForFreeOptions();
        }
    }

    /**
     * Zen Cart 2.1.0 kept this check in each shipping module.
     */
    private function matchesLegacyShippingZone(int $zoneId): bool
    {
        global $db, $order;

        $countryId = (int)($order->delivery['country']['id'] ?? 0);
        if ($countryId <= 0) {
            return false;
        }

        $deliveryZoneId = (int)($order->delivery['zone_id'] ?? 0);
        $zones = $db->Execute(
            "SELECT zone_id
               FROM " . TABLE_ZONES_TO_GEO_ZONES . "
              WHERE geo_zone_id = " . $zoneId . "
                AND zone_country_id = " . $countryId . "
              ORDER BY zone_id"
        );
        foreach ($zones as $zone) {
            $configuredZoneId = (int)$zone['zone_id'];
            if ($configuredZoneId < 1 || $configuredZoneId === $deliveryZoneId) {
                return true;
            }
        }

        return false;
    }

    protected function checkForFreeOptions()
    {
        $this->enabled = false;
        $cart = $_SESSION['cart'] ?? null;
        if (empty($cart->contents) || $cart->get_content_type() === 'virtual') {
            return;
        }

        $qualifyingCart = $this->getQualifyingCart($cart);
        if ($qualifyingCart === null || empty($qualifyingCart->contents)) {
            return;
        }

        $min = (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MIN;
        $max = (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MAX;
        $results = [];
        // The order needs the confirmed method's tax class. At final processing only
        // core can validate coupons, so do not retest a discounted total at full price.
        global $current_page_base;
        $confirmedDiscountedMethod = ($current_page_base ?? '') === FILENAME_CHECKOUT_PROCESS
            && ($_SESSION['shipping']['id'] ?? '') === $this->code . '_' . $this->code
            && !empty($_SESSION['cc_id'])
            && $this->setting('DISALLOW_COUPONS', 'False') === 'True';
        if ($confirmedDiscountedMethod && ($min != 0 || $max != 0)) {
            $results['total'] = true;
        } elseif ($min != 0 || $max != 0) {
            $subtotal = $qualifyingCart->show_total();
            if (!empty($_SESSION['cc_id']) && $this->setting('DISALLOW_COUPONS', 'False') === 'True') {
                global $currencies;
                $discount = $this->getMerchandiseCouponDiscount($qualifyingCart);
                if ($discount > 0) {
                    $decimals = $currencies !== null ? $currencies->get_decimal_places($_SESSION['currency']) : 2;
                    $subtotal = max(0, zen_round($subtotal - $discount, $decimals));
                }
            }
            $results['total'] = $this->matchesRange($subtotal, $min, $max);
            $this->debug[] = ['total', $subtotal, $results['total'], $min, $max];
        }

        $otherRanges = [
            'weight' => [(float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MIN, (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MAX],
            'items' => [(float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MIN, (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MAX],
        ];
        foreach ($otherRanges as $trigger => [$lower, $upper]) {
            if ($lower == 0 && $upper == 0) {
                continue;
            }
            $value = $trigger === 'weight' ? round($qualifyingCart->show_weight(), 9) : $qualifyingCart->count_contents();
            $results[$trigger] = $this->matchesRange($value, $lower, $upper);
            $this->debug[] = [$trigger, $value, $results[$trigger], $lower, $upper];
        }

        $matchAll = $this->setting('MATCH_TRIGGERS', 'Any') === 'All';
        $this->enabled = $results !== [] && ($matchAll
            ? !in_array(false, $results, true)
            : in_array(true, $results, true));

        if ($this->enabled) {
            $this->notify('NOTIFY_SHIPPING_FREESHIPPINGPROOPTIONS_UPDATE_STATUS', [], $this->enabled);
            return;
        }

        if (isset($subtotal) && $subtotal < $min && ($max == 0 || $min <= $max)) {
            unset($results['total']);
            if (!$matchAll || !in_array(false, $results, true)) {
                $this->remainingSubtotal = $min - $subtotal;
            }
        }
    }

    public function getRemainingSubtotal(): float
    {
        return $this->remainingSubtotal;
    }

    private function matchesRange(float $value, float $min, float $max): bool
    {
        return ($min == 0 || $value >= $min) && ($max == 0 || $value <= $max);
    }

    private function getQualifyingCart($cart)
    {
        $excludedCategories = $this->parseIds($this->setting('EXCLUDED_CATEGORIES', ''));
        if ($this->setting('EXCLUDE_GIFTS', 'False') === 'True') {
            $excludedCategories = array_merge($excludedCategories, $this->parseIds($this->setting('CATEGORY_NUMBER', '0')));
        }
        $blockedCategories = $this->parseIds($this->setting('BLOCKED_CATEGORIES', ''));
        $blockedProducts = $this->parseIds($this->setting('BLOCKED_PRODUCTS', ''));
        $countVirtual = $this->setting('COUNT_VIRTUAL', 'True') === 'True';
        if ($excludedCategories === [] && $blockedCategories === [] && $blockedProducts === [] && $countVirtual) {
            return $cart;
        }

        $qualifyingCart = clone $cart;
        $singleLineCart = $countVirtual ? null : clone $cart;
        $productRules = [];
        foreach ($cart->contents as $uprid => $line) {
            $productId = (int)zen_get_prid($uprid);
            if (!isset($productRules[$productId])) {
                if (in_array($productId, $blockedProducts, true) || $this->isInCategories($productId, $blockedCategories)) {
                    return null;
                }
                $productRules[$productId] = $this->isInCategories($productId, $excludedCategories);
            }

            if ($productRules[$productId]) {
                unset($qualifyingCart->contents[$uprid]);
            } elseif ($singleLineCart !== null) {
                // Zen Cart resolves download attributes and products that explicitly require shipping.
                $singleLineCart->contents = [$uprid => $line];
                if ($singleLineCart->get_content_type() === 'virtual') {
                    unset($qualifyingCart->contents[$uprid]);
                }
            }
        }

        return $qualifyingCart->contents === $cart->contents ? $cart : $qualifyingCart;
    }

    private function setting(string $name, string $default): string
    {
        $key = 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_' . $name;
        return defined($key) ? (string)constant($key) : $default;
    }

    private function parseIds(string $list): array
    {
        $ids = preg_split('/[\s,]+/', trim($list), -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_unique(array_map('intval', array_filter(
            $ids,
            static fn (string $id): bool => preg_match('/^[0-9]+$/D', $id) && (int)$id > 0
        ))));
    }

    private function isInCategories(int $productId, array $categories): bool
    {
        foreach ($categories as $categoryId) {
            if (zen_product_in_category($productId, $categoryId)) {
                return true;
            }
        }
        return false;
    }

    // On 2.1.x using the shared loader here prevents order_total from loading
    // ot_coupon later in the request. Read its definitions without marking it loaded.
    private function prepareCouponLanguage(): bool
    {
        $required = ['MODULE_ORDER_TOTAL_COUPON_HEADER', 'MODULE_ORDER_TOTAL_COUPON_TITLE', 'MODULE_ORDER_TOTAL_COUPON_DESCRIPTION'];
        $language = $_SESSION['language'] ?? 'english';
        $languages = is_string($language) && preg_match('/^[a-zA-Z0-9_-]+$/D', $language)
            ? array_unique([$language, 'english']) : ['english'];
        foreach ($languages as $directory) {
            if (count(array_filter($required, 'defined')) === count($required)) {
                return true;
            }
            $file = DIR_FS_CATALOG . DIR_WS_LANGUAGES . $directory . '/modules/order_total/lang.ot_coupon.php';
            if (!is_file($file)) {
                continue;
            }
            $definitions = require $file;
            if (is_array($definitions)) {
                foreach ($definitions as $name => $value) {
                    if (!defined($name)) {
                        define($name, $value);
                    }
                }
            }
        }
        return count(array_filter($required, 'defined')) === count($required);
    }

    protected function getMerchandiseCouponDiscount($qualifyingCart): float
    {
        global $current_page_base, $installedPlugins, $order;

        // Only the core coupon instance can signal that the shopper must reconfirm.
        // A temporary instance could clear the coupon and discard the abort flag.
        if (isset($current_page_base) && $current_page_base === FILENAME_CHECKOUT_PROCESS) {
            return 0.0;
        }

        if (!defined('MODULE_ORDER_TOTAL_INSTALLED')
            || !in_array('ot_coupon.php', explode(';', MODULE_ORDER_TOTAL_INSTALLED), true)) {
            return 0.0;
        }

        if (!class_exists('ot_coupon', false)) {
            if (!$this->prepareCouponLanguage()) {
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
        $products = $cart->get_products();
        foreach ($products as $product) {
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

        $discount = (float)($deductions['total'] ?? 0);
        if ($discount <= 0 || $qualifyingCart === $cart) {
            return $discount;
        }

        // Allocate the actual cart discount across coupon-eligible merchandise by line value.
        // The coupon minimum and fixed-amount cap are evaluated against the original cart.
        $eligibleValue = 0.0;
        $qualifyingValue = 0.0;
        $couponId = (int)$_SESSION['cc_id'];
        foreach ($products as $product) {
            $productId = (int)$product['id'];
            if (!CouponValidation::is_product_valid($productId, $couponId)
                || !CouponValidation::is_coupon_valid_for_sales($productId, $couponId)) {
                continue;
            }

            $lineValue = $product['final_price'] * $product['quantity'] + $product['onetime_charges'];
            if (DISPLAY_PRICE_WITH_TAX === 'true' || $coupon->include_tax === 'true') {
                $lineValue = zen_add_tax($lineValue, zen_get_tax_rate($product['tax_class_id']));
            }
            $eligibleValue += $lineValue;
            if (isset($qualifyingCart->contents[$product['id']])) {
                $qualifyingValue += $lineValue;
            }
        }

        return $eligibleValue > 0 ? $discount * $qualifyingValue / $eligibleValue : 0.0;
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
                    || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_COUNT_VIRTUAL')
                    || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_MATCH_TRIGGERS')
                    || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDED_CATEGORIES')
                    || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_BLOCKED_PRODUCTS')
                    || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_BLOCKED_CATEGORIES')
                    || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SHOW_REMAINING')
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
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, set_function, date_added) VALUES ('Enable Free Options Shipping', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_STATUS', 'True', 'Offer this shipping method when a cart meets the configured ranges for qualifying subtotal, weight, or item count. Set at least one nonzero range bound. Zen Cart can handle free shipping separately when the entire cart already qualifies.', '6', '0', 'zen_cfg_select_option(array(\'True\', \'False\'), ', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Shipping Cost', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_COST', '0.00', 'Base charge for this shipping method. Use 0.00 for free shipping.', '6', '0', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Handling Fee', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_HANDLING', '0', 'Handling fee for this shipping method.', '6', '0', now())");

        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Total >=', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MIN', '0.00', 'Free Shipping when Total >=. Enter numbers without thousands separators, e.g. 1000.00.', '6', '0', now())");
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added) VALUES ('Total <=', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MAX', '', 'Free Shipping when Total <=. Enter numbers without thousands separators, e.g. 1000.00.', '6', '0', now())");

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
                'True deducts the applied merchandise coupon discount before checking the free-shipping order total. False checks the order total before the coupon discount. Weight and item count use their own measurements.', '6', '0', 'zen_cfg_select_option(array(\'True\', \'False\'), ', now()),
            ('Count virtual products toward free shipping', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_COUNT_VIRTUAL', 'True',
                'True counts virtual products in mixed carts. False excludes virtual cart lines from the subtotal, weight and item count.', '6', '0', 'zen_cfg_select_option(array(\'True\', \'False\'), ', now()),
            ('Match configured triggers', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_MATCH_TRIGGERS', 'Any',
                'Any requires one configured range to pass. All requires every configured range to pass.', '6', '0', 'zen_cfg_select_option(array(\'Any\', \'All\'), ', now()),
            ('Additional excluded category IDs', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDED_CATEGORIES', '',
                'Comma-separated category IDs. Products in these categories and their subcategories do not count toward any trigger. The original category setting can also be used.', '6', '0', NULL, now()),
            ('Blocking product IDs', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_BLOCKED_PRODUCTS', '',
                'Comma-separated base product IDs. Any matching product in the cart hides this method.', '6', '0', NULL, now()),
            ('Blocking category IDs', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_BLOCKED_CATEGORIES', '',
                'Comma-separated category IDs. Any cart product in these categories or their subcategories hides this method.', '6', '0', NULL, now()),
            ('Show amount remaining on shopping cart', 'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SHOW_REMAINING', 'False',
                'Show how much more qualifying merchandise is needed when the subtotal minimum is the remaining trigger and the shipping rate and handling fee are zero. Zone-restricted offers require an eligible delivery address.', '6', '0', 'zen_cfg_select_option(array(\'True\', \'False\'), ', now())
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
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_COUNT_VIRTUAL',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_MATCH_TRIGGERS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_EXCLUDED_CATEGORIES',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_BLOCKED_PRODUCTS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_BLOCKED_CATEGORIES',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SHOW_REMAINING',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_CLASS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TAX_BASIS',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ZONE',
            'MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SORT_ORDER',
        ];
    }
}
