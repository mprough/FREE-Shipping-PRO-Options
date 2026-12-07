# FREE Shipping PRO Options for Zen Cart

Offer a shipping method based on qualifying merchandise subtotal, weight, or quantity. The method also respects the configured shipping zone.

Upload the `includes` directory to your store. For an existing install, open **Modules > Shipping** in Admin to add the new settings. Reload Admin after the first visit so Zen Cart can load the new values. Existing settings are kept.

| Setting | Behavior |
| --- | --- |
| Count virtual products toward free shipping | Defaults to True. Set to False to exclude virtual lines from every trigger in mixed carts. Virtual-only carts receive no quote from this module. |
| Match configured triggers | **Any** is the default. **All** requires every configured range to pass. Blank and zero bounds are inactive. |
| Additional excluded category IDs | Comma-separated categories. Products in those categories and their subcategories are excluded from all triggers. The original single-category exclusion can be used alongside this list. |
| Blocking product IDs / Blocking category IDs | Comma-separated IDs. Any matching cart line hides the entire method, including products in subcategories of a blocked category. |
| Show amount remaining on shopping cart | Off by default. Shows the remaining qualifying subtotal when the method costs zero, the subtotal is below its minimum, and meeting that minimum would satisfy the configured triggers at the current cart weight and item count. A restricted zone needs a known, eligible delivery address. |
| Deduct coupon discounts | When enabled, uses Zen Cart's merchandise discount. If the cart contains excluded lines, it prorates the actual discount by the merchandise value eligible for the coupon. A coupon limited to excluded items contributes zero toward the qualifying subtotal deduction. |

For example, set a subtotal minimum of 75, a weight maximum of 10, and match **All** to require both conditions. If you exclude virtual products, a cart with 60 in physical merchandise and a 20 download has a qualifying subtotal of 60 before coupons.
