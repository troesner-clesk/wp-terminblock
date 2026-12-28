<?php
/**
 * Abhängigkeiten des Editor-Skripts (ohne Build-Schritt gepflegt).
 *
 * @package Terminblock
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
	'version'      => defined( 'TERMINBLOCK_VERSION' ) ? TERMINBLOCK_VERSION : '1.0.0',
);
