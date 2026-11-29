<?php
namespace TLDers\Migration;

defined( 'ABSPATH' ) || exit;

/**
 * Migration checklists. Filter "tlders_migration_checklists" to add or change them.
 */
final class Checklists {

	public static function types(): array {
		return apply_filters(
			'tlders_migration_types',
			array(
				'wordpress' => __( 'WordPress site', 'tlders-website-migration' ),
				'cpanel'    => __( 'cPanel / shared hosting account', 'tlders-website-migration' ),
				'email'     => __( 'Email', 'tlders-website-migration' ),
				'generic'   => __( 'Any website', 'tlders-website-migration' ),
			)
		);
	}

	/** @return array<string, array<string, array{0:string,1:string}>> phase title => id => [ task, tip ] */
	public static function get( string $type ): array {
		$before = __( 'Before you move', 'tlders-website-migration' );
		$move   = __( 'Move the site', 'tlders-website-migration' );
		$switch = __( 'Switch over', 'tlders-website-migration' );
		$after  = __( 'After the move', 'tlders-website-migration' );

		$lists = array(
			'wordpress' => array(
				$before => array(
					'wp-backup'    => array( __( 'Take a full backup of files and database', 'tlders-website-migration' ), __( 'Keep a copy off the old server, e.g. on your computer or cloud storage.', 'tlders-website-migration' ) ),
					'wp-ttl'       => array( __( 'Lower the DNS TTL to 300 seconds', 'tlders-website-migration' ), __( 'Do this 24–48 hours before switching so the change spreads in minutes, not hours.', 'tlders-website-migration' ) ),
					'wp-versions'  => array( __( 'Check PHP and database versions on the new host', 'tlders-website-migration' ), __( 'Match or exceed what your plugins need.', 'tlders-website-migration' ) ),
					'wp-email'     => array( __( 'Note where your email is hosted', 'tlders-website-migration' ), __( 'If email is on the old host, plan its move separately so no mail is lost.', 'tlders-website-migration' ) ),
					'wp-freeze'    => array( __( 'Pause content changes and orders', 'tlders-website-migration' ), __( 'Anything added after the backup will not be copied.', 'tlders-website-migration' ) ),
				),
				$move   => array(
					'wp-copy'      => array( __( 'Copy files and import the database', 'tlders-website-migration' ), __( 'A migration plugin (Duplicator, All-in-One WP Migration…) or your new host\'s free migration service does both.', 'tlders-website-migration' ) ),
					'wp-config'    => array( __( 'Update wp-config.php database details', 'tlders-website-migration' ), '' ),
					'wp-urls'      => array( __( 'Search and replace old URLs if the domain changes', 'tlders-website-migration' ), __( 'Use a serialisation-safe tool, never a plain text replace on the SQL file.', 'tlders-website-migration' ) ),
					'wp-hosts'     => array( __( 'Preview the new site with your hosts file or a temporary URL', 'tlders-website-migration' ), __( 'Test logins, forms and checkout before anyone else sees it.', 'tlders-website-migration' ) ),
				),
				$switch => array(
					'wp-dns'       => array( __( 'Point DNS (A/AAAA records or name servers) to the new host', 'tlders-website-migration' ), '' ),
					'wp-ssl'       => array( __( 'Issue the SSL certificate on the new host', 'tlders-website-migration' ), __( 'Many hosts can only issue it after DNS points to them.', 'tlders-website-migration' ) ),
				),
				$after  => array(
					'wp-permalinks' => array( __( 'Re-save permalinks and clear all caches', 'tlders-website-migration' ), '' ),
					'wp-cron'       => array( __( 'Check scheduled tasks, emails and backups work', 'tlders-website-migration' ), __( 'Send a test email from a contact form.', 'tlders-website-migration' ) ),
					'wp-search'     => array( __( 'Check Search Console and analytics for errors', 'tlders-website-migration' ), '' ),
					'wp-ttl-back'   => array( __( 'Raise the DNS TTL again after a few days', 'tlders-website-migration' ), '' ),
					'wp-cancel'     => array( __( 'Cancel the old hosting only after a week without issues', 'tlders-website-migration' ), __( 'Download a final backup first.', 'tlders-website-migration' ) ),
				),
			),
			'cpanel'    => array(
				$before => array(
					'cp-backup'    => array( __( 'Generate a full cPanel backup', 'tlders-website-migration' ), __( 'cPanel → Backup → Download a full account backup.', 'tlders-website-migration' ) ),
					'cp-ttl'       => array( __( 'Lower the DNS TTL to 300 seconds', 'tlders-website-migration' ), '' ),
					'cp-inventory' => array( __( 'List domains, subdomains, databases, cron jobs and email accounts', 'tlders-website-migration' ), '' ),
				),
				$move   => array(
					'cp-restore'   => array( __( 'Restore the backup on the new server (or ask the new host to)', 'tlders-website-migration' ), __( 'Most cPanel hosts transfer accounts for free.', 'tlders-website-migration' ) ),
					'cp-php'       => array( __( 'Match PHP version and extensions', 'tlders-website-migration' ), '' ),
					'cp-cron'      => array( __( 'Re-create cron jobs and check their paths', 'tlders-website-migration' ), '' ),
				),
				$switch => array(
					'cp-dns'       => array( __( 'Update name servers or A/MX records', 'tlders-website-migration' ), '' ),
					'cp-ssl'       => array( __( 'Run AutoSSL / issue certificates', 'tlders-website-migration' ), '' ),
				),
				$after  => array(
					'cp-mail'      => array( __( 'Test sending and receiving email on every account', 'tlders-website-migration' ), '' ),
					'cp-cancel'    => array( __( 'Keep the old account for a week, then cancel', 'tlders-website-migration' ), '' ),
				),
			),
			'email'     => array(
				$before => array(
					'em-accounts'  => array( __( 'List every mailbox, alias and forwarder', 'tlders-website-migration' ), '' ),
					'em-ttl'       => array( __( 'Lower the TTL of your MX records', 'tlders-website-migration' ), '' ),
					'em-create'    => array( __( 'Create the mailboxes at the new provider', 'tlders-website-migration' ), '' ),
				),
				$move   => array(
					'em-import'    => array( __( 'Copy old mail with IMAP migration', 'tlders-website-migration' ), __( 'Google Workspace, Microsoft 365 and most hosts have an import tool.', 'tlders-website-migration' ) ),
				),
				$switch => array(
					'em-mx'        => array( __( 'Change the MX records', 'tlders-website-migration' ), '' ),
					'em-spf'       => array( __( 'Update SPF, DKIM and DMARC records', 'tlders-website-migration' ), __( 'Without them your mail is likely to land in spam.', 'tlders-website-migration' ) ),
				),
				$after  => array(
					'em-sync'      => array( __( 'Run a final sync for mail that arrived during the switch', 'tlders-website-migration' ), '' ),
					'em-devices'   => array( __( 'Update phones and mail apps with the new settings', 'tlders-website-migration' ), '' ),
				),
			),
			'generic'   => array(
				$before => array(
					'g-backup'     => array( __( 'Back up all files and databases', 'tlders-website-migration' ), '' ),
					'g-ttl'        => array( __( 'Lower the DNS TTL to 300 seconds', 'tlders-website-migration' ), '' ),
					'g-reqs'       => array( __( 'Check the new host meets your requirements', 'tlders-website-migration' ), '' ),
				),
				$move   => array(
					'g-copy'       => array( __( 'Upload files and import databases', 'tlders-website-migration' ), '' ),
					'g-config'     => array( __( 'Update configuration (database, paths, environment variables)', 'tlders-website-migration' ), '' ),
					'g-test'       => array( __( 'Test on a temporary URL', 'tlders-website-migration' ), '' ),
				),
				$switch => array(
					'g-dns'        => array( __( 'Point DNS to the new host', 'tlders-website-migration' ), '' ),
					'g-ssl'        => array( __( 'Install the SSL certificate', 'tlders-website-migration' ), '' ),
				),
				$after  => array(
					'g-monitor'    => array( __( 'Monitor errors and uptime for a few days', 'tlders-website-migration' ), '' ),
					'g-cancel'     => array( __( 'Cancel the old hosting after a final backup', 'tlders-website-migration' ), '' ),
				),
			),
		);
		$lists = apply_filters( 'tlders_migration_checklists', $lists );
		return $lists[ $type ] ?? $lists['generic'];
	}
}
