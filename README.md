# WooCommerce Speed Tweaks

Dequeue heavy WooCommerce assets **where they aren't needed** to improve front-end performance. All toggles are optional and conservative.

## Features
- **Disable cart fragments** outside cart/checkout (reduces extra AJAX and JS on content pages)
- **Dequeue Select2** (selectWoo) on non-checkout pages
- **Disable password strength meter** on non-checkout/account pages
- **Dequeue WooCommerce Blocks styles** on non-WC pages

> ⚠️ Note: Disabling cart fragments may stop header cart counters from auto-updating on some themes — keep it enabled if your theme needs it.

## Installation
1. Upload to `wp-content/plugins/` or install via **Plugins → Add New → Upload Plugin**.
2. Activate **WooCommerce Speed Tweaks**.
3. Go to **WooCommerce → Speed Tweaks** and toggle features.

## Requirements
- WordPress 6.0+
- WooCommerce 6.0+
- PHP 7.4+

## Changelog
- 1.0.0 — Initial release
