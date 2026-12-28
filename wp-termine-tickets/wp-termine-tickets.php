<?php
/**
 * Plugin Name:       WP Termine & Tickets
 * Plugin URI:        https://github.com/troesner-clesk/wp-termine-tickets
 * Description:       Veranstaltungen mit Datum, Uhrzeit, Stadt, Location, Ticket-Link und Preis pflegen, mit dem Block „Termine“ samt Suche und Filtern (Stadt, Location, Monat) anzeigen und jedem Termin eine eigene Seite zum Teilen geben.
 * Version:           2.1.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Clesk Digital GmbH
 * Author URI:        https://clesk.de
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-termine-tickets
 * Update URI:        https://github.com/troesner-clesk/wp-termine-tickets
 *
 * @package Termine_Tickets
 */

defined( 'ABSPATH' ) || exit;

define( 'TERMINE_TICKETS_VERSION', '2.1.0' );
define( 'TERMINE_TICKETS_DIR', plugin_dir_path( __FILE__ ) );
define( 'TERMINE_TICKETS_URL', plugin_dir_url( __FILE__ ) );

require_once TERMINE_TICKETS_DIR . 'includes/class-events.php';
require_once TERMINE_TICKETS_DIR . 'includes/class-render.php';
require_once TERMINE_TICKETS_DIR . 'includes/class-block.php';
require_once TERMINE_TICKETS_DIR . 'includes/class-single.php';

Termine_Tickets_Events::init();
Termine_Tickets_Block::init();
Termine_Tickets_Single::init();

register_activation_hook( __FILE__, array( 'Termine_Tickets_Events', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Termine_Tickets_Events', 'deactivate' ) );

if ( is_admin() ) {
	require_once TERMINE_TICKETS_DIR . 'includes/class-admin.php';
	Termine_Tickets_Admin::init();
}
