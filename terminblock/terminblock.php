<?php
/**
 * Plugin Name:       Terminblock
 * Plugin URI:        https://github.com/troesner-clesk/wp-terminblock
 * Description:       Veranstaltungen mit Datum, Uhrzeit, Stadt, Location, Ticket-Link und Preis pflegen, mit dem Block „Termine“ samt Suche und Filtern (Stadt, Location, Monat) anzeigen und jedem Termin eine eigene Seite zum Teilen geben.
 * Version:           2.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Clesk Digital GmbH
 * Author URI:        https://clesk.de
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       terminblock
 * Update URI:        https://github.com/troesner-clesk/wp-terminblock
 *
 * @package Terminblock
 */

defined( 'ABSPATH' ) || exit;

define( 'TERMINBLOCK_VERSION', '2.0.0' );
define( 'TERMINBLOCK_DIR', plugin_dir_path( __FILE__ ) );
define( 'TERMINBLOCK_URL', plugin_dir_url( __FILE__ ) );

require_once TERMINBLOCK_DIR . 'includes/class-events.php';
require_once TERMINBLOCK_DIR . 'includes/class-render.php';
require_once TERMINBLOCK_DIR . 'includes/class-block.php';
require_once TERMINBLOCK_DIR . 'includes/class-single.php';

Terminblock_Events::init();
Terminblock_Block::init();
Terminblock_Single::init();

register_activation_hook( __FILE__, array( 'Terminblock_Events', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Terminblock_Events', 'deactivate' ) );

if ( is_admin() ) {
	require_once TERMINBLOCK_DIR . 'includes/class-admin.php';
	Terminblock_Admin::init();
}
