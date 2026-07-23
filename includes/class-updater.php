<?php
/**
 * Updates served from the GitHub repository.
 *
 * Uses the mechanism WordPress ships for self-hosted plugins: the `Update URI`
 * header in the main file points at the repository, and WordPress then runs the
 * `update_plugins_{$hostname}` filter for it instead of asking wordpress.org.
 * No update library, no cron of our own — the regular update check drives it.
 *
 * @package Trece_Withdrawal_EU
 * @since   1.6.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Trece_WDEU_Updater
 *
 * Resolves the newest published tag of the repository and hands WordPress the
 * package to install when it is newer than the running version.
 *
 * @since 1.6.0
 */
class Trece_WDEU_Updater {

	/**
	 * GitHub repository in `owner/name` form.
	 *
	 * @var string
	 */
	const REPO = 'trecenode/trece-euwd-compliance';

	/**
	 * Transient holding the last resolved release.
	 *
	 * @var string
	 */
	const CACHE_KEY = 'trece_wdeu_latest_release';

	/**
	 * How long a lookup is reused.
	 *
	 * Unauthenticated GitHub API calls are limited to 60 per hour per IP, and
	 * WordPress checks for updates on almost every admin screen, so the answer
	 * has to be cached. "Check again" bypasses it.
	 *
	 * @var int
	 */
	const CACHE_TTL = 6 * HOUR_IN_SECONDS;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {

		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check_for_update' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'rename_source_dir' ), 10, 4 );
	}

	/**
	 * Tell WordPress whether a newer release is available.
	 *
	 * The filter is keyed on the host, not on the plugin, so every plugin whose
	 * Update URI points at github.com shares it — the first check makes sure we
	 * only answer for our own file and pass everything else through untouched.
	 *
	 * @param array|false $update      Update data assembled so far, or false.
	 * @param array       $plugin_data Headers of the plugin being checked.
	 * @param string      $plugin_file Plugin basename being checked.
	 *
	 * @return array|false
	 */
	public static function check_for_update( $update, $plugin_data, $plugin_file ) {

		if ( TRECE_WDEU_BASENAME !== $plugin_file ) {
			return $update;
		}

		$release = self::get_latest_release();

		if ( ! $release ) {
			return $update;
		}

		if ( version_compare( $release['version'], TRECE_WDEU_VERSION, '<=' ) ) {
			return $update;
		}

		return array(
			'slug'    => dirname( TRECE_WDEU_BASENAME ),
			'version' => $release['version'],
			'url'     => isset( $plugin_data['PluginURI'] ) ? $plugin_data['PluginURI'] : '',
			'package' => $release['package'],
		);
	}

	/**
	 * Resolve the newest published tag and its downloadable package.
	 *
	 * Prefers a published release, so a `.zip` asset built for distribution is
	 * used when one is attached; falls back to the tag list, so a plain tag with
	 * no release still works, installing GitHub's source archive.
	 *
	 * @return array|false { version, package } or false when nothing is found.
	 */
	private static function get_latest_release() {

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only cache bypass on the core update screen.
		$force = ! empty( $_GET['force-check'] );

		if ( ! $force ) {
			$cached = get_transient( self::CACHE_KEY );

			if ( is_array( $cached ) ) {
				return $cached;
			}

			// An empty string means "asked recently and found nothing", so a
			// repository without tags does not trigger a request per page load.
			if ( '' === $cached ) {
				return false;
			}
		}

		$release = self::fetch_release() ?: self::fetch_tag();

		set_transient( self::CACHE_KEY, $release ? $release : '', self::CACHE_TTL );

		return $release;
	}

