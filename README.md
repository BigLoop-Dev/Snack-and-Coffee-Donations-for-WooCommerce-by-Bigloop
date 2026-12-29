# Bigloop Coffee & Snack Donations for WooCommerce

Let supporters buy you a coffee or a snack through WooCommerce. By Bigloop.

Donors pick a preset amount or enter their own, can leave a message, and pay through any WooCommerce payment gateway. Recurring donations use WooCommerce Subscriptions when it is active.

## Status

| Step | Scope | State |
| --- | --- | --- |
| 1 | Plugin foundation, settings, donation checkout, order flagging | Done |
| 2 | Customizable form: Gutenberg block, shortcode, Elementor widget | Done |
| 3 | Recurring donations, My Account "Donations" tab, thank-you page, donation email | Done |
| 4 | Testing and WordPress.org release | Tested in a sandbox; WooCommerce Subscriptions flow still needs a live test |

## Requirements

- WordPress 6.4+
- WooCommerce 8.0+
- PHP 7.4+
- Optional: WooCommerce Subscriptions (recurring donations), Elementor (widget)

## Usage

1. Activate WooCommerce and this plugin.
2. Configure amounts in **WooCommerce › Settings › Donations**.
3. Add the **Donation form** block, the Elementor widget, or `[coffee_snack_donation]` to any page.

See `readme.txt` for every shortcode attribute.

## Development

```bash
composer install     # coding standards tools
composer lint        # WordPress coding standards check
composer lint:fix    # auto-fix what can be fixed
```

Every push runs the checks in GitHub Actions and builds an installable zip, available under the workflow run's **Artifacts**.

WordPress.org slug and text domain: `bigloop-coffee-snack-donations-for-woocommerce`. The `translations/` folder keeps the Spanish, Armenian, Japanese, Russian, German, French and Hindi .po files for importing into translate.wordpress.org; it is not shipped in the free zip. Pro ships copies of the .mo and .json files in its `languages/` folder.

Templates can be overridden by copying files from `templates/` to `yourtheme/coffee-snack-donations/`.

## License

GPL-2.0-or-later
