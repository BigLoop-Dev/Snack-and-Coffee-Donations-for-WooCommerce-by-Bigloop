=== Bigloop Coffee & Snack Donations for WooCommerce ===
Contributors: bigloopdev
Donate link: https://bigloop.dev/buy-us-coffee
Tags: donations, woocommerce, tip jar, recurring donations, fundraising
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let supporters buy you a coffee or a snack through WooCommerce, with preset or custom amounts, recurring donations and a Donations tab.

== Description ==

Bigloop Coffee & Snack Donations turns your WooCommerce store into a tip jar. Visitors pick a preset amount or type their own, leave a message, and pay with any payment method you already accept. No extra payment account, no platform fees on top of your gateway, and every donation is a normal WooCommerce order you own.

= Donation form =

* Preset amounts you choose, plus an optional custom amount button with your own text
* Minimum and maximum limits for custom amounts
* Optional donor message, shown on the thank-you page, in the order and in the email
* Design options: accent, button text, text and background colors, button style (filled, outline, soft), shape (rounded, pill, square) and size
* A live preview in the settings, so you see your changes before you save
* The Donate button updates as donors choose, e.g. "Donate $5 per month"
* Add it with the **Donation form** block, the **Elementor** widget or the `[coffee_snack_donation]` shortcode. Each one can override the global design and text.

= Recurring donations =

With [WooCommerce Subscriptions](https://woocommerce.com/products/woocommerce-subscriptions/) active, donors can choose One-time, Monthly or Yearly. Recurring donations are regular subscriptions, so donors can manage or cancel them from their account. Without WooCommerce Subscriptions, the form simply takes one-time donations.

= My Account =

A Donations tab shows each donor their total given, active recurring donations and full donation history. Donations can be hidden from the regular Orders tab, so they don't mix with purchases.

= After the donation =

* A friendly thank-you card on the order received page, with the donor's message
* Optional confetti when the thank-you page opens
* A dedicated, designed donation receipt email that replaces the regular order emails for donations. You can edit it in WooCommerce › Settings › Emails, and override its template in your theme.
* Paid donations are marked Completed automatically
* Donations are marked in the admin order list, with a Donations filter

= Compatibility =

Works with the block and classic checkout, block and classic themes, and High-Performance Order Storage (HPOS). Fully translatable through translate.wordpress.org, with a WPML and Polylang configuration file included.

= Pro add-on =

[Coffee & Snack Donations Pro](https://bigloop.dev/donations-pro) is an optional, separate add-on. It adds animated illustrations that change with the amount (steaming coffee, a bitten bagel, donut, burger, pizza and a red sports car for the big ones), your own amount ranges, and your own GIFs or images. It also adds donation analytics, which show how many people add a donation to the cart and how far they get, and follow-up emails for people who typed their email at checkout but didn't finish. Everything described above is free and stays free.

== Installation ==

1. Install and activate WooCommerce.
2. In WordPress, go to Plugins › Add New, search for "Bigloop Coffee & Snack Donations" and click Install, then Activate.
3. Go to WooCommerce › Settings › Donations to set your amounts, design and messages.
4. Add the Donation form block, the Elementor widget, or `[coffee_snack_donation]` to any page.
5. Optional: activate WooCommerce Subscriptions to accept monthly and yearly donations.

== Frequently Asked Questions ==

= Does it need WooCommerce Subscriptions? =

No. One-time donations work with WooCommerce alone. WooCommerce Subscriptions is only needed for monthly and yearly donations.

= Which payment methods work? =

Any payment method enabled in WooCommerce. Recurring donations need a payment method that supports WooCommerce Subscriptions.

= Can I use different amounts on different pages? =

Yes. Each block or widget has its own preset amounts, and the shortcode accepts `amounts="3,5,10"`.

= What shortcode attributes are available? =

`title`, `description`, `amounts`, `default_amount`, `custom_label`, `button_label`, `message_label`, `show_message` (yes/no), `show_recurring` (yes/no), `icon` (coffee, snack, heart, none), `accent_color`, `accent_text_color`, `text_color`, `background_color`, `button_style` (filled, outline, soft), `button_shape` (rounded, pill, square) and `button_size` (small, medium, large).

Example: `[coffee_snack_donation title="Fuel my work" amounts="3,5,10" custom_label="Other" accent_color="#e63946" button_shape="pill"]`

= Can I change the templates? =

Copy any file from the plugin's `templates` folder to `yourtheme/coffee-snack-donations/` and edit it there.

= Are donations taxed? =

The hidden donation products are set to "not taxable" by default. You can change their tax status from the product edit screen linked in the settings.

= Will the donation product show up in my shop? =

No. The plugin creates hidden donation products that are kept out of the shop and search, and can't be added to the cart directly.

= Does the plugin send data anywhere? =

No. The plugin does not contact any external service and does not track visitors. Donations, including the donor's optional message, are stored in your own WooCommerce orders like any other order data.

= What happens when I delete the plugin? =

Its settings and hidden donation products are removed. Your donation orders stay in WooCommerce, because they are part of your sales records.

== Screenshots ==

1. The donation form with preset amounts, a custom amount button and a donor message.
2. Settings in WooCommerce › Settings › Donations, with a live preview.
3. Form design options: colors, icon, button style, shape and size.
4. The thank-you page with the donor's message and confetti.
5. The Donations tab in My Account, with the total given and donation history.
6. The donation receipt email.

== Changelog ==

= 0.1.1 =
* The settings now show what the separate Pro add-on offers, with previews of donation analytics and follow-up emails.
* Fixed a PHP warning on the thank-you page.

= 0.1.0 =
* First release: preset and custom amounts, donor message, Donation form block, Elementor widget and shortcode, recurring donations with WooCommerce Subscriptions, My Account Donations tab, thank-you card with confetti, donation receipt email, HPOS and block checkout support, ready for translation.
