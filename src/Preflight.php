<?php
namespace TLDers\Migration;

use TLDers\Core\Http;

defined( 'ABSPATH' ) || exit;

/**
 * Pre-migration DNS check: where a domain is hosted today and what to watch out for.
 */
final class Preflight {

	private const TYPES = array( 'A' => 1, 'NS' => 2, 'CNAME' => 5, 'MX' => 15, 'TXT' => 16, 'AAAA' => 28 );

	/** Name server patterns -> DNS/hosting provider. */
	public static function dns_providers(): array {
		return apply_filters(
			'tlders_migration_dns_providers',
			array(
				// Text to match name servers against; nothing is loaded from these addresses.
				'cloudflare.com'        => 'Cloudflare', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
				'domaincontrol.com'     => 'GoDaddy',
				'registrar-servers.com' => 'Namecheap',
				'awsdns'                => 'Amazon Route 53',
				'googledomains.com'     => 'Google Domains / Squarespace',
				'azure-dns'             => 'Microsoft Azure DNS',
				'digitalocean.com'      => 'DigitalOcean',
				'hetzner'               => 'Hetzner',
				'ovh.net'               => 'OVHcloud',
				'ui-dns'                => 'IONOS',
				'bluehost.com'          => 'Bluehost',
				'hostgator.com'         => 'HostGator',
				'siteground.net'        => 'SiteGround',
				'dreamhost.com'         => 'DreamHost',
				'dns-parking.com'       => 'Hostinger',
				'hostinger'             => 'Hostinger',
				'wixdns.net'            => 'Wix',
				'squarespacedns.com'    => 'Squarespace',
				'nsone.net'             => 'NS1',
				'vercel-dns.com'        => 'Vercel',
				'netlify'               => 'Netlify',
				'porkbun.com'           => 'Porkbun',
				'dynadot.com'           => 'Dynadot',
				'name.com'              => 'Name.com',
				'wordpress.com'         => 'WordPress.com',
			)
		);
	}

	public static function mail_providers(): array {
		return apply_filters(
			'tlders_migration_mail_providers',
			array(
				'google.com'           => 'Google Workspace',
				'googlemail.com'       => 'Google Workspace',
				'outlook.com'          => 'Microsoft 365',
				'zoho.'                => 'Zoho Mail',
				'protonmail.ch'        => 'Proton Mail',
				'mail.icloud.com'      => 'iCloud Mail',
				'messagingengine.com'  => 'Fastmail',
				'mimecast.com'         => 'Mimecast',
				'pphosted.com'         => 'Proofpoint',
				'titan.email'          => 'Titan',
				'secureserver.net'     => 'GoDaddy Email',
				'registrar-servers.com' => 'Namecheap Private Email',
				'mx.cloudflare.net'    => 'Cloudflare Email Routing',
			)
		);
	}

	public static function match( array $hosts, array $patterns ): string {
		foreach ( $hosts as $h ) {
			foreach ( $patterns as $needle => $name ) {
				if ( str_contains( strtolower( $h ), $needle ) ) {
					return $name;
				}
			}
		}
		return '';
	}

	/** @return array{records: array, ttl: int|null} */
	private static function query( string $name, string $type ): array {
		$data = Http::get_json( 'https://dns.google/resolve?name=' . rawurlencode( $name ) . '&type=' . $type, 5 * MINUTE_IN_SECONDS );
		$out  = array( 'records' => array(), 'ttl' => null );
		if ( is_wp_error( $data ) ) {
			return $out;
		}
		foreach ( (array) ( $data['Answer'] ?? array() ) as $rr ) {
			if ( (int) ( $rr['type'] ?? 0 ) === self::TYPES[ $type ] ) {
				$out['records'][] = rtrim( trim( (string) $rr['data'], '"' ), '.' );
				$out['ttl']       = null === $out['ttl'] ? (int) $rr['TTL'] : min( $out['ttl'], (int) $rr['TTL'] );
			}
		}
		return $out;
	}

