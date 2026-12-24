<?php
// Run from a checkout of the repository with php tests/checkout.php.
// Isolated regression checks. No database, web server or active shop required.
if (PHP_SAPI !== 'cli') {
    exit;
}

const IS_ADMIN_FLAG = false;
const FILENAME_CHECKOUT_PAYMENT = 'checkout_payment';
const FILENAME_CHECKOUT_CONFIRMATION = 'checkout_confirmation';
const FILENAME_CHECKOUT_PROCESS = 'checkout_process';
const MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MIN = 0;
const MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_TOTAL_MAX = 60;
const MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MIN = 0;
const MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_WEIGHT_MAX = 0;
const MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MIN = 0;
const MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_ITEMS_MAX = 0;
const MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_DISALLOW_COUPONS = 'True';
const MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_BLOCKED_PRODUCTS = '99';
const MODULE_ORDER_TOTAL_INSTALLED = 'ot_coupon.php';
const DIR_WS_LANGUAGES = 'includes/languages/';

class ZenShipping
{
    public $code = 'freeshippingprooptions';
    public $enabled = false;
    public $debug = [];
    public function notify(...$args) {}
}
function zen_get_prid($id) { return $id; }
function zen_round($value, $digits) { return round($value, $digits); }
function checkResult($ok, $name)
{
    if (!$ok) {
        throw new RuntimeException($name);
    }
}

require dirname(__DIR__) . '/zc_plugins/FreeShippingPROOptions/v1.0.5/catalog/includes/modules/shipping/freeshippingprooptions.php';

class ShippingProbe extends freeshippingprooptions
{
    public function __construct() {}
    public function eligible()
    {
        $this->checkForFreeOptions();
        return $this->enabled;
    }
    public function discount()
    {
        return $this->getMerchandiseCouponDiscount($_SESSION['cart']);
    }
}
$cart = new class {
    public $contents = [1 => []];
    public $type = 'physical';
    public $value = 80;
    public function get_content_type() { return $this->type; }
    public function show_total() { return $this->value; }
};
$shipping = new ShippingProbe();
$current_page_base = 'checkout_process';
$selected = 'freeshippingprooptions_freeshippingprooptions';
$_SESSION = ['cart' => $cart, 'cc_id' => 1, 'shipping' => ['id' => $selected]];
checkResult($shipping->eligible(), 'Keep confirmed tax class available');
checkResult($shipping->discount() === 0.0 && $_SESSION['cc_id'] === 1, 'Leave coupon validation to core');
foreach (['flat_flat', '', $selected . '_extra'] as $id) {
    $_SESSION['shipping']['id'] = $id;
    checkResult(!$shipping->eligible(), 'Wrong method ' . $id);
}
$_SESSION['shipping']['id'] = $selected;
$cart->type = 'virtual';
checkResult(!$shipping->eligible(), 'Virtual cart');
$cart->type = 'physical';
$cart->contents = [99 => []];
checkResult(!$shipping->eligible(), 'Blocked product');
$cart->contents = [];
checkResult(!$shipping->eligible(), 'Empty cart');
$cart->contents = [1 => []];
unset($_SESSION['cc_id']);
foreach (['checkout_payment', 'checkout_confirmation', 'checkout_process'] as $current_page_base) {
    checkResult($shipping->eligible(), 'Keep tax after coupon removal on ' . $current_page_base);
    $_SESSION['cc_id'] = 1;
    checkResult($shipping->eligible(), 'Keep tax with coupon on ' . $current_page_base);
    unset($_SESSION['cc_id']);
}
$current_page_base = 'checkout_shipping';
checkResult(!$shipping->eligible(), 'Recheck total on shipping page');
foreach ([59.99, 60, 60.01, 80] as $amount) {
    $cart->value = $amount;
    checkResult($shipping->eligible() === ($amount <= 60), 'Maximum ' . $amount);
}

// Supply a partial translation and an existing override. The shared loader must
// remain untouched until Zen Cart initializes order totals.
$root = sys_get_temp_dir() . '/fspro-' . bin2hex(random_bytes(8)) . '/';
define('DIR_FS_CATALOG', $root);
$languageLoader = new class {
    public function loadModuleLanguageFile(...$args) { throw new RuntimeException('Consumed core language load'); }
};
$_SESSION['language'] = 'test';
define('MODULE_ORDER_TOTAL_COUPON_HEADER', 'Existing');
$files = [];
try {
    foreach (['test', 'english'] as $language) {
        $dir = $root . DIR_WS_LANGUAGES . $language . '/modules/order_total';
        mkdir($dir, 0700, true);
        $defs = ['MODULE_ORDER_TOTAL_COUPON_TITLE' => $language, 'MODULE_ORDER_TOTAL_COUPON_HEADER' => 'Default'];
        if ($language === 'english') {
            $defs['MODULE_ORDER_TOTAL_COUPON_DESCRIPTION'] = 'Fallback';
        }
        $files[] = $file = $dir . '/lang.ot_coupon.php';
        file_put_contents($file, '<?php return ' . var_export($defs, true) . ';');
    }
    $prepare = new ReflectionMethod($shipping, 'prepareCouponLanguage');
    if (PHP_VERSION_ID < 80100) {
        $prepare->setAccessible(true);
    }
    checkResult($prepare->invoke($shipping) && $prepare->invoke($shipping), 'Repeat language setup');
    checkResult(MODULE_ORDER_TOTAL_COUPON_HEADER === 'Existing', 'Preserve overrides');
    checkResult(MODULE_ORDER_TOTAL_COUPON_TITLE === 'test', 'Shopper language');
    checkResult(MODULE_ORDER_TOTAL_COUPON_DESCRIPTION === 'Fallback', 'English fallback');
} finally {
    foreach ($files as $file) {
        unlink($file);
        for ($level = 1; $level <= 3; $level++) {
            rmdir(dirname($file, $level));
        }
    }
    rmdir($root . DIR_WS_LANGUAGES);
    rmdir($root . 'includes');
    rmdir($root);
}
echo "PASS PHP " . PHP_VERSION . PHP_EOL;
