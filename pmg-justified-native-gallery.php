<?php
/**
 * Plugin Name: Justified Native Gallery
 * Plugin URI: https://paraduxmedia.com
 * Update URI: https://github.com/Paradux-Media-Group/justified-native-gallery
 * Description: Creates responsive justified image galleries from native WordPress Gallery blocks and classic gallery shortcodes.
 * Version: 5.0.4
 * Author: Paradux Media Group
 * Author URI: https://paraduxmedia.com
 * License: GPL-2.0-or-later
 * Text Domain: pmg-justified-native-gallery
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Tested up to: 7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PMG_TNG_VERSION', '5.0.4' );
define( 'PMG_TNG_FILE', __FILE__ );
define( 'PMG_TNG_PATH', plugin_dir_path( __FILE__ ) );
define( 'PMG_TNG_URL', plugin_dir_url( __FILE__ ) );

require_once PMG_TNG_PATH . 'includes/class-pmg-tng-rounding.php';
require_once PMG_TNG_PATH . 'includes/class-pmg-tng-layout.php';
require_once PMG_TNG_PATH . 'includes/class-pmg-tng-admin.php';
require_once PMG_TNG_PATH . 'includes/updater.php';

final class PMG_Justified_Native_Gallery {
	const HANDLE = 'pmg-justified-native-gallery';

	public static function init() {
		PMG_TNG_Updater::init();
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'post_gallery', array( __CLASS__, 'classic_gallery' ), 1001, 3 );
		add_filter( 'render_block', array( __CLASS__, 'block_gallery' ), 20, 2 );
		if ( is_admin() ) {
			PMG_TNG_Admin::init();
		}
	}

	public static function enqueue_assets() {
		$enable_lightbox = (bool) PMG_TNG_Admin::get_option( 'enable_lightbox', 1 );

		wp_register_style(
			'pmg-tng-photoswipe',
			PMG_TNG_URL . 'assets/vendor/photoswipe/photoswipe.css',
			array(),
			'5.4.4'
		);

		wp_register_style(
			self::HANDLE,
			PMG_TNG_URL . 'assets/css/pmg-justified-native-gallery.css',
			$enable_lightbox ? array( 'pmg-tng-photoswipe' ) : array(),
			PMG_TNG_VERSION
		);

		wp_register_script(
			'pmg-tng-photoswipe',
			PMG_TNG_URL . 'assets/vendor/photoswipe/photoswipe.umd.min.js',
			array(),
			'5.4.4',
			true
		);

		wp_register_script(
			'pmg-tng-photoswipe-lightbox',
			PMG_TNG_URL . 'assets/vendor/photoswipe/photoswipe-lightbox.umd.min.js',
			array( 'pmg-tng-photoswipe' ),
			'5.4.4',
			true
		);

		wp_register_script(
			self::HANDLE,
			PMG_TNG_URL . 'assets/js/pmg-justified-native-gallery.js',
			$enable_lightbox ? array( 'pmg-tng-photoswipe-lightbox' ) : array(),
			PMG_TNG_VERSION,
			true
		);

		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );

		wp_localize_script(
			self::HANDLE,
			'pmgTngSettings',
			array(
				'allowUpscale' => (bool) PMG_TNG_Admin::get_option( 'allow_upscale', 1 ),
				'maxUpscale'    => (float) PMG_TNG_Admin::get_option( 'max_upscale', 0 ),
				'alignRows'     => (bool) PMG_TNG_Admin::get_option( 'align_rows', 1 ),
				'lastRowBehavior' => PMG_TNG_Admin::get_option( 'last_row_behavior', 'center' ),
				'enableLightbox'  => $enable_lightbox,
				'horizontalGap'   => (int) PMG_TNG_Admin::get_option( 'horizontal_gap', PMG_TNG_Admin::get_option( 'image_gap', 10 ) ),
				'verticalGap'     => (int) PMG_TNG_Admin::get_option( 'vertical_gap', PMG_TNG_Admin::get_option( 'image_gap', 10 ) ),
			)
		);
	}

	public static function classic_gallery( $output, $attr, $instance ) {
		if ( ! empty( $output ) || is_feed() || defined( 'IS_HTML_EMAIL' ) ) {
			return $output;
		}

		$attr = shortcode_atts(
			array(
				'ids'     => '',
				'include' => '',
				'exclude' => '',
				'orderby' => 'menu_order ID',
				'order'   => 'ASC',
				'id'      => 0,
				'type'    => 'rectangular',
				'link'    => '',
			),
			$attr,
			'gallery'
		);

		$type = sanitize_key( $attr['type'] );
		if ( in_array( $type, array( '', 'default', 'mosaic' ), true ) ) {
			$type = 'rectangular';
		}
		if ( ! in_array( $type, array( 'rectangular', 'rectangle', 'square', 'circle' ), true ) ) {
			return $output;
		}

		$attachments = self::get_attachments( $attr );
		if ( empty( $attachments ) ) {
			return $output;
		}

		$renderer = new PMG_TNG_Layout( $attr, $instance );
		return $renderer->render( $attachments, $type );
	}

	private static function get_attachments( $attr ) {
		$post = get_post();
		$post_id = absint( $attr['id'] );
		if ( ! $post_id && $post ) {
			$post_id = absint( $post->ID );
		}

		$order = strtoupper( sanitize_key( $attr['order'] ) );
		$order = in_array( $order, array( 'ASC', 'DESC' ), true ) ? $order : 'ASC';
		$orderby = sanitize_text_field( $attr['orderby'] );

		if ( 'RAND' === strtoupper( $attr['orderby'] ) ) {
			$orderby = 'rand';
		}

		if ( ! empty( $attr['ids'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', $attr['ids'] ) ) );
			if ( empty( $ids ) ) {
				return array();
			}
			$posts = get_posts(
				array(
					'include'        => $ids,
					'post_status'    => 'inherit',
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'order'          => $order,
					'orderby'        => 'post__in',
					'posts_per_page' => -1,
				)
			);
			return $posts;
		}

		$args = array(
			'post_status'    => 'inherit',
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'order'          => $order,
			'orderby'        => $orderby,
			'posts_per_page' => -1,
		);

		if ( ! empty( $attr['include'] ) ) {
			$args['include'] = array_filter( array_map( 'absint', explode( ',', $attr['include'] ) ) );
		} else {
			$args['post_parent'] = $post_id;
			if ( ! empty( $attr['exclude'] ) ) {
				$args['exclude'] = array_filter( array_map( 'absint', explode( ',', $attr['exclude'] ) ) );
			}
		}

		return get_posts( $args );
	}

	public static function block_gallery( $block_content, $block ) {
		if ( empty( $block['blockName'] ) || 'core/gallery' !== $block['blockName'] ) {
			return $block_content;
		}

		if ( false !== strpos( $block_content, 'pmg-no-masonry' ) || false !== strpos( $block_content, 'data-pmg-tiled-gallery' ) ) {
			return $block_content;
		}

		$updated = preg_replace(
			'/class="wp-block-gallery/',
			'class="wp-block-gallery pmg-tiled-gallery pmg-tiled-gallery--block" data-pmg-tiled-gallery',
			$block_content,
			1
		);

		return $updated ? $updated : $block_content;
	}
}

PMG_Justified_Native_Gallery::init();
