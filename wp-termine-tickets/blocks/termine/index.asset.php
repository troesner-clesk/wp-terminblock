<?php
/**
 * Abhängigkeiten des Editor-Skripts (ohne Build-Schritt gepflegt).
 *
 * @package Termine_Tickets
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
	'version'      => defined( 'TERMINE_TICKETS_VERSION' ) ? TERMINE_TICKETS_VERSION : '1.0.0',
);
