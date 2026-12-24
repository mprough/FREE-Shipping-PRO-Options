# Checkout regression tests

Run `php tests/checkout.php` from the repository root. This CLI test exercises the shipping module with stand-ins for the cart and language files. It checks the exact selected method, blocked and virtual carts, an inclusive maximum, coupon state, translation fallback and pre-existing constants. Keep tests out of the install ZIP.

## Storefront checks

Use a disposable store with an offline payment method. In both Responsive Classic and Bootstrap, use an $80 physical product with no product tax, an eligible destination, a $20 fixed discount and no other discounts. Enable Deduct Coupon Discounts. Clear unused ranges. Compare the final confirmation with orders.order_total, orders.order_tax and the coupon line in orders_total.

1. Set Total >= to 50. Enter the coupon on payment, continue to confirmation, go back to payment, then confirm again. Verify the coupon field and discount remain available. Expect $60 with the free method and $65 with a $5 untaxed Flat Rate. Repeat after switching methods.
2. Clear the minimum. Set Total <= to 60, a $10 shipping charge and a 7% shipping tax class. Apply the coupon before requesting the shipping quote. Verify that $80 alone fails the maximum and $60 qualifies. Expect $70.70 including $0.70 tax at both confirmation and order placement. Repeat with a $10 handling fee instead of shipping, and check each tax basis with matching addresses.
3. Replace the fixed coupon with 25%. Compare against Flat Rate with the same $10 charge and tax class. Use the core discount calculation for the comparison. Verify the confirmed and stored amounts match for both methods.
4. On 2.2.3 use Total >= 50, the $10 taxed rate and the fixed coupon. After confirmation, expire the coupon in a separate session. Submit once. Verify no order was placed and the updated confirmation shows $90.70. Confirm again and verify exactly one order. Repeat by exhausting the coupon's usage limit.
5. Test both uninstall orders on a disposable copy. Upgrade with 22 settings in place. Disable and enable, then verify saved values. Uninstall directly in Plugin Manager and check that the plugin settings and shipping entry are gone. Reinstall, remove through Modules > Shipping first and uninstall again. Verify other installed shipping methods remain available.

## Version 1.0.5 results

Reproduced the 1.0.4 issue on Zen Cart 2.2.3 and PHP 8.4. The second confirmation showed $70.00 and the saved order was $70.70.

On disposable MariaDB stores, send the selected shipping method through payment and confirmation, return to payment, continue and submit with money order. With a $75 minimum, $80 merchandise, $20 coupon entered on payment, $10 charge and 7% shipping tax, both confirmations, the return to payment and the stored total were $70.70. With a $60 maximum and the coupon already applied before shipping, removing it on payment gave $90.70 on the revised confirmation and order. All 136 orders included $0.70 tax.

- 2.1.0 and 2.1.1 on PHP 8.0 through 8.6.
- 2.2.0-alpha, 2.2.1, 2.2.2 and 2.2.3 on PHP 8.2 through 8.6.
- Responsive Classic and ZCA Bootstrap 3.8.1 on each combination. Extra PHP checks do not extend core compatibility.

After fresh module installation on PHP 8.2, returning to shipping correctly withdrew the option below the minimum on both templates across all six builds. On 2.2.3, expiring the coupon after confirmation prevented placement and showed $90.70 on both templates. Standard HTTP form submissions only. No live gateway, AJAX confirmation, third-party checkout or full admin UI coverage.
