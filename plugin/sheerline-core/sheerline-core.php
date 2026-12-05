<?php
/**
 * Plugin Name:       Sheerline Core
 * Description:       Services, instant-estimate quote and booking requests (crew capacity per arrival window), request inbox and jobs board, service areas with ZIP check, testimonials, REST API, custom blocks and structured data for the Sheerline exterior-cleaning theme.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Axelink Systems
 * Author URI:        https://axelinksystems.com
 * License:           GPL-2.0-or-later
 * Text Domain:       sheerline-core
 */

defined( 'ABSPATH' ) || exit;

define( 'SHEERLINE_CORE_VERSION', '1.0.0' );
define( 'SHEERLINE_CORE_FILE', __FILE__ );
define( 'SHEERLINE_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SHEERLINE_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once SHEERLINE_CORE_DIR . 'inc/helpers.php';
require_once SHEERLINE_CORE_DIR . 'inc/post-types.php';
require_once SHEERLINE_CORE_DIR . 'inc/requests.php';
require_once SHEERLINE_CORE_DIR . 'inc/rest.php';
require_once SHEERLINE_CORE_DIR . 'inc/admin.php';
require_once SHEERLINE_CORE_DIR . 'inc/board.php';
require_once SHEERLINE_CORE_DIR . 'inc/settings.php';
require_once SHEERLINE_CORE_DIR . 'inc/blocks.php';
require_once SHEERLINE_CORE_DIR . 'inc/schema.php';
require_once SHEERLINE_CORE_DIR . 'inc/seed.php';

register_activation_hook(
	__FILE__,
	static function () {
		sheerline_register_post_types();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
