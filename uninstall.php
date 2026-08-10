<?php
/**
 * Uninstall handler for Floating Image Button.
 *
 * @package Floating_Image_Button
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'fib_settings' );
