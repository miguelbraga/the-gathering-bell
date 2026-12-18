<?php
/**
 * Uninstall data owned by The Gathering Bell on a single-site installation.
 * Settings are retained by default to allow a safe reinstall or rollback.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) exit;

// Network-wide data removal is deliberately not supported. Deactivate on each site first.
if (is_multisite()) return;

require_once __DIR__ . '/includes/class-publication.php';
$gathering_bell_stopped = \TheGatheringBell\Publication::stop();
if (!$gathering_bell_stopped) {
    wp_die(esc_html__('Unexpected synchronization error.', 'the-gathering-bell'), '', ['response'=>503]);
}
wp_clear_scheduled_hook('gathering_bell_poc_sync');

// Preserve the old cleanup guard during upgrade from an earlier implementation.
$gathering_bell_lock = \TheGatheringBell\Publication::raw('gathering_bell_poc_lock');
if ($gathering_bell_lock === false) return;
if ($gathering_bell_lock !== null) {
    if (!is_string($gathering_bell_lock)) return;
    if (preg_match('/\A[0-9]+\z/', $gathering_bell_lock)) {
        if ((int) $gathering_bell_lock + 600 > time()) return;
    } elseif (!preg_match('/\A([0-9]+):[a-f0-9]{32}\z/', $gathering_bell_lock, $gathering_bell_parts)
        || (int) $gathering_bell_parts[1] > time()) return;
}

// No active worker should remain after deactivation and expiry of the lock.
delete_option('gathering_bell_poc_cache');
delete_option('gathering_bell_poc_state');
delete_option('gathering_bell_poc_lock');
delete_transient('gathering_bell_poc_token');

// Only explicit opt-in permits removal of administrative settings.
if (defined('GATHERING_BELL_DELETE_DATA_ON_UNINSTALL') && GATHERING_BELL_DELETE_DATA_ON_UNINSTALL === true) {
    foreach (['gathering_bell_settings','gathering_bell_display_settings','gathering_bell_integration_settings'] as $gathering_bell_option) {
        delete_option($gathering_bell_option);
    }
}
// Never delete data owned by another plugin, wp-config.php or Google credentials.
\TheGatheringBell\Publication::remove_stopped($gathering_bell_stopped);
