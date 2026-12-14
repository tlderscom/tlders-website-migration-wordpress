=== TLDers Website Migration ===
Contributors: tlders
Tags: migration, hosting, checklist, dns, move website
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Requires Plugins: tlders-core
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hosting migration tools: interactive checklists, a pre-migration DNS check with advice, and a migration-readiness report for your own site.

== Description ==

* interactive checklists for WordPress sites, cPanel accounts, email and any website, with progress saved in the visitor's browser: [tlders_migration_checklist type="wordpress"]
* pre-migration DNS check: IP addresses, DNS and email providers, TTL, SPF and IPv6, with advice: [tlders_migration_check]
* readiness report for this site in TLDers → Migration: database and file sizes, largest tables, plugins to watch and a recommended method

= TLDers Pro =

Everything above is free and complete. The optional TLDers Pro add-on adds:
* a checklist editor: add, change and reorder tasks, or create your own checklists
* a "Get migration help" lead form, routed to a host's migration team or any email address: [tlders_migration_help]
* the readiness report as a printable page you can save as PDF
* an after-move check comparing the old and new server's answers for key pages

= Your data =

Deleting the plugin keeps its settings unless you tick **Delete a TLDers plugin's data when the plugin is deleted** on the TLDers dashboard first. Checklist progress is stored only in the visitor's browser.

= External services =

The DNS check sends the domain a visitor enters to Google Public DNS over HTTPS (https://dns.google/resolve) to read its public DNS records. Nothing else is sent. Google privacy policy: https://policies.google.com/privacy

== Changelog ==

= 0.2.2 =
* Filter and escape output (WordPress.org plugin review).
* Requires TLDers Core 0.4.0.

= 0.2.1 =
* Tested with WordPress 7.1. Code fixes found by Plugin Check.

= 0.2.0 =
* Free vs Pro: Pro feature declarations and hooks for TLDers Pro.
* Requires TLDers Core 0.3.0.

= 0.1.0 =
* First release.
