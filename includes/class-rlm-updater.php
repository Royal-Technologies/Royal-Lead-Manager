<?php
/**
 * GitHub Auto-Updater for Royal Lead Manager.
 *
 * Supports automatic updates and rich plugin details (banners, icons, changelog)
 * directly from GitHub Releases and the repository manifest JSON file.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Updater {

	/**
	 * Full path to the main plugin file.
	 *
	 * @var string
	 */
	private $plugin_file;

	/**
	 * Plugin basename (e.g. 'royal-lead-manager/royal-lead-manager.php').
	 *
	 * @var string
	 */
	private $plugin_slug;

	/**
	 * Remote manifest JSON URL.
	 *
	 * @var string
	 */
	private $update_json_url;

	/**
	 * GitHub repository slug (e.g. 'Royal-Technologies/Royal-Lead-Manager').
	 *
	 * @var string
	 */
	private $github_repo;

	/**
	 * Installed plugin version.
	 *
	 * @var string
	 */
	private $current_version;

	/**
	 * Site transient key for cached remote update metadata.
	 *
	 * @var string
	 */
	private $cache_key = 'rlm_update_info_cache';

	/**
	 * Per-request memoized update metadata.
	 *
	 * @var object|false|null
	 */
	private $request_cache = null;

	/**
	 * Whether a forced refresh has already run during the current request.
	 *
	 * @var bool
	 */
	private $forced_in_request = false;

	/**
	 * Constructor.
	 *
	 * @param string $plugin_file     Full path to main plugin file.
	 * @param string $update_json_url URL to remote manifest JSON file.
	 * @param string $github_repo     GitHub owner/repo slug.
	 */
	public function __construct( $plugin_file, $update_json_url, $github_repo = '' ) {
		$this->plugin_file     = $plugin_file;
		$this->plugin_slug     = plugin_basename( $this->plugin_file );
		$this->update_json_url = $update_json_url;
		$this->github_repo     = $this->resolve_github_repo( $github_repo, $update_json_url );
		$this->current_version = $this->get_current_version();

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'site_transient_update_plugins', array( $this, 'filter_update_plugins' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_api_details' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_source_directory' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'purge_update_cache' ), 10, 2 );
		add_action( 'admin_init', array( $this, 'maybe_force_update_check' ) );
		add_action( 'admin_notices', array( $this, 'render_update_check_notice' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_row_meta' ), 10, 2 );
	}

	/**
	 * Resolve GitHub 'owner/repo' from an explicit value or GitHub URL.
	 *
	 * @param string $github_repo     Explicit owner/repo.
	 * @param string $update_json_url Manifest URL.
	 * @return string
	 */
	private function resolve_github_repo( $github_repo, $update_json_url ) {
		$github_repo = trim( (string) $github_repo, " \t\n\r\0\x0B/" );
		if ( preg_match( '/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $github_repo ) ) {
			return $github_repo;
		}

		$parsed = wp_parse_url( $update_json_url );
		$host   = isset( $parsed['host'] ) ? strtolower( $parsed['host'] ) : '';
		$path   = isset( $parsed['path'] ) ? trim( $parsed['path'], '/' ) : '';

		if ( ( 'raw.githubusercontent.com' === $host || 'github.com' === $host ) && '' !== $path ) {
			$segments = explode( '/', $path );
			if ( count( $segments ) >= 2 ) {
				return $segments[0] . '/' . $segments[1];
			}
		}

		return '';
	}

	/**
	 * Return plugin directory slug (e.g. 'royal-lead-manager').
	 *
	 * @return string
	 */
	private function get_plugin_dir_slug() {
		$dir = dirname( $this->plugin_slug );
		if ( '.' === $dir || '' === $dir ) {
			return basename( $this->plugin_slug, '.php' );
		}
		return $dir;
	}

	/**
	 * Get currently installed plugin version.
	 *
	 * @return string
	 */
	private function get_current_version() {
		if ( defined( 'RLM_VERSION' ) && '' !== RLM_VERSION ) {
			return RLM_VERSION;
		}

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$data = get_plugin_data( $this->plugin_file, false, false );
		return ! empty( $data['Version'] ) ? (string) $data['Version'] : '26.12.24';
	}

	/**
	 * Local fallback plugin icons shown in WP update/details UI.
	 *
	 * @return array<string,string>
	 */
	private function get_default_icons() {
		$assets_url = plugin_dir_url( $this->plugin_file ) . 'assets/images/';
		return array(
			'1x' => $assets_url . 'icon-128x128.png',
			'2x' => $assets_url . 'icon-256x256.png',
		);
	}

	/**
	 * Local fallback plugin banners shown in WP update/details UI.
	 *
	 * @return array<string,string>
	 */
	private function get_default_banners() {
		$assets_url = plugin_dir_url( $this->plugin_file ) . 'assets/images/';
		return array(
			'low'  => $assets_url . 'banner-772x250.png',
			'high' => $assets_url . 'banner-1544x500.png',
		);
	}

	/**
	 * Resolve icons and banners with local defaults.
	 *
	 * @param object|null $update_data Remote update metadata.
	 * @return array{icons:array,banners:array}
	 */
	private function resolve_assets( $update_data = null ) {
		$icons   = $this->get_default_icons();
		$banners = $this->get_default_banners();

		if ( is_object( $update_data ) && ! empty( $update_data->icons ) ) {
			$icons = array_merge( $icons, (array) $update_data->icons );
		}

		if ( is_object( $update_data ) && ! empty( $update_data->banners ) ) {
			$banners = array_merge( $banners, (array) $update_data->banners );
		}

		return array(
			'icons'   => $icons,
			'banners' => $banners,
		);
	}

	/**
	 * Build a compliant User-Agent header for GitHub API requests.
	 *
	 * @return string
	 */
	private function get_user_agent() {
		$wp_version = get_bloginfo( 'version' );
		$site_url   = home_url( '/' );
		return trim( 'Royal-Lead-Manager-Updater/' . $this->current_version . '; WordPress/' . $wp_version . '; ' . $site_url );
	}

	/**
	 * Fetch and decode a remote JSON endpoint.
	 *
	 * @param string $url     Remote URL.
	 * @param array  $headers Optional headers.
	 * @return object|false
	 */
	private function fetch_json( $url, $headers = array() ) {
		$args = array(
			'timeout'   => 10,
			'sslverify' => true,
		);

		if ( ! empty( $headers ) ) {
			$args['headers'] = $headers;
		}

		$response = wp_remote_get( $url, $args );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$raw_body   = (string) wp_remote_retrieve_body( $response );
		$clean_body = preg_replace( '/^\xEF\xBB\xBF/', '', trim( $raw_body ) );
		$decoded    = json_decode( $clean_body );

		return is_object( $decoded ) ? $decoded : false;
	}

	/**
	 * Fetch update metadata from repository manifest JSON.
	 *
	 * @param bool $force Bypass CDN cache.
	 * @return object|false
	 */
	private function fetch_manifest_data( $force = false ) {
		if ( empty( $this->update_json_url ) ) {
			return false;
		}

		$url  = $force ? add_query_arg( 'rlm_check', time(), $this->update_json_url ) : $this->update_json_url;
		$data = $this->fetch_json( $url );

		if ( ! is_object( $data ) || empty( $data->version ) ) {
			return false;
		}

		return $data;
	}

	/**
	 * Fetch latest published release from GitHub Releases API.
	 *
	 * @return object|false
	 */
	private function fetch_github_release_data() {
		if ( empty( $this->github_repo ) ) {
			return false;
		}

		$api_url = 'https://api.github.com/repos/' . $this->github_repo . '/releases/latest';
		$release = $this->fetch_json(
			$api_url,
			array(
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => $this->get_user_agent(),
			)
		);

		if ( ! is_object( $release ) || empty( $release->tag_name ) || ! empty( $release->draft ) || ! empty( $release->prerelease ) ) {
			return false;
		}

		$version = ltrim( trim( (string) $release->tag_name ), 'vV' );
		if ( '' === $version || ! preg_match( '/^\d+(?:\.\d+)+/', $version ) ) {
			return false;
		}

		$download_url = $this->select_release_zip_url( $release );
		if ( '' === $download_url ) {
			return false;
		}

		$last_updated = '';
		if ( ! empty( $release->published_at ) ) {
			$timestamp = strtotime( (string) $release->published_at );
			if ( false !== $timestamp ) {
				$last_updated = gmdate( 'Y-m-d H:i:s', $timestamp );
			}
		}

		$release_body = isset( $release->body ) ? (string) $release->body : '';

		return (object) array(
			'version'       => $version,
			'download_url'  => $download_url,
			'homepage'      => ! empty( $release->html_url ) ? (string) $release->html_url : 'https://github.com/' . $this->github_repo,
			'release_notes' => $this->format_release_notes( $release_body ),
			'last_updated'  => $last_updated,
		);
	}

	/**
	 * Select the best ZIP asset URL from a GitHub Release response.
	 *
	 * @param object $release GitHub Release API payload.
	 * @return string
	 */
	private function select_release_zip_url( $release ) {
		$preferred_name = $this->get_plugin_dir_slug() . '.zip';
		$fallback_zip   = '';

		if ( ! empty( $release->assets ) && is_array( $release->assets ) ) {
			foreach ( $release->assets as $asset ) {
				if ( ! is_object( $asset ) || empty( $asset->browser_download_url ) || empty( $asset->name ) ) {
					continue;
				}
				$asset_name = (string) $asset->name;
				if ( $asset_name === $preferred_name || 'royal-lead-manager.zip' === $asset_name ) {
					return (string) $asset->browser_download_url;
				}
				if ( '' === $fallback_zip && '.zip' === strtolower( substr( $asset_name, -4 ) ) ) {
					$fallback_zip = (string) $asset->browser_download_url;
				}
			}
		}

		if ( '' !== $fallback_zip ) {
			return $fallback_zip;
		}

		return ! empty( $release->zipball_url ) ? (string) $release->zipball_url : '';
	}

	/**
	 * Convert simple GitHub Release markdown notes into safe HTML.
	 *
	 * @param string $markdown Markdown text.
	 * @return string
	 */
	private function format_release_notes( $markdown ) {
		$markdown = trim( $markdown );
		if ( '' === $markdown ) {
			return '';
		}

		$lines = preg_split( '/\r\n|\r|\n/', $markdown );
		$html  = array();
		$in_ul = false;

		foreach ( $lines as $line ) {
			$trimmed = trim( $line );
			if ( '' === $trimmed ) {
				if ( $in_ul ) {
					$html[] = '</ul>';
					$in_ul  = false;
				}
				continue;
			}

			if ( preg_match( '/^[-*]\s+(.+)$/', $trimmed, $matches ) ) {
				if ( ! $in_ul ) {
					$html[] = '<ul>';
					$in_ul  = true;
				}
				$html[] = '<li>' . esc_html( $matches[1] ) . '</li>';
				continue;
			}

			if ( $in_ul ) {
				$html[] = '</ul>';
				$in_ul  = false;
			}

			$heading_text = preg_replace( '/^#{1,6}\s*/', '', $trimmed );
			if ( $heading_text !== $trimmed ) {
				$html[] = '<h4>' . esc_html( $heading_text ) . '</h4>';
			} else {
				$html[] = '<p>' . esc_html( $trimmed ) . '</p>';
			}
		}

		if ( $in_ul ) {
			$html[] = '</ul>';
		}

		return implode( "\n", $html );
	}

	/**
	 * Ensure update package URLs come only from trusted GitHub HTTPS hosts.
	 *
	 * @param string $url Candidate package URL.
	 * @return bool
	 */
	private function is_trusted_download_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url || ! preg_match( '/^https:\/\//i', $url ) ) {
			return false;
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return in_array(
			$host,
			array( 'github.com', 'api.github.com', 'codeload.github.com', 'objects.githubusercontent.com' ),
			true
		);
	}

	/**
	 * Merge manifest JSON and GitHub Release API data.
	 *
	 * @param object|false $manifest Manifest metadata.
	 * @param object|false $release  Release metadata.
	 * @return object|false
	 */
	private function merge_update_sources( $manifest, $release ) {
		if ( ! is_object( $manifest ) && ! is_object( $release ) ) {
			return false;
		}

		$default_homepage = '' !== $this->github_repo
			? 'https://github.com/' . $this->github_repo
			: 'https://github.com/Royal-Technologies/Royal-Lead-Manager';

		$version      = '';
		$download_url = '';
		$use_release  = false;

		if ( is_object( $release ) && is_object( $manifest ) ) {
			$manifest_dl        = isset( $manifest->download_url ) ? (string) $manifest->download_url : '';
			$points_to_latest   = false !== strpos( $manifest_dl, '/releases/latest/' );
			$release_is_current = version_compare( (string) $release->version, (string) $manifest->version, '>=' );

			if ( $release_is_current || $points_to_latest || '' === $manifest_dl ) {
				$version      = (string) $release->version;
				$download_url = (string) $release->download_url;
				$use_release  = true;
			} else {
				$version      = (string) $manifest->version;
				$download_url = $manifest_dl;
			}
		} elseif ( is_object( $release ) ) {
			$version      = (string) $release->version;
			$download_url = (string) $release->download_url;
			$use_release  = true;
		} else {
			$version      = (string) $manifest->version;
			$download_url = isset( $manifest->download_url ) ? (string) $manifest->download_url : '';
		}

		if ( '' === $version || '' === $download_url || ! $this->is_trusted_download_url( $download_url ) ) {
			return false;
		}

		$sections = is_object( $manifest ) && ! empty( $manifest->sections )
			? (array) $manifest->sections
			: array();

		if ( empty( $sections['description'] ) ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugin_data = get_plugin_data( $this->plugin_file, false, false );
			if ( ! empty( $plugin_data['Description'] ) ) {
				$sections['description'] = '<p>' . esc_html( $plugin_data['Description'] ) . '</p>';
			}
		}

		if ( $use_release && ! empty( $release->release_notes ) ) {
			$manifest_older = ! is_object( $manifest ) || version_compare( $version, (string) $manifest->version, '>' );
			if ( $manifest_older || empty( $sections['changelog'] ) ) {
				$release_heading       = '<h4>' . esc_html( sprintf( 'Version %s', $version ) ) . '</h4>';
				$existing_changelog    = ! empty( $sections['changelog'] ) ? "\n" . (string) $sections['changelog'] : '';
				$sections['changelog'] = $release_heading . "\n" . $release->release_notes . $existing_changelog;
			}
		}

		$merged = (object) array(
			'version'      => $version,
			'download_url' => $download_url,
			'homepage'     => (string) ( ( is_object( $manifest ) && ! empty( $manifest->homepage ) ) ? $manifest->homepage : ( is_object( $release ) ? $release->homepage : $default_homepage ) ),
			'requires'     => (string) ( ( is_object( $manifest ) && ! empty( $manifest->requires ) ) ? $manifest->requires : '6.0' ),
			'tested'       => (string) ( ( is_object( $manifest ) && ! empty( $manifest->tested ) ) ? $manifest->tested : '6.7' ),
			'requires_php' => (string) ( ( is_object( $manifest ) && ! empty( $manifest->requires_php ) ) ? $manifest->requires_php : '7.4' ),
			'last_updated' => is_object( $release ) ? (string) $release->last_updated : '',
			'icons'        => is_object( $manifest ) && ! empty( $manifest->icons ) ? $manifest->icons : null,
			'banners'      => is_object( $manifest ) && ! empty( $manifest->banners ) ? $manifest->banners : null,
			'sections'     => $sections,
		);

		$assets          = $this->resolve_assets( $merged );
		$merged->icons   = $assets['icons'];
		$merged->banners = $assets['banners'];

		return $merged;
	}

	/**
	 * Retrieve cached or fresh remote update metadata (12h cache).
	 *
	 * @param bool $force Force fresh request.
	 * @return object|false
	 */
	private function get_remote_update_data( $force = false ) {
		if ( null !== $this->request_cache && ( ! $force || $this->forced_in_request ) ) {
			return $this->request_cache;
		}

		if ( ! $force ) {
			$cached = get_site_transient( $this->cache_key );
			if ( is_object( $cached ) && ! empty( $cached->version ) && ! empty( $cached->download_url ) ) {
				$this->request_cache = $cached;
				return $cached;
			}
		}

		if ( $force ) {
			$this->forced_in_request = true;
		}

		$manifest = $this->fetch_manifest_data( $force );
		$release  = $this->fetch_github_release_data();
		$merged   = $this->merge_update_sources( $manifest, $release );

		if ( is_object( $merged ) ) {
			set_site_transient( $this->cache_key, $merged, 12 * HOUR_IN_SECONDS );
			$this->request_cache = $merged;
			return $merged;
		}

		$this->request_cache = false;
		return false;
	}

	/**
	 * Build a WordPress update_plugins transient entry.
	 *
	 * @param object|null $update_data Remote update data.
	 * @param bool        $is_update   True if newer version available.
	 * @return object
	 */
	private function build_transient_item( $update_data = null, $is_update = true ) {
		$assets           = $this->resolve_assets( $update_data );
		$default_homepage = '' !== $this->github_repo
			? 'https://github.com/' . $this->github_repo
			: 'https://github.com/Royal-Technologies/Royal-Lead-Manager';

		$version = ( $is_update && is_object( $update_data ) && ! empty( $update_data->version ) )
			? (string) $update_data->version
			: $this->get_current_version();

		$package = ( $is_update && is_object( $update_data ) && ! empty( $update_data->download_url ) )
			? (string) $update_data->download_url
			: '';

		return (object) array(
			'id'            => $this->plugin_slug,
			'slug'          => $this->get_plugin_dir_slug(),
			'plugin'        => $this->plugin_slug,
			'new_version'   => $version,
			'package'       => $package,
			'url'           => ( is_object( $update_data ) && ! empty( $update_data->homepage ) ) ? (string) $update_data->homepage : $default_homepage,
			'icons'         => $assets['icons'],
			'banners'       => $assets['banners'],
			'banners_rtl'   => array(),
			'requires'      => ( is_object( $update_data ) && ! empty( $update_data->requires ) ) ? (string) $update_data->requires : '6.0',
			'tested'        => ( is_object( $update_data ) && ! empty( $update_data->tested ) ) ? (string) $update_data->tested : '6.7',
			'requires_php'  => ( is_object( $update_data ) && ! empty( $update_data->requires_php ) ) ? (string) $update_data->requires_php : '7.4',
			'compatibility' => new stdClass(),
		);
	}

	/**
	 * Inject GitHub update info into WordPress update_plugins transient.
	 *
	 * @param object $transient Update transient.
	 * @return object
	 */
	public function check_for_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$force       = isset( $_GET['force-check'] ) || isset( $_GET['rlm_check_update'] );
		$update_data = $this->get_remote_update_data( $force );

		if ( ! is_object( $update_data ) ) {
			return $transient;
		}

		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = array();
		}

		$current_version = $this->get_current_version();

		if ( version_compare( $current_version, (string) $update_data->version, '<' ) ) {
			$transient->response[ $this->plugin_slug ] = $this->build_transient_item( $update_data, true );
			unset( $transient->no_update[ $this->plugin_slug ] );
		} else {
			$transient->no_update[ $this->plugin_slug ] = $this->build_transient_item( $update_data, false );
			unset( $transient->response[ $this->plugin_slug ] );
		}

		return $transient;
	}

	/**
	 * Ensure WordPress Auto-Updates toggle works and stale notices disappear.
	 *
	 * @param mixed $transient Update transient.
	 * @return mixed
	 */
	public function filter_update_plugins( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}

		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = array();
		}

		$current_version = $this->get_current_version();

		if ( ! empty( $transient->response[ $this->plugin_slug ] ) ) {
			$new_version = isset( $transient->response[ $this->plugin_slug ]->new_version ) ? (string) $transient->response[ $this->plugin_slug ]->new_version : '';
			if ( '' !== $new_version && version_compare( $current_version, $new_version, '>=' ) ) {
				unset( $transient->response[ $this->plugin_slug ] );
			}
		}

		if ( empty( $transient->response[ $this->plugin_slug ] ) && empty( $transient->no_update[ $this->plugin_slug ] ) ) {
			$transient->no_update[ $this->plugin_slug ] = $this->build_transient_item( null, false );
		}

		return $transient;
	}

	/**
	 * Clear cached update metadata after upgrade.
	 *
	 * @param WP_Upgrader $upgrader Upgrader instance.
	 * @param array       $options  Upgrade options.
	 */
	public function purge_update_cache( $upgrader, $options ) {
		if ( isset( $options['action'], $options['type'] ) && 'update' === $options['action'] && 'plugin' === $options['type'] ) {
			if ( isset( $options['plugins'] ) && in_array( $this->plugin_slug, (array) $options['plugins'], true ) ) {
				$this->request_cache     = null;
				$this->forced_in_request = false;
				delete_site_transient( $this->cache_key );
				delete_site_transient( 'update_plugins' );
			}
		}
	}

	/**
	 * Normalize extracted GitHub folder name to 'royal-lead-manager'.
	 *
	 * @param string|WP_Error $source        Extracted folder.
	 * @param string          $remote_source Temp dir.
	 * @param WP_Upgrader     $upgrader      Upgrader.
	 * @param array           $hook_extra    Extra hook args.
	 * @return string|WP_Error
	 */
	public function fix_source_directory( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( is_wp_error( $source ) ) {
			return $source;
		}

		$target_plugin = isset( $hook_extra['plugin'] ) ? $hook_extra['plugin'] : '';
		if ( $target_plugin !== $this->plugin_slug ) {
			return $source;
		}

		$correct_dir = dirname( $this->plugin_slug );
		if ( '.' === $correct_dir || '' === $correct_dir ) {
			return $source;
		}

		$source_dir = untrailingslashit( basename( $source ) );
		if ( $source_dir === $correct_dir ) {
			return $source;
		}

		$new_source = trailingslashit( dirname( untrailingslashit( $source ) ) ) . $correct_dir;

		if ( $wp_filesystem && $wp_filesystem->move( $source, $new_source ) ) {
			return trailingslashit( $new_source );
		}

		return $source;
	}

	/**
	 * Supply plugin details modal (with banner, icon, and changelog) on Plugins screen.
	 *
	 * @param mixed  $result Existing result.
	 * @param string $action API action.
	 * @param object $args   Query args.
	 * @return mixed
	 */
	public function plugin_api_details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) ) {
			return $result;
		}

		if ( $args->slug !== $this->get_plugin_dir_slug() ) {
			return $result;
		}

		$update_data = $this->get_remote_update_data();
		if ( ! is_object( $update_data ) ) {
			$update_data = (object) array(
				'version'      => $this->get_current_version(),
				'download_url' => '',
				'homepage'     => 'https://github.com/' . $this->github_repo,
				'requires'     => '6.0',
				'tested'       => '6.7',
				'requires_php' => '7.4',
				'sections'     => array(
					'description' => '<p>' . esc_html__( 'A modern, 100% free lead management and outreach plugin for small businesses in Bangladesh by Royal Technologies.', 'royal-lead-manager' ) . '</p>',
					'changelog'   => RLM_Changelog::render_html_list(),
				),
			);
		}

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_data = get_plugin_data( $this->plugin_file, false, false );
		$assets      = $this->resolve_assets( $update_data );

		$info = (object) array(
			'name'           => ! empty( $plugin_data['Name'] ) ? $plugin_data['Name'] : 'Royal Lead Manager',
			'slug'           => $this->get_plugin_dir_slug(),
			'version'        => (string) $update_data->version,
			'author'         => ! empty( $plugin_data['Author'] ) ? $plugin_data['Author'] : 'Royal Technologies',
			'author_profile' => ! empty( $plugin_data['AuthorURI'] ) ? $plugin_data['AuthorURI'] : 'https://www.royaltechbd.com',
			'homepage'       => (string) $update_data->homepage,
			'requires'       => (string) $update_data->requires,
			'tested'         => (string) $update_data->tested,
			'requires_php'   => (string) $update_data->requires_php,
			'download_link'  => (string) $update_data->download_url,
			'sections'       => isset( $update_data->sections ) ? (array) $update_data->sections : array(),
			'banners'        => $assets['banners'],
			'icons'          => $assets['icons'],
			'external'       => true,
		);

		if ( ! empty( $update_data->last_updated ) ) {
			$info->last_updated = (string) $update_data->last_updated;
		}

		return $info;
	}

	/**
	 * Handle manual "Check for Updates" action from Plugins screen.
	 */
	public function maybe_force_update_check() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['rlm_check_update'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		check_admin_referer( 'rlm_check_update' );

		$this->request_cache     = null;
		$this->forced_in_request = false;
		delete_site_transient( $this->cache_key );
		delete_site_transient( 'update_plugins' );

		if ( function_exists( 'wp_update_plugins' ) ) {
			wp_update_plugins();
		}

		if ( null === $this->request_cache ) {
			$transient = get_site_transient( 'update_plugins' );
			if ( ! is_object( $transient ) ) {
				$transient = (object) array(
					'last_checked' => time(),
					'checked'      => array(
						$this->plugin_slug => $this->get_current_version(),
					),
				);
			} elseif ( empty( $transient->checked ) ) {
				$transient->checked = array(
					$this->plugin_slug => $this->get_current_version(),
				);
			}
			set_site_transient( 'update_plugins', $transient );
		}

		$transient = get_site_transient( 'update_plugins' );
		$cached    = get_site_transient( $this->cache_key );

		if ( false === $cached ) {
			$status = 'error';
		} elseif ( is_object( $transient ) && ! empty( $transient->response[ $this->plugin_slug ] ) ) {
			$status = 'update_available';
		} else {
			$status = 'up_to_date';
		}

		wp_safe_redirect( add_query_arg( 'rlm_checked', $status, admin_url( 'plugins.php' ) ) );
		exit;
	}

	/**
	 * Render admin notice after manual GitHub update check.
	 */
	public function render_update_check_notice() {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'plugins.php' !== $pagenow || empty( $_GET['rlm_checked'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = sanitize_key( wp_unslash( $_GET['rlm_checked'] ) );

		if ( 'update_available' === $status ) {
			$class   = 'notice notice-info is-dismissible';
			$message = __( 'Royal Lead Manager: A new update is available on GitHub.', 'royal-lead-manager' );
		} elseif ( 'up_to_date' === $status ) {
			$class   = 'notice notice-success is-dismissible';
			$message = __( 'Royal Lead Manager is up to date with the latest GitHub release.', 'royal-lead-manager' );
		} elseif ( 'error' === $status ) {
			$class   = 'notice notice-warning is-dismissible';
			$message = __( 'Royal Lead Manager could not reach GitHub right now. Please try again later.', 'royal-lead-manager' );
		} else {
			return;
		}

		echo '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * Add "Check for Updates" link on Plugins list table.
	 *
	 * @param string[] $links Existing links.
	 * @param string   $file  Plugin basename.
	 * @return string[]
	 */
	public function add_row_meta( $links, $file ) {
		if ( $file === $this->plugin_slug && current_user_can( 'update_plugins' ) ) {
			$url     = wp_nonce_url( admin_url( 'plugins.php?rlm_check_update=1' ), 'rlm_check_update' );
			$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Check for Updates', 'royal-lead-manager' ) . '</a>';
		}
		return $links;
	}
}
