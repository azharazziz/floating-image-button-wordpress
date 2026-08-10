<?php
/**
 * Plugin Name:       Floating Image Button
 * Description:       Add a customizable floating image button to your WordPress site without depending on a page builder.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Plugin Author
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       floating-image-button
 * Domain Path:       /languages
 *
 * @package Floating_Image_Button
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FIB_Floating_Image_Button {
	private const OPTION = 'fib_settings';
	private const VERSION = '1.1.0';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_button' ) );
	}

	private function defaults() {
		return array(
			'enabled'      => 1,
			'image_url'    => '',
			'link_url'     => '',
			'target_blank' => 0,
			'position'     => 'right-bottom',
			'desktop_size' => 80,
			'mobile_size'  => 64,
			'right'        => 24,
			'bottom'       => 24,
			'tooltip'      => '',
			'animation'    => 'none',
			'hide_mobile'  => 0,
			'hide_desktop' => 0,
		);
	}

	private function get_settings() {
		return wp_parse_args( get_option( self::OPTION, array() ), $this->defaults() );
	}

	public function admin_menu() {
		add_options_page(
			__( 'Floating Image Button', 'floating-image-button' ),
			__( 'Floating Button', 'floating-image-button' ),
			'manage_options',
			'floating-image-button',
			array( $this, 'settings_page' )
		);
	}

	public function register_settings() {
		register_setting(
			'fib_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => $this->defaults(),
			)
		);
	}

	public function sanitize_settings( $input ) {
		$defaults = $this->defaults();
		$input    = is_array( $input ) ? $input : array();
		$output   = array();

		$output['enabled']      = empty( $input['enabled'] ) ? 0 : 1;
		$output['image_url']    = isset( $input['image_url'] ) ? esc_url_raw( $input['image_url'] ) : '';
		$output['link_url']     = isset( $input['link_url'] ) ? esc_url_raw( $input['link_url'] ) : '';
		$output['target_blank'] = empty( $input['target_blank'] ) ? 0 : 1;

		$positions = array( 'right-bottom', 'left-bottom', 'right-top', 'left-top' );
		$position  = isset( $input['position'] ) ? sanitize_key( $input['position'] ) : '';
		$output['position'] = in_array( $position, $positions, true ) ? $position : $defaults['position'];

		$output['desktop_size'] = max( 30, min( 300, absint( $input['desktop_size'] ?? $defaults['desktop_size'] ) ) );
		$output['mobile_size']  = max( 30, min( 200, absint( $input['mobile_size'] ?? $defaults['mobile_size'] ) ) );
		$output['right']        = max( 0, min( 200, absint( $input['right'] ?? $defaults['right'] ) ) );
		$output['bottom']       = max( 0, min( 200, absint( $input['bottom'] ?? $defaults['bottom'] ) ) );
		$output['tooltip']      = isset( $input['tooltip'] ) ? sanitize_text_field( $input['tooltip'] ) : '';

		$animations         = array( 'none', 'pulse', 'bounce', 'float' );
		$animation          = isset( $input['animation'] ) ? sanitize_key( $input['animation'] ) : '';
		$output['animation'] = in_array( $animation, $animations, true ) ? $animation : $defaults['animation'];

		$output['hide_mobile']  = empty( $input['hide_mobile'] ) ? 0 : 1;
		$output['hide_desktop'] = empty( $input['hide_desktop'] ) ? 0 : 1;

		return $output;
	}

	public function admin_assets( $hook_suffix ) {
		if ( 'settings_page_floating-image-button' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'fib-admin',
			plugin_dir_url( __FILE__ ) . 'assets/admin.css',
			array(),
			self::VERSION
		);

		wp_enqueue_script(
			'fib-admin',
			plugin_dir_url( __FILE__ ) . 'assets/admin.js',
			array( 'jquery' ),
			self::VERSION,
			true
		);

		wp_localize_script(
			'fib-admin',
			'FIBAdmin',
			array(
				'title'  => __( 'Select floating button image', 'floating-image-button' ),
				'button' => __( 'Use this image', 'floating-image-button' ),
			)
		);
	}

	public function frontend_assets() {
		$settings = $this->get_settings();

		if ( empty( $settings['enabled'] ) || empty( $settings['image_url'] ) ) {
			return;
		}

		wp_enqueue_style(
			'fib-frontend',
			plugin_dir_url( __FILE__ ) . 'assets/frontend.css',
			array(),
			self::VERSION
		);

		wp_add_inline_style( 'fib-frontend', $this->frontend_css( $settings ) );
	}

	private function frontend_css( $settings ) {
		$desktop_size = (int) $settings['desktop_size'];
		$mobile_size  = (int) $settings['mobile_size'];
		$offset       = (int) $settings['right'];
		$vertical     = (int) $settings['bottom'];

		$css = "
		.fib-floating-button {
			position: fixed;
			z-index: 999999;
			display: block;
			width: {$desktop_size}px;
			height: {$desktop_size}px;
			right: {$offset}px;
			bottom: {$vertical}px;
			line-height: 0;
			text-decoration: none !important;
			border: 0;
			background: transparent;
			padding: 0;
			margin: 0;
			cursor: pointer;
			transition: transform .25s ease, filter .25s ease;
			-webkit-tap-highlight-color: transparent;
		}
		.fib-floating-button img {
			display: block;
			width: 100%;
			height: 100%;
			object-fit: contain;
			border: 0;
			outline: none;
			box-shadow: none;
		}
		.fib-floating-button:hover {
			transform: scale(1.08);
			filter: brightness(1.04);
		}
		.fib-floating-button.fib-left { left: {$offset}px; right: auto; }
		.fib-floating-button.fib-top { top: {$vertical}px; bottom: auto; }
		.fib-floating-button.fib-pulse { animation: fib-pulse 2s infinite; }
		.fib-floating-button.fib-bounce { animation: fib-bounce 2s infinite; }
		.fib-floating-button.fib-float { animation: fib-float 3s ease-in-out infinite; }

		@keyframes fib-pulse {
			0%, 100% { transform: scale(1); }
			50% { transform: scale(1.08); }
		}
		@keyframes fib-bounce {
			0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
			40% { transform: translateY(-9px); }
			60% { transform: translateY(-4px); }
		}
		@keyframes fib-float {
			0%, 100% { transform: translateY(0); }
			50% { transform: translateY(-8px); }
		}
		.fib-floating-button:hover.fib-pulse,
		.fib-floating-button:hover.fib-bounce,
		.fib-floating-button:hover.fib-float { animation-play-state: paused; }

		@media (max-width: 767px) {
			.fib-floating-button {
				width: {$mobile_size}px;
				height: {$mobile_size}px;
			}
		}
		@media (prefers-reduced-motion: reduce) {
			.fib-floating-button,
			.fib-floating-button.fib-pulse,
			.fib-floating-button.fib-bounce,
			.fib-floating-button.fib-float {
				animation: none !important;
				transition: none !important;
			}
		}
		";

		if ( ! empty( $settings['hide_mobile'] ) ) {
			$css .= '@media (max-width: 767px) { .fib-floating-button { display:none !important; } }';
		}

		if ( ! empty( $settings['hide_desktop'] ) ) {
			$css .= '@media (min-width: 768px) { .fib-floating-button { display:none !important; } }';
		}

		return $css;
	}

	public function render_button() {
		$settings = $this->get_settings();

		if ( empty( $settings['enabled'] ) || empty( $settings['image_url'] ) ) {
			return;
		}

		$classes = array( 'fib-floating-button' );

		if ( 0 === strpos( $settings['position'], 'left' ) ) {
			$classes[] = 'fib-left';
		}
		if ( false !== strpos( $settings['position'], 'top' ) ) {
			$classes[] = 'fib-top';
		}
		if ( 'none' !== $settings['animation'] ) {
			$classes[] = 'fib-' . sanitize_html_class( $settings['animation'] );
		}

		$label  = $settings['tooltip'] ? $settings['tooltip'] : __( 'Floating button', 'floating-image-button' );
		$target = '';

		if ( ! empty( $settings['target_blank'] ) ) {
			$target = ' target="_blank" rel="noopener noreferrer"';
		}

		printf(
			'<a class="%1$s" href="%2$s"%3$s aria-label="%4$s"%5$s><img src="%6$s" alt="%7$s" loading="lazy" decoding="async"></a>',
			esc_attr( implode( ' ', $classes ) ),
			esc_url( $settings['link_url'] ? $settings['link_url'] : '#' ),
			$target,
			esc_attr( $label ),
			$settings['tooltip'] ? ' title="' . esc_attr( $settings['tooltip'] ) . '"' : '',
			esc_url( $settings['image_url'] ),
			esc_attr( $label )
		);
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = $this->get_settings();
		?>
		<div class="wrap fib-admin-wrap">
			<h1><?php esc_html_e( 'Floating Image Button', 'floating-image-button' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Add a global floating button using your own image. It works with Elementor and regular WordPress pages.', 'floating-image-button' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'fib_settings_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enabled', 'floating-image-button' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="1" <?php checked( $settings['enabled'], 1 ); ?>> <?php esc_html_e( 'Show floating button', 'floating-image-button' ); ?></label></td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Image', 'floating-image-button' ); ?></th>
						<td>
							<div class="fib-image-picker">
								<input type="url" class="regular-text" id="fib_image_url" name="<?php echo esc_attr( self::OPTION ); ?>[image_url]" value="<?php echo esc_attr( $settings['image_url'] ); ?>" placeholder="https://...">
								<button type="button" class="button" id="fib_select_image"><?php esc_html_e( 'Select / Upload Image', 'floating-image-button' ); ?></button>
							</div>
							<div id="fib_preview" class="fib-preview">
								<?php if ( $settings['image_url'] ) : ?>
									<img src="<?php echo esc_url( $settings['image_url'] ); ?>" alt="">
								<?php endif; ?>
							</div>
							<p class="description"><?php esc_html_e( 'Transparent PNG or SVG works well for mascot-style buttons. SVG upload may require a separate trusted SVG solution if your site blocks it.', 'floating-image-button' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Link', 'floating-image-button' ); ?></th>
						<td>
							<input type="url" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[link_url]" value="<?php echo esc_attr( $settings['link_url'] ); ?>" placeholder="https://...">
							<p class="description"><?php esc_html_e( 'Destination opened when the image is clicked.', 'floating-image-button' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Open in new tab', 'floating-image-button' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[target_blank]" value="1" <?php checked( $settings['target_blank'], 1 ); ?>> <?php esc_html_e( 'Yes', 'floating-image-button' ); ?></label></td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Position', 'floating-image-button' ); ?></th>
						<td>
							<select name="<?php echo esc_attr( self::OPTION ); ?>[position]">
								<option value="right-bottom" <?php selected( $settings['position'], 'right-bottom' ); ?>><?php esc_html_e( 'Bottom right', 'floating-image-button' ); ?></option>
								<option value="left-bottom" <?php selected( $settings['position'], 'left-bottom' ); ?>><?php esc_html_e( 'Bottom left', 'floating-image-button' ); ?></option>
								<option value="right-top" <?php selected( $settings['position'], 'right-top' ); ?>><?php esc_html_e( 'Top right', 'floating-image-button' ); ?></option>
								<option value="left-top" <?php selected( $settings['position'], 'left-top' ); ?>><?php esc_html_e( 'Top left', 'floating-image-button' ); ?></option>
							</select>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Desktop size', 'floating-image-button' ); ?></th>
						<td><input type="number" min="30" max="300" name="<?php echo esc_attr( self::OPTION ); ?>[desktop_size]" value="<?php echo esc_attr( $settings['desktop_size'] ); ?>"> px</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Mobile size', 'floating-image-button' ); ?></th>
						<td><input type="number" min="30" max="200" name="<?php echo esc_attr( self::OPTION ); ?>[mobile_size]" value="<?php echo esc_attr( $settings['mobile_size'] ); ?>"> px</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Edge spacing', 'floating-image-button' ); ?></th>
						<td>
							<label><?php esc_html_e( 'Horizontal:', 'floating-image-button' ); ?> <input type="number" min="0" max="200" name="<?php echo esc_attr( self::OPTION ); ?>[right]" value="<?php echo esc_attr( $settings['right'] ); ?>"> px</label>
							&nbsp;&nbsp;
							<label><?php esc_html_e( 'Vertical:', 'floating-image-button' ); ?> <input type="number" min="0" max="200" name="<?php echo esc_attr( self::OPTION ); ?>[bottom]" value="<?php echo esc_attr( $settings['bottom'] ); ?>"> px</label>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Tooltip', 'floating-image-button' ); ?></th>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[tooltip]" value="<?php echo esc_attr( $settings['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Example: Register for a service', 'floating-image-button' ); ?>"></td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Animation', 'floating-image-button' ); ?></th>
						<td>
							<select name="<?php echo esc_attr( self::OPTION ); ?>[animation]">
								<option value="none" <?php selected( $settings['animation'], 'none' ); ?>><?php esc_html_e( 'None', 'floating-image-button' ); ?></option>
								<option value="pulse" <?php selected( $settings['animation'], 'pulse' ); ?>><?php esc_html_e( 'Pulse', 'floating-image-button' ); ?></option>
								<option value="bounce" <?php selected( $settings['animation'], 'bounce' ); ?>><?php esc_html_e( 'Bounce', 'floating-image-button' ); ?></option>
								<option value="float" <?php selected( $settings['animation'], 'float' ); ?>><?php esc_html_e( 'Float', 'floating-image-button' ); ?></option>
							</select>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Visibility', 'floating-image-button' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[hide_mobile]" value="1" <?php checked( $settings['hide_mobile'], 1 ); ?>> <?php esc_html_e( 'Hide on mobile', 'floating-image-button' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[hide_desktop]" value="1" <?php checked( $settings['hide_desktop'], 1 ); ?>> <?php esc_html_e( 'Hide on desktop', 'floating-image-button' ); ?></label>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Settings', 'floating-image-button' ) ); ?>
			</form>
		</div>
		<?php
	}
}

new FIB_Floating_Image_Button();
