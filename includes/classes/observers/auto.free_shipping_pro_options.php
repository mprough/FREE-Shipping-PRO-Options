<?php

if (!defined('IS_ADMIN_FLAG')) {
    exit;
}

class zcObserverFreeShippingProOptions extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_HEADER_END_SHOPPING_CART']);
    }

    public function updateNotifyHeaderEndShoppingCart(&$class, $eventID, $paramsArray): void
    {
        global $languageLoader, $currencies, $messageStack;

        if (!defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_STATUS')
            || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SHOW_REMAINING')
            || MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_SHOW_REMAINING !== 'True'
            || MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_STATUS !== 'True'
            || (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MIN <= 0
            || (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_COST + (float)MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_HANDLING != 0
            || empty($_SESSION['cart']->contents)) {
            return;
        }

        if (!$languageLoader->loadModuleLanguageFile('freeshippingprooptions.php', 'shipping')
            || !defined('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TEXT_REMAINING')) {
            return;
        }

        require_once DIR_FS_CATALOG . 'includes/modules/shipping/freeshippingprooptions.php';
        $module = new freeshippingprooptions();
        $remaining = $module->getRemainingSubtotal();
        if ($remaining > 0) {
            $precision = 10 ** $currencies->get_decimal_places($_SESSION['currency']);
            $converted = ceil(round($currencies->value($remaining) * $precision, 9)) / $precision;
            $messageStack->add('shopping_cart', sprintf(
                MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TEXT_REMAINING,
                $currencies->format($converted, false)
            ), 'caution');
        }
    }
}
