# FREE Shipping PRO Options for Zen Cart

Version: 1.0.5

## Installation

1. Extract the ZIP and upload only the zc_plugins folder to your store root. Keep the complete zc_plugins/FreeShippingPROOptions/v1.0.5/ directory intact.
2. In Admin > Modules > Plugin Manager, install and enable FREE Shipping PRO Options v1.0.5.
3. In Zen Cart Admin, open **Modules > Shipping** and select **Free Shipping PRO Options**. Its internal code is `freeshippingprooptions`, and its settings include **Count virtual products toward free shipping**.
4. Click **Install**. Configure at least one nonzero subtotal, weight, or item-count bound. For a free quote, set **Shipping Cost** and **Handling Fee** to zero.
5. Save and test with a physical cart both below and at your threshold. If you use a shipping zone, test addresses inside and outside it.

## Compatibility

- **Zen Cart 2.1.0 and 2.1.1** with PHP 8.0 through 8.3.
- **Zen Cart 2.2.0, 2.2.1 and 2.2.2** with PHP 8.2 through 8.5.
- **Zen Cart 2.2.3** with PHP 8.2 through 8.6.
- Version 1.0.5 was tested with standard checkout on Responsive Classic and ZCA Bootstrap 3.8.1. The 2.2.0 build was alpha. Extra PHP checks do not extend core support.

Standard shipping module under Modules > Shipping. The ZIP includes the module, English language file, and optional shopping-cart observer.

The English language file defines the module title, quote label and shopping-cart message. For another storefront language, provide the equivalent language file under that language's shipping module directory. If you maintain an override, carry forward the new remaining-subtotal string before enabling that message.

## Feature summary

- Offer free shipping based on the qualifying merchandise subtotal, cart weight, or item count. Set minimum and maximum bounds and require **Any** or **All** configured triggers to pass.
- Choose whether virtual products count toward the triggers in mixed carts.
- Exclude products in selected categories and their subcategories from the qualifying totals.
- Hide the method when the cart contains a blocked product or a product in a blocked category.
- Deduct the qualifying share of an applied merchandise coupon before checking the subtotal.
- Restrict the offer to a Zen Cart shipping zone.
- Optionally show how much more qualifying merchandise the shopper needs for free shipping.

## Upgrade an existing copy

1. Back up the database and plugin files. Keep the shipping module installed to preserve its settings. Put the store in maintenance mode.
2. For v1.0.1 or v1.0.2, move these legacy files outside the store **before** installing or upgrading in Plugin Manager. Loading both observers causes an HTTP 500 on every storefront page, even during maintenance. Skip this step on a fully encapsulated v1.0.3 or v1.0.4 installation.
   - `includes/modules/shipping/freeshippingprooptions.php`
   - `includes/languages/english/modules/shipping/lang.freeshippingprooptions.php`
   - `includes/classes/observers/auto.free_shipping_pro_options.php`
3. **Do not open Modules > Shipping while these files are absent and the new plugin is inactive.** Zen Cart can drop the method from its installed list. Upload the new zc_plugins folder, then install or upgrade to v1.0.5 and enable it in Plugin Manager.
4. Visit **Modules > Shipping** and reload it once. The first request adds any missing settings. The next request loads those values for editing. Keep the module installed to preserve your settings.
5. Review **Match configured triggers**, **Count virtual products toward free shipping**, and the category and product lists. The default is **Any**, virtual products count in mixed carts, and the optional shopping-cart message is off. Check a shipping quote before reopening the store.

The legacy **Category Number** and **Exclude Category Products** settings are still used. Existing coupon deduction preferences are preserved. The old setting key for coupon deduction remains in use for upgrade compatibility.

## Configure eligibility

Offer free shipping alongside paid methods based on qualifying merchandise subtotal, weight, or item count. You can also limit the offer to a shipping zone.

- **Total >= / Total <=**. Inclusive bounds for the qualifying merchandise subtotal. Enter amounts in the store's base currency using a decimal point and no thousands separators. Use `1000.00`. A value of `1,000` is read as 1 and text can be read as zero.
- **Weight >= / Weight <=**. Inclusive bounds for qualifying merchandise weight in the store's weight units.
- **Item Count >= / Item Count <=**. Inclusive bounds for the qualifying cart quantity. For example, three units of one product count as three.
- **Match configured triggers**. **Any** accepts one configured range. **All** requires every configured range to pass. Where a range has both bounds, both apply. Blank and zero bounds are inactive.
- **Count virtual products toward free shipping**. **True** lets virtual items contribute in a mixed cart. **False** excludes virtual cart lines from all three calculations. Virtual-only carts receive no quote from this module.
- **Exclude Category Products / Category Number**. When enabled, exclude every product in the designated category and its subcategories from all three calculations.
- **Additional excluded category IDs**. Add comma-separated category IDs to the exclusion list. This setting also works on its own.
- **Blocking product IDs / Blocking category IDs**. Any matching cart line hides the entire shipping method, even if that product would otherwise be excluded from calculations. Use comma-separated IDs and base product IDs for products with attributes. Blocking categories include their subcategories.
- **Deduct Coupon Discounts**. **True** subtracts the qualifying share of the applied merchandise coupon before checking the subtotal. **False** checks the subtotal before the coupon. This setting does not change weight or quantity. If some merchandise is excluded, the module allocates the actual coupon discount in proportion to coupon-eligible line value.
- **Shipping Zone**. Restricts the quote to destinations in the selected Zen Cart geo zone.
- **Shipping Cost / Handling Fee**. The quote charges the sum of the two settings. Set both to zero for free shipping.
- **Tax Class / Tax Basis / Sort Order**. Standard shipping module controls for tax and display order.
- **Show amount remaining on shopping cart**. Displays the amount still needed in the qualifying subtotal when the combined shipping price is zero, the subtotal is below its configured minimum, and remaining trigger conditions allow the offer. The amount uses the shopper's currency. A zone-restricted offer needs an eligible delivery address in the shopping-cart context.

