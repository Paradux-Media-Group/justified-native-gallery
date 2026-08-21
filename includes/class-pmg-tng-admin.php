<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PMG_TNG_Admin {
	const OPTION = 'pmg_tng_settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_reset_defaults' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PMG_TNG_FILE ), array( __CLASS__, 'settings_link' ) );
	}

	public static function defaults() {
		return array(
			'allow_upscale'     => 1,
			'max_upscale'       => 0,
			'align_rows'        => 1,
			'last_row_behavior' => 'center',
			'enable_lightbox'   => 1,
			'image_gap'         => 10,
			'horizontal_gap'    => 10,
			'vertical_gap'      => 10,
		);
	}

	public static function maybe_upgrade_settings() {
		$settings_version = get_option( 'pmg_tng_settings_version', '' );
		if ( version_compare( (string) $settings_version, '5.0.0', '>=' ) ) {
			return;
		}

		$saved = get_option( self::OPTION, array() );
		if ( is_array( $saved ) ) {
			if ( ! isset( $saved['max_upscale'] ) || 2.5 === (float) $saved['max_upscale'] ) {
				$saved['max_upscale'] = 0;
			}

			if ( ! isset( $saved['image_gap'] ) ) {
				$horizontal = isset( $saved['horizontal_gap'] ) ? absint( $saved['horizontal_gap'] ) : 10;
				$vertical   = isset( $saved['vertical_gap'] ) ? absint( $saved['vertical_gap'] ) : $horizontal;
				$saved['image_gap'] = ( $horizontal === $vertical ) ? $horizontal : 10;
			}

			$saved['horizontal_gap'] = isset( $saved['image_gap'] ) ? absint( $saved['image_gap'] ) : 10;
			$saved['vertical_gap']   = isset( $saved['image_gap'] ) ? absint( $saved['image_gap'] ) : 10;
			$saved['align_rows']     = 1;

			update_option( self::OPTION, $saved );
		}

		update_option( 'pmg_tng_settings_version', '5.0.0' );
	}

	public static function get_settings() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	public static function get_option( $key, $default = null ) {
		$settings = self::get_settings();
		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
	}

	public static function add_settings_page() {
		add_options_page(
			__( 'Justified Native Gallery', 'pmg-justified-native-gallery' ),
			__( 'Justified Native Gallery', 'pmg-justified-native-gallery' ),
			'manage_options',
			'pmg-justified-native-gallery',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'pmg_tng_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::defaults(),
			)
		);
	}

	public static function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		$settings = self::defaults();
		$settings['allow_upscale'] = empty( $input['allow_upscale'] ) ? 0 : 1;
		$settings['align_rows'] = 1;
		$settings['enable_lightbox'] = empty( $input['enable_lightbox'] ) ? 0 : 1;
		$settings['max_upscale'] = isset( $input['max_upscale'] ) ? (float) $input['max_upscale'] : 0;
		$settings['max_upscale'] = max( 0, min( 20, $settings['max_upscale'] ) );

		$gap = isset( $input['image_gap'] ) ? absint( $input['image_gap'] ) : 10;
		$gap = max( 0, min( 50, $gap ) );
		$settings['image_gap'] = $gap;
		$settings['horizontal_gap'] = $gap;
		$settings['vertical_gap'] = $gap;

		$allowed_last_row = array( 'left', 'center', 'justify', 'hide' );
		$settings['last_row_behavior'] = isset( $input['last_row_behavior'] ) ? sanitize_key( $input['last_row_behavior'] ) : 'center';
		if ( ! in_array( $settings['last_row_behavior'], $allowed_last_row, true ) ) {
			$settings['last_row_behavior'] = 'center';
		}

		return $settings;
	}

	public static function handle_reset_defaults() {
		if ( empty( $_POST['pmg_tng_reset_defaults'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to reset these settings.', 'pmg-justified-native-gallery' ) );
		}

		check_admin_referer( 'pmg_tng_reset_defaults_action', 'pmg_tng_reset_defaults_nonce' );
		update_option( self::OPTION, self::defaults() );
		update_option( 'pmg_tng_settings_version', PMG_TNG_VERSION );
		wp_safe_redirect( add_query_arg( array( 'page' => 'pmg-justified-native-gallery', 'settings-updated' => 'reset' ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	public static function settings_link( $links ) {
		$url = admin_url( 'options-general.php?page=pmg-justified-native-gallery' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'pmg-justified-native-gallery' ) . '</a>' );
		return $links;
	}

	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = self::get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Justified Native Gallery', 'pmg-justified-native-gallery' ); ?></h1>
			<p><?php esc_html_e( 'Enhance native WordPress galleries with a responsive justified layout and optional lightbox.', 'pmg-justified-native-gallery' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'pmg_tng_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="pmg-tng-image-gap"><?php esc_html_e( 'Image gap', 'pmg-justified-native-gallery' ); ?></label></th>
						<td>
							<input id="pmg-tng-image-gap" type="number" min="0" max="50" step="1" name="<?php echo esc_attr( self::OPTION ); ?>[image_gap]" value="<?php echo esc_attr( $settings['image_gap'] ); ?>" /> px
							<p class="description"><?php esc_html_e( 'Space between images, both horizontally and vertically. Default is 10px.', 'pmg-justified-native-gallery' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Allow upscaling', 'pmg-justified-native-gallery' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[allow_upscale]" value="1" <?php checked( $settings['allow_upscale'], 1 ); ?> />
								<?php esc_html_e( 'Let images enlarge when needed to fill justified rows.', 'pmg-justified-native-gallery' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Recommended on most modern sites. Turn this off only when small uploaded images look blurry.', 'pmg-justified-native-gallery' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="pmg-tng-max-upscale"><?php esc_html_e( 'Maximum upscale factor', 'pmg-justified-native-gallery' ); ?></label></th>
						<td>
							<input id="pmg-tng-max-upscale" type="number" min="0" max="20" step="0.1" name="<?php echo esc_attr( self::OPTION ); ?>[max_upscale]" value="<?php echo esc_attr( $settings['max_upscale'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Use 0 for unlimited fill. Use values like 2, 3, or 5 to prevent small images from becoming too large.', 'pmg-justified-native-gallery' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="pmg-tng-last-row-behavior"><?php esc_html_e( 'Last row behavior', 'pmg-justified-native-gallery' ); ?></label></th>
						<td>
							<select id="pmg-tng-last-row-behavior" name="<?php echo esc_attr( self::OPTION ); ?>[last_row_behavior]">
								<option value="left" <?php selected( $settings['last_row_behavior'], 'left' ); ?>><?php esc_html_e( 'Natural / left aligned', 'pmg-justified-native-gallery' ); ?></option>
								<option value="center" <?php selected( $settings['last_row_behavior'], 'center' ); ?>><?php esc_html_e( 'Natural / centered', 'pmg-justified-native-gallery' ); ?></option>
								<option value="justify" <?php selected( $settings['last_row_behavior'], 'justify' ); ?>><?php esc_html_e( 'Justify / fill width', 'pmg-justified-native-gallery' ); ?></option>
								<option value="hide" <?php selected( $settings['last_row_behavior'], 'hide' ); ?>><?php esc_html_e( 'Hide incomplete row', 'pmg-justified-native-gallery' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Natural / centered is the default. It prevents a single final image from stretching across the whole gallery.', 'pmg-justified-native-gallery' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Enable PhotoSwipe lightbox', 'pmg-justified-native-gallery' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_lightbox]" value="1" <?php checked( $settings['enable_lightbox'], 1 ); ?> />
								<?php esc_html_e( 'Open gallery images in a PhotoSwipe carousel/lightbox with swipe, zoom, keyboard navigation, and captions.', 'pmg-justified-native-gallery' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr />
			<h2><?php esc_html_e( 'Reset settings', 'pmg-justified-native-gallery' ); ?></h2>
			<p><?php esc_html_e( 'Restore the default layout, gap, lightbox, and row behavior settings.', 'pmg-justified-native-gallery' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'options-general.php?page=pmg-justified-native-gallery' ) ); ?>">
				<?php wp_nonce_field( 'pmg_tng_reset_defaults_action', 'pmg_tng_reset_defaults_nonce' ); ?>
				<?php submit_button( __( 'Reset to Defaults', 'pmg-justified-native-gallery' ), 'secondary', 'pmg_tng_reset_defaults', false ); ?>
			</form>
		</div>
		<?php
	}
}
