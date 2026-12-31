<?php
/**
 * Uninstall cleanup for SubClear UK DMCC Guard.
 *
 * @package SubClear_UK_DMCC
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'subclear_uk_dmcc_settings' );
delete_option( 'subclear_uk_dmcc_audit_log' );
