<?php
/**
 * Plugin Name:       NextPay Core
 * Plugin URI:        https://thenexpay.com
 * Description:       NextPay financial platform engine (built on CardSphere Core): multi-currency wallets, transfers, currency exchange, gift card trading, crypto market data, business accounts, payment links and the operations centre.
 * Version:           0.3.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            NextPay
 * License:           GPL-2.0-or-later
 * Text Domain:       cardsphere-core
 * Domain Path:       /languages
 *
 * @package CardSphere
 */

defined( 'ABSPATH' ) || exit;

define( 'CS_CORE_VERSION', '0.3.0' );
define( 'CS_CORE_DB_VERSION', '4' );
define( 'CS_CORE_FILE', __FILE__ );
define( 'CS_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'CS_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'CS_CORE_MIN_PHP', '7.4' );
define( 'CS_CORE_MIN_WP', '6.2' );

/**
 * Lightweight autoloader: CardSphere\Foo\Bar => includes/Foo/Bar.php
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'CardSphere\\';
		if ( strpos( $class, $prefix ) !== 0 ) {
			return;
		}
		$relative = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) );
		$path     = CS_CORE_DIR . 'includes/' . $relative . '.php';
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

register_activation_hook( __FILE__, array( 'CardSphere\\Core\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CardSphere\\Core\\Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		if ( ! CardSphere\Core\Requirements::met() ) {
			add_action( 'admin_notices', array( 'CardSphere\\Core\\Requirements', 'render_notice' ) );
			return;
		}
		CardSphere\Core\Plugin::instance()->boot();
	}
);
