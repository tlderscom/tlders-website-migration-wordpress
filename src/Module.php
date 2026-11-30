<?php
namespace TLDers\Migration;

use TLDers\Core\Features;
use TLDers\Core\Domain;
use TLDers\Core\Module as Base;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	public function slug(): string {
		return 'migration';
	}

	public function name(): string {
		return 'TLDers Website Migration';
	}

	public function version(): string {
		return '0.2.1';
	}

	public function description(): string {
		return __( 'Hosting migration checklists, a pre-migration DNS check and a readiness report.', 'tlders-website-migration' );
	}

	public function shortcodes(): array {
		return array( 'tlders_migration_checklist', 'tlders_migration_check', 'tlders_migration_help' );
	}

	protected function menu_title(): string {
		return __( 'Migration', 'tlders-website-migration' );
	}

	public function free_features(): array {
		return array(
			__( 'Interactive migration checklists (WordPress, cPanel, email, any website)', 'tlders-website-migration' ),
			__( 'Pre-migration DNS check with advice', 'tlders-website-migration' ),
			__( 'Readiness report for this site', 'tlders-website-migration' ),
		);
	}

	public function pro_features(): array {
		return array(
			'migration.editor' => array( 'label' => __( 'Checklist editor', 'tlders-website-migration' ), 'description' => __( 'Add, change and reorder checklist tasks, or create your own checklists, without code.', 'tlders-website-migration' ) ),
			'migration.leads' => array( 'label' => __( '"Get migration help" form', 'tlders-website-migration' ), 'description' => __( 'A lead form routed to a host\'s migration team or any email address: [tlders_migration_help].', 'tlders-website-migration' ) ),
			'migration.report' => array( 'label' => __( 'Printable readiness report', 'tlders-website-migration' ), 'description' => __( 'The readiness report as a printable page you can save as PDF.', 'tlders-website-migration' ) ),
			'migration.aftermove' => array( 'label' => __( 'After-move check', 'tlders-website-migration' ), 'description' => __( 'Compare the old and new server\'s answers for key pages before and after the DNS switch.', 'tlders-website-migration' ) ),
		);
	}

	public function settings_fields(): array {
		return array(
			'default_type' => array( 'type' => 'select', 'label' => __( 'Default checklist', 'tlders-website-migration' ), 'default' => 'wordpress', 'options' => Checklists::types() ),
			'rate_limit'   => array( 'type' => 'number', 'label' => __( 'DNS checks per visitor per minute', 'tlders-website-migration' ), 'default' => 10, 'min' => 1 ),
		);
	}

	protected function hooks(): void {
		add_action( 'admin_post_tlders_migration_rescan', array( $this, 'rescan' ) );
	}

	public function init(): void {
		add_shortcode( 'tlders_migration_checklist', array( $this, 'shortcode_checklist' ) );
		add_shortcode( 'tlders_migration_check', array( $this, 'shortcode_check' ) );
		// "Get migration help" form: a TLDers Pro feature. Without Pro it outputs nothing.
		add_shortcode( 'tlders_migration_help', static fn( $atts ) => (string) apply_filters( 'tlders_migration_help_html', '', (array) $atts ) );
	}

	public function register_routes(): void {
		$this->public_route( '/migration/check', array( $this, 'rest_check' ), array( 'domain' => array( 'required' => true, 'type' => 'string' ) ) );
	}

	public function rest_check( WP_REST_Request $request ) {
		$domain = Domain::normalize( (string) $request['domain'], true );
		return is_wp_error( $domain ) ? $domain : Preflight::check( $domain );
	}

	/* --------------------------------------------------------- Front end */

	public function shortcode_checklist( $atts ): string {
		$atts  = shortcode_atts( array( 'type' => '', 'title' => '' ), $atts, 'tlders_migration_checklist' );
		$type  = array_key_exists( $atts['type'], Checklists::types() ) ? $atts['type'] : (string) $this->setting( 'default_type' );
		$list  = Checklists::get( $type );
		$total = array_sum( array_map( 'count', $list ) );
		$this->enqueue_assets();

		$html  = '<div class="tlders-tool tlders-mig" data-list="' . esc_attr( $type ) . '">';
		$html .= '<div class="tlders-mig__head"><h2 class="tlders-mig__title">' . esc_html( $atts['title'] ?: sprintf( /* translators: %s checklist type */ __( 'Migration checklist: %s', 'tlders-website-migration' ), Checklists::types()[ $type ] ) ) . '</h2>';
		/* translators: 1: number of tasks done, 2: total */
		$count = str_replace( '{{done}}', '<span class="tlders-mig__done">0</span>', esc_html( sprintf( __( '%1$s of %2$d done', 'tlders-website-migration' ), '{{done}}', $total ) ) );
		$html .= '<p class="tlders-mig__progress"><progress max="' . (int) $total . '" value="0"></progress> <span class="tlders-mig__count">' . $count . '</span></p>';
		$html .= '<p class="tlders-mig__actions"><button type="button" class="tlders-mig__print">' . esc_html__( 'Print', 'tlders-website-migration' ) . '</button> <button type="button" class="tlders-mig__reset">' . esc_html__( 'Start over', 'tlders-website-migration' ) . '</button></p></div>';
		foreach ( $list as $phase => $items ) {
			$html .= '<fieldset class="tlders-mig__phase"><legend>' . esc_html( $phase ) . '</legend><ul>';
			foreach ( $items as $id => [ $task, $tip ] ) {
				$html .= '<li><label><input type="checkbox" value="' . esc_attr( $id ) . '"> <span class="tlders-mig__task">' . esc_html( $task ) . '</span></label>' . ( $tip ? '<p class="tlders-mig__tip">' . esc_html( $tip ) . '</p>' : '' ) . '</li>';
			}
			$html .= '</ul></fieldset>';
		}
		return $html . '</div>';
	}

	public function shortcode_check(): string {
		$this->enqueue_assets();
		$field = '<label class="screen-reader-text" for="tlders-mig-domain">' . esc_html__( 'Domain name', 'tlders-website-migration' ) . '</label><input type="text" id="tlders-mig-domain" name="domain" placeholder="example.com" required spellcheck="false">';
		return $this->tool_markup( 'tlders-mig-check', $field, __( 'Check before migrating', 'tlders-website-migration' ) );
	}

	/* ---------------------------------------------------- Readiness report */

	/** Directory size with file-count and time limits so huge sites cannot stall the admin. */
	public static function dir_size( string $dir, int $max_files = 300000, float $max_seconds = 8.0 ): array {
		$bytes = 0;
		$files = 0;
		$start = microtime( true );
		$done  = true;
		if ( ! is_dir( $dir ) ) {
			return array( 'bytes' => 0, 'files' => 0, 'complete' => true );
		}
		try {
			$it = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD );
			foreach ( $it as $file ) {
				if ( $file->isFile() && ! $file->isLink() ) {
					$bytes += $file->getSize();
					++$files;
				}
				if ( $files >= $max_files || microtime( true ) - $start > $max_seconds ) {
					$done = false;
					break;
				}
			}
		} catch ( \Throwable $e ) {
			$done = false;
		}
		return array( 'bytes' => $bytes, 'files' => $files, 'complete' => $done );
	}

	public function readiness( bool $fresh = false ): array {
		$cached = get_transient( 'tlders_migration_report' );
		if ( ! $fresh && is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$db_size = null;
		$tables  = array();
		$rows    = $wpdb->get_results( $wpdb->prepare( 'SELECT table_name AS t, (data_length + index_length) AS s FROM information_schema.TABLES WHERE table_schema = %s ORDER BY s DESC', DB_NAME ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $rows ) {
			$db_size = (int) array_sum( array_map( static fn( $r ) => (int) $r->s, $rows ) );
			$tables  = array_map( static fn( $r ) => array( $r->t, (int) $r->s ), array_slice( $rows, 0, 5 ) );
		}
		$uploads = wp_upload_dir();
		$content = self::dir_size( WP_CONTENT_DIR );
		$up      = self::dir_size( (string) $uploads['basedir'] );

		$active  = (array) get_option( 'active_plugins', array() );
		$watch   = array(
			'wp-rocket'                 => __( 'clear and rebuild its cache after moving', 'tlders-website-migration' ),
			'w3-total-cache'            => __( 'disable it during the move; it writes server-specific config', 'tlders-website-migration' ),
			'litespeed-cache'           => __( 'only works fully on LiteSpeed servers', 'tlders-website-migration' ),
			'wp-super-cache'            => __( 'delete its cache folder after moving', 'tlders-website-migration' ),
			'wordfence'                 => __( 'its firewall file (.user.ini) contains old server paths', 'tlders-website-migration' ),
			'really-simple-ssl'         => __( 'make sure SSL works on the new host before the switch', 'tlders-website-migration' ),
			'woocommerce'               => __( 'pause orders during the move so none are lost', 'tlders-website-migration' ),
			'duplicator'                => __( 'can package the whole site for the move', 'tlders-website-migration' ),
			'all-in-one-wp-migration'   => __( 'can export and import the whole site', 'tlders-website-migration' ),
			'updraftplus'               => __( 'can restore a backup on the new host', 'tlders-website-migration' ),
		);
		$notes = array();
		foreach ( $active as $plugin ) {
			$slug = dirname( (string) $plugin );
			if ( isset( $watch[ $slug ] ) ) {
				$notes[ $slug ] = $watch[ $slug ];
			}
		}

		$total = ( $db_size ?? 0 ) + $content['bytes'];
		if ( $total < 500 * MB_IN_BYTES ) {
			$method = __( 'Small site: a migration plugin (Duplicator, All-in-One WP Migration) or your new host\'s free migration will move it in minutes.', 'tlders-website-migration' );
		} elseif ( $total < 5 * GB_IN_BYTES ) {
			$method = __( 'Medium site: use a migration plugin with chunked uploads, or ask your new host to migrate it for you.', 'tlders-website-migration' );
		} else {
			$method = __( 'Large site: move files with rsync/SFTP and the database with a command-line dump, or use the host\'s assisted migration.', 'tlders-website-migration' );
		}

		$report = array(
			'generated'  => time(),
			'wp'         => get_bloginfo( 'version' ),
			'php'        => PHP_VERSION,
			'db'         => method_exists( $wpdb, 'db_server_info' ) ? (string) $wpdb->db_server_info() : '',
			'db_size'    => $db_size,
			'tables'     => $tables,
			'content'    => $content,
			'uploads'    => $up,
			'plugins'    => count( $active ),
			'multisite'  => is_multisite(),
			'object_cache' => wp_using_ext_object_cache(),
			'notes'      => $notes,
			'method'     => $method,
		);
		set_transient( 'tlders_migration_report', $report, HOUR_IN_SECONDS );
		return $report;
	}

	public function rescan(): void {
		check_admin_referer( 'tlders_migration_rescan' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tlders-website-migration' ) );
		}
		$this->readiness( true );
		wp_safe_redirect( admin_url( 'admin.php?page=' . $this->page_slug() ) );
		exit;
	}

	protected function render_settings_extra(): void {
		$r    = $this->readiness();
		$size = static fn( array $s ) => size_format( $s['bytes'], 1 ) . ' · ' . sprintf( /* translators: %s number */ _n( '%s file', '%s files', $s['files'], 'tlders-website-migration' ), number_format_i18n( $s['files'] ) ) . ( $s['complete'] ? '' : ' ' . __( '(partial count, scan limit reached)', 'tlders-website-migration' ) );

		echo '<h2>' . esc_html__( 'Migration readiness of this site', 'tlders-website-migration' ) . '</h2><table class="widefat striped" style="max-width:820px"><tbody>';
		$rows = array(
			__( 'WordPress', 'tlders-website-migration' )      => $r['wp'] . ( $r['multisite'] ? ' (' . __( 'multisite', 'tlders-website-migration' ) . ')' : '' ),
			__( 'PHP', 'tlders-website-migration' )            => $r['php'],
			__( 'Database server', 'tlders-website-migration' ) => $r['db'] ?: '—',
			__( 'Database size', 'tlders-website-migration' )  => null === $r['db_size'] ? __( 'Not available on this database engine', 'tlders-website-migration' ) : size_format( $r['db_size'], 1 ),
			__( 'Largest tables', 'tlders-website-migration' ) => implode( ', ', array_map( static fn( $t ) => $t[0] . ' (' . size_format( $t[1], 1 ) . ')', $r['tables'] ) ) ?: '—',
			__( 'wp-content', 'tlders-website-migration' )     => $size( $r['content'] ),
			__( 'Uploads', 'tlders-website-migration' )        => $size( $r['uploads'] ),
			__( 'Active plugins', 'tlders-website-migration' ) => (string) $r['plugins'],
			__( 'Persistent object cache', 'tlders-website-migration' ) => $r['object_cache'] ? __( 'Yes: make sure the new host offers Redis/Memcached too', 'tlders-website-migration' ) : __( 'No', 'tlders-website-migration' ),
			__( 'Recommended method', 'tlders-website-migration' ) => $r['method'],
		);
		foreach ( $rows as $label => $value ) {
			printf( '<tr><th style="width:30%%">%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( (string) $value ) );
		}
		echo '</tbody></table>';
		if ( $r['notes'] ) {
			echo '<h3>' . esc_html__( 'Plugins to keep in mind', 'tlders-website-migration' ) . '</h3><ul style="list-style:disc;padding-left:1.5em">';
			foreach ( $r['notes'] as $slug => $note ) {
				echo '<li><strong>' . esc_html( $slug ) . '</strong>: ' . esc_html( $note ) . '</li>';
			}
			echo '</ul>';
		}
		printf(
			'<form method="post" action="%s"><input type="hidden" name="action" value="tlders_migration_rescan">%s<p>%s <small>%s</small></p></form>',
			esc_url( admin_url( 'admin-post.php' ) ),
			wp_nonce_field( 'tlders_migration_rescan', '_wpnonce', true, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by WordPress core.
			get_submit_button( __( 'Scan again', 'tlders-website-migration' ), 'secondary', 'submit', false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by WordPress core.
			/* translators: %s time ago */
			esc_html( sprintf( __( 'Last scanned %s ago.', 'tlders-website-migration' ), human_time_diff( (int) $r['generated'] ) ) )
		);

		/** TLDers Pro adds its tools for this plugin here. */
		do_action( 'tlders_migration_settings_extra', $this );
		foreach ( array_keys( $this->pro_features() ) as $id ) {
			if ( ! Features::can_use( $id ) ) {
				echo Features::locked( $id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in locked().
			}
		}
	}
}
