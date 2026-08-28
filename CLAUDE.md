# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

D-Coupons is a WordPress/WooCommerce plugin (PHP) for bulk coupon/voucher creation and management. It adds admin pages under the WooCommerce menu for creating, updating, exporting, and viewing history of coupons. All UI is Vietnamese. Version 1.2.0, requires WordPress 5.0+, WooCommerce 5.0+, PHP 7.4+.

## Development Environment

This is a WordPress plugin — no build step, no package manager, no test framework. Development means editing PHP/JS/CSS files and testing on a WordPress instance with WooCommerce active.

To test: copy or symlink the `d-coupons/` folder into a WordPress installation's `wp-content/plugins/` directory and activate.

## Architecture

**Entry point:** `d-coupons.php` — singleton `DCoupons_Plugin`, checks WooCommerce dependency, loads all includes, creates `wp_dcoupons_history` table on activation. Declares HPOS compatibility.

**Four singleton classes** (all under `includes/`):

| Class | File | Responsibility |
|-------|------|---------------|
| `DCoupons_Core` | `class-dcoupons-core.php` | Business logic: `create_bulk_coupons()`, `update_existing_coupons()`, `export_to_csv()`, dashboard widget, WooCommerce coupon list columns/bulk actions |
| `DCoupons_Admin` | `class-dcoupons-admin.php` | Registers 4 WooCommerce submenu pages, enqueues assets, handles form submissions, queries history |
| `DCoupons_Ajax` | `class-dcoupons-ajax.php` | Two AJAX endpoints: `dcoupons_check_product`, `dcoupons_preview_format` |
| `DCoupons_Export` | `class-dcoupons-export.php` | Advanced export: filter coupons by date (usage or creation), batch, prefix, status; AJAX preview; stream CSV download via `php://output` |

**Shared helpers:** `includes/functions.php` — `dcoupons_generate_random_string()`, `dcoupons_format_currency()`, `dcoupons_get_coupon_status_text()`, `dcoupons_get_batch_stats()`, etc.

**Templates:** `templates/` — PHP templates included by Admin class. Each admin page has its own template (`admin-main.php`, `admin-update.php`, `admin-export.php`, `admin-history.php`, `dashboard-widget.php`).

**Frontend assets:** `assets/css/admin.css` and `assets/js/admin.js` — loaded only on D-Coupons admin pages.

## Key Data Model

Coupons use WooCommerce's `shop_coupon` post type. D-Coupons adds three post meta keys:
- `_dcoupons_created` — timestamp when created by this plugin
- `_dcoupons_batch` — batch ID (format: `YYYY-MM-DD_HH-MM-SS`)
- `_dcoupons_config_index` — which config group in the batch
- `_dcoupons_exclusive_product_id` — (optional) product ID this coupon is exclusive to; when set, `DCoupons_Core::validate_exclusive_product()` (hooked on `woocommerce_coupon_is_valid`) rejects the coupon unless every cart/order line is that product (variations resolve to their parent)

Custom table `{prefix}_dcoupons_history` stores batch creation history (batch_id, coupon_count, configs JSON, created_by, created_at).

## Extensibility

Two WordPress filters:
- `dcoupons_max_coupons_per_batch` — max coupons per batch (default: 1000)
- `dcoupons_rate_limit_interval` — seconds between batch creations (default: 30)

## Conventions

- All user-facing strings are in Vietnamese
- Text domain: `d-coupons`
- Currency formatting: VND with `dcoupons_format_currency()` (e.g., `100.000 d`)
- CSV files include UTF-8 BOM for Excel Vietnamese support
- AJAX nonce: `dcoupons_ajax`, localized as `dcoupons_ajax.nonce`
- All admin capability checks use `manage_woocommerce`
- Export page supports dual date filtering: by coupon usage date (queries `wc_orders`/`woocommerce_order_items` with HPOS fallback) or by creation date (`post_date`)
