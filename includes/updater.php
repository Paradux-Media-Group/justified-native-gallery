<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PMG_TNG_Updater {
	private const SLUG = 'justified-native-gallery';
	private const REPOSITORY = 'Paradux-Media-Group/justified-native-gallery';
	private const ASSET = 'justified-native-gallery.zip';

	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check_for_update' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_information' ), 10, 3 );
	}

	public static function check_for_update( $update, $plugin_data, $plugin_file ) {
		if ( $plugin_file !== plugin_basename( PMG_TNG_FILE ) ) {
			return $update;
		}

		return self::get_release() ?: $update;
	}

	public static function plugin_information( $result, $action, $args ) {
		if ( false !== $result || 'plugin_information' !== $action || self::SLUG !== ( $args->slug ?? '' ) ) {
			return $result;
		}

		$release = self::get_release();
		if ( ! $release ) {
			return new WP_Error( 'pmg_tng_release_unavailable', __( 'The plugin release details are unavailable on GitHub.', 'pmg-justified-native-gallery' ) );
		}

		$plugin = get_plugin_data( PMG_TNG_FILE, false );

		return (object) array(
			'name'          => $plugin['Name'],
			'slug'          => self::SLUG,
			'version'       => $release['version'],
			'author'        => $plugin['AuthorName'],
			'homepage'      => 'https://github.com/' . self::REPOSITORY,
			'external'      => true,
			'download_link' => $release['package'],
			'sections'      => array(
				'description' => $plugin['Description'],
				'changelog'   => sprintf(
					'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
					esc_url( $release['url'] ),
					esc_html__( 'View release notes on GitHub', 'pmg-justified-native-gallery' )
				),
			),
		);
	}

	private static function get_release() {
		$response = wp_safe_remote_get(
			'https://api.github.com/repos/' . self::REPOSITORY . '/releases/latest',
			array( 'headers' => array( 'Accept' => 'application/vnd.github+json' ) )
		);
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$release = json_decode( wp_remote_retrieve_body( $response ), true );
		$tag     = $release['tag_name'] ?? '';
		if ( ! is_string( $tag ) || ! preg_match( '/\Av?(\d+\.\d+\.\d+)\z/', $tag, $version ) || ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) || ! is_array( $release['assets'] ?? null ) ) {
			return false;
		}

		$release_url = 'https://github.com/' . self::REPOSITORY . '/releases/';
		$package     = $release_url . 'download/' . $tag . '/' . self::ASSET;
		foreach ( $release['assets'] as $asset ) {
			if ( 'uploaded' === ( $asset['state'] ?? '' ) && $package === ( $asset['browser_download_url'] ?? '' ) ) {
				return array(
					'slug'    => self::SLUG,
					'version' => $version[1],
					'url'     => $release_url . 'tag/' . $tag,
					'package' => $package,
				);
			}
		}

		return false;
	}
}
