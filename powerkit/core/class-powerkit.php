<?php
/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @package    Powerkit
 * @subpackage Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'Powerkit' ) ) {
	/**
	 * Main Core Class
	 */
	class Powerkit {
		/**
		 * The plugin version number.
		 *
		 * @var string $data The plugin version number.
		 */
		public $version;

		/**
		 * The plugin data array.
		 *
		 * @var array $data The plugin data array.
		 */
		public $data = array();

		/**
		 * The plugin settings array.
		 *
		 * @var array $settings The plugin data array.
		 */
		public $settings = array();

		/**
		 * INIT (global theme queue)
		 */
		public function init() {

			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			// Get plugin data.
			$plugin_data = get_plugin_data( POWERKIT_PATH . '/powerkit.php', false, false );

			// Vars.
			$this->version = $plugin_data['Version'];

			// Settings.
			$this->settings = array(
				'version'       => $plugin_data['Version'],
				'documentation' => $plugin_data['AuthorURI'] . '/documentation/powerkit',
			);

			// Constants.
			$this->define( 'POWERKIT', true );
			$this->define( 'POWERKIT_VERSION', $plugin_data['Version'] );

			// Include core.
			require_once POWERKIT_PATH . 'core/core-powerkit-api.php';
			require_once POWERKIT_PATH . 'core/core-powerkit-functions.php';
			require_once POWERKIT_PATH . 'core/core-powerkit-helpers.php';
			require_once POWERKIT_PATH . 'core/core-powerkit-post-meta.php';

			// Include core classes.
			require_once POWERKIT_PATH . 'core/class-powerkit-module.php';
			require_once POWERKIT_PATH . 'core/class-powerkit-module-admin.php';
			require_once POWERKIT_PATH . 'core/class-powerkit-module-public.php';
			require_once POWERKIT_PATH . 'core/class-powerkit-deprecated.php';

			// Include admin classes.
			require_once POWERKIT_PATH . 'admin/class-admin-powerkit-manager.php';

			// Include modules.
			powerkit_load_files( 'modules' );

			// Include extensions.
			powerkit_load_files( 'extensions' );

			// Actions.
			add_action( 'powerkit_plugin_activation', array( $this, 'activation' ) );
			add_action( 'plugins_loaded', array( $this, 'check_version' ) );
			add_action( 'amp_post_template_css', array( $this, 'amp_enqueue_styles' ) );
			add_action( 'enqueue_block_assets', array( $this, 'admin_enqueue_scripts' ), 5 );
			add_action( 'wp_enqueue_scripts', array( $this, 'wp_enqueue_scripts' ), 5 );
			add_action( 'after_setup_theme', array( $this, 'after_setup_theme' ) );
			add_filter( 'style_loader_tag', array( $this, 'style_loader_tag' ), 10, 2 );
			add_filter( 'wp_kses_allowed_html', array( $this, 'wp_kses_allowed_html' ), 10, 2 );

			// Block editor settings.
			if ( version_compare( get_bloginfo( 'version' ), '5.8', '>=' ) ) {
				add_filter( 'block_editor_settings_all', array( $this, 'block_editor_settings' ) );
			} else {
				add_filter( 'block_editor_settings', array( $this, 'block_editor_settings' ) );
			}
		}

		/**
		 * This function will safely define a constant
		 *
		 * @param string $name  The name.
		 * @param mixed  $value The value.
		 */
		public function define( $name, $value = true ) {

			if ( ! defined( $name ) ) {
				define( $name, $value );
			}
		}

		/**
		 * Returns true if has setting.
		 *
		 * @param string $name The name.
		 */
		public function has_setting( $name ) {
			return isset( $this->settings[ $name ] );
		}

		/**
		 * Returns a setting.
		 *
		 * @param string $name The name.
		 */
		public function get_setting( $name ) {
			return isset( $this->settings[ $name ] ) ? $this->settings[ $name ] : null;
		}

		/**
		 * Updates a setting.
		 *
		 * @param string $name  The name.
		 * @param mixed  $value The value.
		 */
		public function update_setting( $name, $value ) {
			$this->settings[ $name ] = $value;
			return true;
		}

		/**
		 * Returns data.
		 *
		 * @param string $name The name.
		 */
		public function get_data( $name ) {
			return isset( $this->data[ $name ] ) ? $this->data[ $name ] : null;
		}

		/**
		 * Sets data.
		 *
		 * @param string $name  The name.
		 * @param mixed  $value The value.
		 */
		public function set_data( $name, $value ) {
			$this->data[ $name ] = $value;
		}

		/**
		 * Hook activation
		 */
		public function activation() {
			if ( get_option( 'powerkit_db_version' ) ) {
				return;
			}

			update_option( 'powerkit_db_version', powerkit_raw_setting( 'version' ), true );
		}

		/**
		 * Check current version
		 */
		public function check_version() {

			// Version Data.
			$new = powerkit_raw_setting( 'version' );

			// Get db version.
			$current = get_option( 'powerkit_db_version', $new );

			// If versions don't match.
			if ( ! empty( $current ) && ! empty( $new ) && $current !== $new ) {
				/**
				 * If different versions call a special hook.
				 *
				 * @param string $current Current version.
				 * @param string $new     New version.
				 */
				do_action( 'powerkit_plugin_upgrade', $current, $new );

				update_option( 'powerkit_db_version', $new );

			} elseif ( ! empty( $new ) && $current !== $new ) {

				update_option( 'powerkit_db_version', $new );
			}
		}

		/**
		 * AMP stylesheets.
		 *
		 * @since    1.0.0
		 */
		public function amp_enqueue_styles() {
			powerkit_amp_style( POWERKIT_PATH . 'assets/css/amp.css' );
		}

		/**
		 * This function will register scripts and styles for admin dashboard.
		 */
		public function admin_enqueue_scripts() {
			if ( ! ( is_admin() && ! is_customize_preview() ) ) {
				return;
			}

			wp_enqueue_style( 'powerkit', POWERKIT_URL . 'assets/css/powerkit.css', array(), powerkit_get_setting( 'version' ) );
		}

		/**
		 * This function will register scripts and styles
		 */
		public function wp_enqueue_scripts() {
			$version = powerkit_get_setting( 'version' );

			// Register tippy.
			wp_register_script( 'tippy', POWERKIT_URL . 'assets/js/tippy.all.min.js', array(), $version, true );

			// Scripts.
			$dependencies = array( 'jquery' );

			// Enqueue only for logged-in users.
			if ( is_user_logged_in() ) {
				$dependencies[] = 'tippy';
			}

			wp_enqueue_script(
				'powerkit',
				POWERKIT_URL . 'assets/js/_scripts.js',
				$dependencies,
				$version,
				true
			);

			// Icons.
			wp_enqueue_style(
				'powerkit-icons',
				POWERKIT_URL . 'assets/fonts/powerkit-icons.woff',
				array(),
				$version
			);
			wp_style_add_data( 'powerkit-icons', 'alt', 'alternate' );

			// Styles.
			wp_enqueue_style(
				'powerkit',
				powerkit_style( POWERKIT_URL . 'assets/css/powerkit.css' ),
				array(),
				$version
			);
			wp_style_add_data( 'powerkit', 'rtl', 'replace' );
		}

		/**
		 * Filters the HTML link tag of an enqueued style.
		 *
		 * @param string $tag    The link tag for the enqueued style.
		 * @param string $handle The style's registered handle.
		 */
		public function style_loader_tag( $tag, $handle ) {
			if ( 'powerkit-icons' === $handle ) {
				return str_replace( "media='all'", "as='font' type='font/wof' crossorigin", $tag );
			}
			return $tag;
		}

		/**
		 * Sets up theme defaults and registers support for various WordPress features.
		 */
		public function after_setup_theme() {
			// Register custom thumbnail sizes.
			add_image_size( 'pk-small', 80, 80, true );
			add_image_size( 'pk-thumbnail', 300, 225, true );

			// Add editor style.
			if ( is_rtl() ) {
				add_editor_style( powerkit_style( POWERKIT_URL . 'assets/css/powerkit-rtl.css' ) );
			} else {
				add_editor_style( powerkit_style( POWERKIT_URL . 'assets/css/powerkit.css' ) );
			}
		}

		/**
		 * Give the Powerkit editor style a base URL in the block editor.
		 *
		 * WordPress passes an editor style added by URL to the block editor
		 * without a base URL, so the relative font paths in it resolve against
		 * the admin page and the icon font is requested from the site root
		 * (/fonts/powerkit-icons.woff), which returns 404. With a base URL the
		 * editor rewrites them to the plugin's assets/fonts folder.
		 *
		 * @param array $settings The block editor settings.
		 */
		public function block_editor_settings( $settings ) {
			if ( empty( $settings['styles'] ) || ! is_array( $settings['styles'] ) ) {
				return $settings;
			}

			foreach ( $settings['styles'] as $key => $style ) {
				if ( ! is_array( $style ) || ! empty( $style['baseURL'] ) || empty( $style['css'] ) || ! is_string( $style['css'] ) ) {
					continue;
				}

				if ( false !== strpos( $style['css'], '../fonts/powerkit-icons.' ) ) {
					$settings['styles'][ $key ]['baseURL'] = POWERKIT_URL . 'assets/css/powerkit.css';
				}
			}

			return $settings;
		}

		/**
		 * Filters the HTML that is allowed for a given context.
		 *
		 * @param array  $tags    Tags by.
		 * @param string $context Context name.
		 */
		public function wp_kses_allowed_html( $tags, $context ) {
			if ( 'pk-title' === $context ) {
				$tags = array(
					'a'      => array(
						'class'  => true,
						'href'   => true,
						'title'  => true,
						'target' => true,
						'rel'    => true,
					),
					'div'    => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
					'span'   => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
					'img'    => array(
						'class'  => true,
						'id'     => true,
						'src'    => true,
						'rel'    => true,
						'srcset' => true,
						'size'   => true,
					),
					'br'     => array(),
					'b'      => array(),
					'strong' => array(),
					'i'      => array(),
					'p'      => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
					'h1'     => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
					'h2'     => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
					'h3'     => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
					'h4'     => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
					'h5'     => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
					'h6'     => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
				);
			}

			return $tags;
		}
	}

	/**
	 * The main function responsible for returning the one true powerkit Instance to functions everywhere.
	 * Use this function like you would a global variable, except without needing to declare the global.
	 *
	 * Example: <?php $powerkit = powerkit(); ?>
	 */
	function powerkit() {

		// Globals.
		global $powerkit_instance;

		// Init.
		if ( ! isset( $powerkit_instance ) ) {
			$powerkit_instance = new Powerkit();
			$powerkit_instance->init();
		}

		return $powerkit_instance;
	}

	// Initialize.
	powerkit();
}
