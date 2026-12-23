# Checkout regression tests

Run `php tests/checkout.php` from the repository root. This CLI test exercises the shipping module with stand-ins for the cart and language files. It checks the exact selected method, blocked and virtual carts, an inclusive maximum, coupon state, translation fallback and pre-existing constants. Keep tests out of the install ZIP.

## Storefront checks

Use a disposable store with an offline payment method. In both Responsive Classic and Bootstrap, use an $80 physical product with no product tax, an eligible destination, a $20 fixed discount and no other discounts. Enable Deduct Coupon Discounts. Clear unused ranges. Compare the final confirmation with orders.order_total, orders.order_tax and the coupon line in orders_total.

1. Set Total >= to 50. Enter the coupon on payment, continue to confirmation, go back to payment, then confirm again. Verify the coupon field and discount remain available. Expect $60 with the free method and $65 with a $5 untaxed Flat Rate. Repeat after switching methods.
2. Clear the minimum. Set Total <= to 60, a $10 shipping charge and a 7% shipping tax class. Apply the coupon before requesting the shipping quote. Verify that $80 alone fails the maximum and $60 qualifies. Expect $70.70 including $0.70 tax at both confirmation and order placement. Repeat with a $10 handling fee instead of shipping, and check each tax basis with matching addresses.
3. Replace the fixed coupon with 25%. Compare against Flat Rate with the same $10 charge and tax class. Use the core discount calculation for the comparison. Verify the confirmed and stored amounts match for both methods.
4. On 2.2.3 use Total >= 50, the $10 taxed rate and the fixed coupon. After confirmation, expire the coupon in a separate session. Submit once. Verify no order was placed and the updated confirmation shows $90.70. Confirm again and verify exactly one order. Repeat by exhausting the coupon's usage limit.
5. Test both uninstall orders on a disposable copy. Upgrade with 22 settings in place. Disable and enable, then verify saved values. Uninstall directly in Plugin Manager and check that the plugin settings and shipping entry are gone. Reinstall, remove through Modules > Shipping first and uninstall again. Verify other installed shipping methods remain available.