	public static function check( string $domain ): array {
		$a    = self::query( $domain, 'A' );
		$aaaa = self::query( $domain, 'AAAA' );
		$ns   = self::query( $domain, 'NS' );
		$mx   = self::query( $domain, 'MX' );
		$txt  = self::query( $domain, 'TXT' );
		$www  = self::query( 'www.' . $domain, 'CNAME' );
		return self::analyse( $domain, $a, $aaaa, $ns, $mx, $txt, $www );
	}

	/** Pure analysis step (separated for testing). */
	public static function analyse( string $domain, array $a, array $aaaa, array $ns, array $mx, array $txt, array $www ): array {
		$mx_hosts = array_map( static fn( $r ) => preg_replace( '/^\d+\s+/', '', $r ), $mx['records'] );
		$spf      = array_values( array_filter( $txt['records'], static fn( $r ) => str_starts_with( strtolower( $r ), 'v=spf1' ) ) );
		$advice   = array();

		if ( ! $ns['records'] && ! $a['records'] ) {
			$advice[] = array( 'bad', __( 'No DNS records found. Check the domain is registered and spelled correctly.', 'tlders-website-migration' ) );
		}
		if ( null !== $a['ttl'] && $a['ttl'] > 3600 ) {
			/* translators: %s duration */
			$advice[] = array( 'warn', sprintf( __( 'Your A record is cached for %s. Lower its TTL to 300 seconds a day or two before you switch, so visitors reach the new server quickly.', 'tlders-website-migration' ), human_time_diff( 0, $a['ttl'] ) ) );
		} elseif ( null !== $a['ttl'] ) {
			$advice[] = array( 'ok', __( 'Your A record TTL is short, so a DNS switch will spread quickly.', 'tlders-website-migration' ) );
		}
		if ( $mx_hosts ) {
			$mail_provider = self::match( $mx_hosts, self::mail_providers() );
			$advice[]      = $mail_provider
				/* translators: %s provider */
				? array( 'ok', sprintf( __( 'Email is handled by %s, separately from your web host. Keep the MX records unchanged when you move.', 'tlders-website-migration' ), $mail_provider ) )
				: array( 'warn', __( 'Email seems to run on your current host. Plan the email move too, or mail will stop when you cancel the old hosting.', 'tlders-website-migration' ) );
		} else {
			$advice[] = array( 'ok', __( 'No MX records: this domain does not receive email.', 'tlders-website-migration' ) );
		}
		if ( $mx_hosts && ! $spf ) {
			$advice[] = array( 'warn', __( 'No SPF record found. Add one so mail from your domain is not marked as spam.', 'tlders-website-migration' ) );
		}
		if ( $aaaa['records'] ) {
			$advice[] = array( 'warn', __( 'This domain has IPv6 (AAAA) records. Update or remove them too, or some visitors will still reach the old server.', 'tlders-website-migration' ) );
		}
		$dns_provider = self::match( $ns['records'], self::dns_providers() );
		if ( 'Cloudflare' === $dns_provider ) {
			$advice[] = array( 'ok', __( 'DNS is on Cloudflare: you only need to change the A record there; keep the name servers as they are.', 'tlders-website-migration' ) );
		}

		return array(
			'domain'       => $domain,
			'ips'          => array_merge( $a['records'], $aaaa['records'] ),
			'a_ttl'        => $a['ttl'],
			'nameservers'  => $ns['records'],
			'dns_provider' => $dns_provider,
			'mx'           => $mx_hosts,
			'mx_ttl'       => $mx['ttl'],
			'mail'         => $mx_hosts ? self::match( $mx_hosts, self::mail_providers() ) : '',
			'spf'          => $spf[0] ?? '',
			'www'          => $www['records'][0] ?? '',
			'advice'       => $advice,
		);
	}
}