	/**
	 * Read the latest published release.
	 *
	 * @return array|false
	 */
	private static function fetch_release() {

		$body = self::request( 'https://api.github.com/repos/' . self::REPO . '/releases/latest' );

		if ( ! is_array( $body ) || empty( $body['tag_name'] ) ) {
			return false;
		}

		$package = '';

		// A hand-built .zip asset ships only what belongs on a live site; the
		// source archive would also carry the repository's development files.
		foreach ( (array) ( isset( $body['assets'] ) ? $body['assets'] : array() ) as $asset ) {
			if ( ! empty( $asset['browser_download_url'] ) && '.zip' === substr( $asset['browser_download_url'], -4 ) ) {
				$package = $asset['browser_download_url'];
				break;
			}
		}

		if ( ! $package ) {
			$package = isset( $body['zipball_url'] ) ? $body['zipball_url'] : '';
		}

		if ( ! $package ) {
			return false;
		}

		return array(
			'version' => self::normalize_version( $body['tag_name'] ),
			'package' => $package,
		);
	}

	/**
	 * Read the highest tag when no release has been published.
	 *
	 * @return array|false
	 */
	private static function fetch_tag() {

		$body = self::request( 'https://api.github.com/repos/' . self::REPO . '/tags' );

		return is_array( $body ) ? self::select_highest( $body ) : false;
	}

	/**
	 * Pick the highest version among a list of GitHub tags.
	 *
	 * The tags endpoint orders by commit date, which is not version order — a
	 * patch branched off an older release would otherwise be offered as an
	 * upgrade over a newer one — so the highest version is chosen explicitly.
	 *
	 * @param array $tags Decoded tag list from the GitHub API.
	 *
	 * @return array|false { version, package } or false when none is usable.
	 */
	public static function select_highest( $tags ) {

		$best = false;

		foreach ( (array) $tags as $tag ) {

			if ( empty( $tag['name'] ) || empty( $tag['zipball_url'] ) ) {
				continue;
			}

			$version = self::normalize_version( $tag['name'] );

			if ( '' === $version ) {
				continue;
			}

			if ( ! $best || version_compare( $version, $best['version'], '>' ) ) {
				$best = array(
					'version' => $version,
					'package' => $tag['zipball_url'],
				);
			}
		}

		return $best;
	}

	/**
	 * Perform a GitHub API request and decode the response.
	 *
	 * @param string $url Endpoint.
	 *
	 * @return array|false Decoded body, or false on any failure.
	 */
	private static function request( $url ) {

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		return is_array( $body ) ? $body : false;
	}

	/**
	 * Strip a leading `v` so `v1.5.0` and `1.5.0` compare alike.
	 *
	 * @param string $tag Tag name.
	 *
	 * @return string
	 */
	private static function normalize_version( $tag ) {

		return ltrim( trim( (string) $tag ), 'vV' );
	}

	/**
	 * Rename the extracted folder to the plugin's own directory name.
	 *
	 * GitHub's source archives unpack to `owner-repo-<sha>`, so without this the
	 * update would install alongside the plugin under a new folder instead of
	 * replacing it — leaving the site with two copies and a deactivated plugin.
	 *
	 * @param string      $source        Path the archive was extracted to.
	 * @param string      $remote_source Parent working directory.
	 * @param WP_Upgrader $upgrader      Upgrader instance.
	 * @param array       $args          Upgrader hook extra args.
	 *
	 * @return string|WP_Error
	 */
	public static function rename_source_dir( $source, $remote_source, $upgrader, $args = array() ) {

		global $wp_filesystem;

		if ( empty( $args['plugin'] ) || TRECE_WDEU_BASENAME !== $args['plugin'] ) {
			return $source;
		}

		$desired = trailingslashit( $remote_source ) . dirname( TRECE_WDEU_BASENAME );

		if ( trailingslashit( $source ) === trailingslashit( $desired ) ) {
			return $source;
		}

		if ( ! $wp_filesystem || ! $wp_filesystem->move( $source, $desired ) ) {
			return new WP_Error(
				'trece_wdeu_rename_failed',
				__( 'Could not prepare the downloaded update for installation.', 'trece-euwd-compliance' )
			);
		}

		return trailingslashit( $desired );
	}
}
