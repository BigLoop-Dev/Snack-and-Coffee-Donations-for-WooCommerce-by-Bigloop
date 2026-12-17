=== Coffee & Snack Donations for WooCommerce ===
Contributors: bigloop
Donate link: https://bigloop.dev/buy-us-coffee
Tags: donation, donations, woocommerce, tip jar, recurring donations
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let supporters buy you a coffee or a snack through WooCommerce, with preset or custom amounts, recurring donations and a Donations tab.

== Description ==

Coffee & Snack Donations turns your WooCommerce store into a tip jar. Visitors pick a preset amount or type their own, leave a message, and pay with any payment method you already accept.

**Donation form**

* Preset amounts you choose, plus an optional custom amount button with your own text
* Optional donor message, shown on the thank-you page, in the order and in the email
* Design options: accent, button text, text and background colors, button style (filled, outline, soft), shape (rounded, pill, square) and size
* The Donate button updates live, e.g. "Donate $5 per month"
* Add it with the **Donation form** block, the **Elementor** widget or the `[coffee_snack_donation]` shortcode. Each one can override the global design and text.

**Recurring donations**

With WooCommerce Subscriptions active, donors can choose One-time, Monthly or Yearly. Recurring donations are regular subscriptions, so donors can manage or cancel them from their account.

**My Account**

A Donations tab shows each donor their total given, active recurring donations and full donation history. Donations can be hidden from the regular Orders tab.

**After the donation**

* A friendly thank-you card on the order received page
* A dedicated, designed donation receipt email that replaces the regular order emails for donations. You can edit it in WooCommerce › Settings › Emails, and override its template in your theme.
* Paid donations are marked Completed automatically
* Donations are marked in the admin order list, with a Donations filter

Works with the block and classic checkout, block and classic themes, and High-Performance Order Storage.

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate this plugin.
3. Go to WooCommerce › Settings › Donations to set your amounts, design and messages.
4. Add the Donation form block, the Elementor widget, or `[coffee_snack_donation]` to any page.
5. Optional: activate WooCommerce Subscriptions to accept monthly and yearly donations.

== Frequently Asked Questions ==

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

== Screenshots ==

1. The donation form with preset and custom amounts.
2. Design options in WooCommerce › Settings › Donations.
3. The Donations tab in My Account.
4. The donation receipt email.

== Changelog ==

= 0.1.0 =
* First release.
