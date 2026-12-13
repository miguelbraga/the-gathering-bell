<?php
/**
 * Uninstall data owned by The Gathering Bell on a single-site installation.
 * Settings are retained by default to allow a safe reinstall or rollback.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) exit;

// Network-wide data removal is deliberately not supported. Deactivate on each site first.
if (is_multisite()) return;

// Deactivation normally cancels the hook; also remove it on explicit deletion.
wp_clear_scheduled_hook('gathering_bell_poc_sync');
global $wpdb;
// A previously started synchronization may still own the lock. Never steal it.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the authoritative atomic lock, not the options cache.
$gathering_bell_lock = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'gathering_bell_poc_lock'));
if (is_string($gathering_bell_lock) && (int) explode(':', $gathering_bell_lock, 2)[0] > time()) return;

// No active worker should remain after deactivation and expiry of the lock.
delete_option('gathering_bell_poc_cache');
delete_option('gathering_bell_poc_state');
delete_option('gathering_bell_poc_lock');
delete_transient('gathering_bell_poc_token');

// Only explicit opt-in permits removal of administrative settings and migration marker.
if (defined('GATHERING_BELL_DELETE_DATA_ON_UNINSTALL') && GATHERING_BELL_DELETE_DATA_ON_UNINSTALL === true) {
    foreach (['gathering_bell_settings','gathering_bell_display_settings','gathering_bell_integration_settings','gathering_bell_legacy_migration'] as $gathering_bell_option) {
        delete_option($gathering_bell_option);
    }
}
// Never delete legacy Agenda Paroquial settings, wp-config.php or Google credentials.
