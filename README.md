# TLDers Website Migration

Hosting migration tools for WordPress: interactive checklists for your visitors, a pre-migration DNS check, and a migration-readiness report for your own site.

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress) **0.3.0 or newer**.
**Requirements:** WordPress 6.5+, PHP 8.0+.

## Features
- **Interactive checklists** for a WordPress site, a cPanel account, email, or any website. Tasks are grouped by phase (before, move, switch over, after), with tips. Visitors' progress is saved in their own browser (nothing is stored on your server), there's a progress bar, and the list has a print-friendly layout.
- **Pre-migration check:** visitors enter a domain and see:
  - its current IP addresses
  - who hosts its DNS, detected from the name servers (Cloudflare, GoDaddy, Namecheap, Route 53, Hostinger, SiteGround and about 20 more)
  - where its email is hosted (Google Workspace, Microsoft 365, Zoho, Proton and more)
  - record TTLs (how long DNS answers are cached) and the SPF record

  It also gives practical advice: lower a long TTL before switching, keep MX records when email is hosted elsewhere, don't forget IPv6 records, add a missing SPF record, and change only the A record when DNS is on Cloudflare.
- **Migration readiness** (admin, **TLDers → Migration**): WordPress, PHP and database versions; database size and largest tables; wp-content and uploads size; active plugins, with notes for those that need care when moving (caching, security, WooCommerce, migration and backup tools); and a recommended migration method based on site size. The scan is limited in time and file count, so it's safe on large sites.

## Shortcodes
| Example | Shows |
|---|---|
| `[tlders_migration_checklist]` | The default checklist (set in settings) |
| `[tlders_migration_checklist type="cpanel"]` | `wordpress`, `cpanel`, `email` or `generic` |
| `[tlders_migration_check]` | The pre-migration DNS check |

Developers can change the checklists with the `tlders_migration_checklists` filter, and the provider detection with `tlders_migration_dns_providers` and `tlders_migration_mail_providers`.

## Free and Pro
Everything above is free and complete. [TLDers Pro](https://tlders.com/) adds:
- **Checklist editor:** add, change and reorder tasks in **TLDers → Migration**, or create your own checklists, without code.
- **"Get migration help" form:** `[tlders_migration_help host="…"]` sends leads to a host's migration team or any email address, and keeps them in a list you can export.
- **Printable readiness report:** open the report as a clean page to print or save as PDF.
- **After-move check:** compare what the old and new servers return for key pages (status, redirects, title, size) before you switch DNS.

**Hooks** (version 0.2.0):
- `tlders_migration_types` filters the checklist types; `tlders_migration_checklists` (already in 0.1.0) filters the tasks.
- `tlders_migration_help_html` fills the `[tlders_migration_help]` shortcode, which outputs nothing without Pro.

## Your data
Settings are removed on uninstall only if you choose to delete data. Checklist progress lives in each visitor's browser. See `uninstall.php`.

## Install
Copy this folder to `wp-content/plugins/tlders-website-migration/` (the folder must be named `tlders-website-migration`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
