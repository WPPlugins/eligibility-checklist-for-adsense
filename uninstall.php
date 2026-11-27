<?php
/**
 * Uninstall script for Eligibility Checklist for AdSense
 *
 * This file is executed when the user deletes the plugin from WordPress.
 * It must not load WordPress functionality directly unless uninstall context is verified.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete plugin-specific transients
delete_transient( 'ecfa_adsense_audit_results_v8' );
delete_transient( 'ecfa_adsense_audit_timestamp' );

// Delete plugin options (if you add more settings later, add them here)
delete_option( 'ecfa_settings' );

// Delete upload directory assets created by activation
$upload_dir = wp_upload_dir();
$ecfa_dir = trailingslashit( $upload_dir['basedir'] ) . 'eligibility-checklist-for-adsense';

// Safely remove files inside uploads directory
if ( file_exists( $ecfa_dir ) && is_dir( $ecfa_dir ) ) {

    $files = glob( $ecfa_dir . '/*' );

    if ( is_array( $files ) ) {
        foreach ( $files as $file ) {
            if ( is_file( $file ) ) {
                @unlink( $file );
            }
        }
    }

    // Remove the directory itself
    @rmdir( $ecfa_dir );
}