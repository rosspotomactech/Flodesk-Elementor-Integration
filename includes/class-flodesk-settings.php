<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Flodesk_Settings {

	public static function api_key_is_constant() {
		return defined( 'FLODESK_API_KEY' ) && '' !== FLODESK_API_KEY;
	}

	public static function get_api_key() {
		if ( self::api_key_is_constant() ) {
			return (string) FLODESK_API_KEY;
		}
		return (string) get_option( 'flodesk_api_key', '' );
	}

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function add_menu_page() {
		add_options_page(
			__( 'Flodesk Settings', 'flodesk-elementor' ),
			__( 'Flodesk Settings', 'flodesk-elementor' ),
			'manage_options',
			'flodesk-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting(
			'flodesk_settings_group',
			'flodesk_api_key',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_api_key' ),
				'default'           => '',
			)
		);
	}

	/**
	 * Keep the existing key when submitted blank so the stored value never has
	 * to be echoed back into the settings form, and clear cached segments when
	 * the key changes.
	 */
	public function sanitize_api_key( $input ) {
		$input = sanitize_text_field( (string) $input );
		if ( '' === $input ) {
			return (string) get_option( 'flodesk_api_key', '' );
		}
		delete_transient( 'flodesk_segments_options' );
		return $input;
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$has_key = '' !== get_option( 'flodesk_api_key', '' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'flodesk_settings_group' );
				do_settings_sections( 'flodesk_settings_group' );
				?>
				<table class="form-table">
					<tr valign="top">
						<th scope="row"><?php esc_html_e( 'Flodesk API Key', 'flodesk-elementor' ); ?></th>
						<td>
							<?php if ( self::api_key_is_constant() ) : ?>
								<input type="password" value="" class="regular-text" disabled placeholder="<?php esc_attr_e( 'Defined in wp-config.php', 'flodesk-elementor' ); ?>" />
								<p class="description">
									<?php esc_html_e( 'The API key is set by the FLODESK_API_KEY constant in wp-config.php and cannot be changed here.', 'flodesk-elementor' ); ?>
								</p>
							<?php else : ?>
								<input type="password" name="flodesk_api_key" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( $has_key ? __( 'Key is set. Enter a new value to replace it.', 'flodesk-elementor' ) : __( 'Enter your Flodesk API key', 'flodesk-elementor' ) ); ?>" />
								<p class="description">
									<?php esc_html_e( 'Find your API key in your Flodesk Account Settings > Integrations > API Key. The stored key is never displayed; leave blank to keep the current key. For production sites, define FLODESK_API_KEY in wp-config.php instead of storing the key in the database.', 'flodesk-elementor' ); ?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
