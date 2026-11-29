<?php
/**
 * Plugin Name:       TLDers Website Migration
 * Plugin URI:        https://tlders.com/
 * Description:       Hosting migration tools: interactive checklists, a pre-migration DNS check and a migration-readiness report for your own site. Shortcodes: [tlders_migration_checklist] [tlders_migration_check] [tlders_migration_help] (Pro)
 * Version:           0.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-website-migration
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'tlders_core_loaded',
	static function (): void {
		if ( version_compare( TLDERS_CORE_VERSION, '0.3.0', '<' ) ) {
			add_action( 'admin_notices', static fn() => print '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Website Migration needs TLDers Core 0.3.0 or newer. Please update TLDers Core.', 'tlders-website-migration' ) . '</p></div>' );
			return;
		}
		require_once __DIR__ . '/src/Checklists.php';
		require_once __DIR__ . '/src/Preflight.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\Migration\Module( __FILE__ ) )->boot();
	}
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Website Migration requires the TLDers Core plugin.', 'tlders-website-migration' ) . '</p></div>';
		}
	}
);