### Examples

- **Free shipping on at least 75, up to 10 lb.** Set **Total >=** to `75`, **Weight <=** to `10`, and select **All**. Leave the other ranges blank.
- **Downloads in a mixed cart.** With a 75 minimum and virtual counting off, a 60 physical product and a 20 download give a qualifying subtotal of 60 before coupons.
- **Gift certificates and freight-only products.** Exclude the gift certificate category from the calculations. Put freight-only product IDs in **Blocking product IDs** so a cart containing one cannot use the method.
- **Coupons.** With a 75 minimum, a qualifying subtotal of 80 and a 10 merchandise discount reduce the qualifying subtotal to 70 when coupon deduction is on. If the shopper enters a coupon on the payment page after selecting this method, Zen Cart retains the selection and its applicable shipping tax. Returning to the shipping page recalculates eligibility using the current coupon. A coupon restricted to excluded items contributes no deduction to the qualifying subtotal.

## Troubleshoot

- **The module is installed but no quote appears.** Check that at least one range has a nonzero bound. Check **Any/All**, the zone, blocking IDs, and whether the cart still has qualifying merchandise after exclusions. Zen Cart can handle free shipping through a separate method when the entire cart already qualifies.
- **The zero-cost quote still appears after a coupon.** Check whether a weight or item-count range passed under **Any**. Use **All** if the subtotal range must also pass.
- **There is no message on the cart page.** Enable the message, set a positive subtotal minimum, and check both cost settings. Under **All**, the current cart must already pass its other configured ranges. With a restricted zone, the shopping-cart request needs a known eligible address. The template must display Zen Cart's `shopping_cart` message stack.
- **There are two similar names in Admin.** The stock Free Options module is separate. Review which module is active if shoppers see duplicate choices.

## Remove the module

To keep settings, disable the shipping method in Modules > Shipping and leave the plugin enabled. Disabling the plugin while its shipping method is installed can cause a missing language file message during checkout. To recover, enable the plugin and revisit Modules > Shipping. For full removal, remove the shipping method first, then uninstall in Plugin Manager and delete only the FreeShippingPROOptions plugin directory.

Install and upgrade use Zen Cart's existing configuration table. Both Remove and Plugin Manager uninstall clear the module settings. Uninstall also removes its entry from the installed shipping list. Do not uninstall during an upgrade. The plugin creates no tables and makes no schema changes.

## Change history

### 1.0.5

Keeps the selected shipping method taxable throughout payment, confirmation and order placement when a coupon changes the qualifying subtotal. Includes coupon removal and returning to payment from confirmation. No settings change or shipping module reinstall is required.

### 1.0.4

Keeps coupons visible on the payment and confirmation pages in Zen Cart 2.1.x, including when another shipping method is selected. Preserves shipping tax when a coupon brings the subtotal within the maximum. Zen Cart retains control of final coupon validation. Updates legacy upgrade steps, clarifies amount formats and removes leftover shipping settings on Plugin Manager uninstall. No manual SQL patch or shipping module reinstall required.


### 1.0.3

Moves all runtime files into the versioned plugin directory. Leaves final coupon validation to Zen Cart during checkout_process. On 2.2.3 this lets checkout request confirmation of a revised total if a coupon expires or reaches its limit. Earlier shipping quotes still calculate discounts when enabled. Zen Cart may remove invalid coupons during estimates.

Adds 2.2.0 to the compatibility list and distinguishes the PRO shipping title from the stock option. No SQL changes or reinstall required.

### 1.0.2

Updates the module version, manifest and compatibility notes for Zen Cart 2.1.1 and 2.2.3. Shipping rules and saved settings are unchanged. No SQL patch is needed.

### 1.0.1

Adds stock Zen Cart 2.1.0 compatibility. Unrestricted shipping works without a zone lookup, and restricted shipping uses the equivalent destination check on Zen Cart 2.1.0. Zen Cart 2.2 continues to use its core zone helper.

### 1.0.0

First versioned release. Adds virtual-product eligibility, **Any/All** trigger matching, multiple excluded categories, product and category blockers, and the optional shopping-cart subtotal message. Coupon deductions are allocated to qualifying merchandise when cart lines are excluded. This release also updates module help and guards the storefront observer when settings or language strings are unavailable.

## Support and license

Maintained by Melanie Prough, [PRO-Webs, Inc.](https://pro-webs.net/), based on Zen Cart's Free Options shipping module. Distributed free of charge under the [GNU General Public License version 2](https://github.com/mprough/FREE-Shipping-PRO-Options/blob/main/LICENSE), without warranty. Installation, configuration and customization are not included.

Ask for support in the [Zen Cart support thread](https://www.zen-cart.com/threads/207548) or report bugs through the [PRO-Webs helpdesk](https://prowebsinc.zohodesk.com/portal/en/newticket). Include the module version, Zen Cart and PHP versions, and the cart scenario. Use the helpdesk privately for security reports.

[Zen Cart plugin 3042](https://www.zen-cart.com/downloads.php?do=file&id=3042) | [GitHub repository](https://github.com/mprough/FREE-Shipping-PRO-Options) | [Zen Cart free-shipping documentation](https://docs.zen-cart.com/user/shipping/free_shipping/)
