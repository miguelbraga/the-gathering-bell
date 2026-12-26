<?php
namespace TheGatheringBell;

if ( ! defined( 'ABSPATH' ) ) exit;

/** One non-autoloaded option is the authority for a site's publication and lease. */
final class Publication {
    const OPTION = 'gathering_bell_publication';

    public static function raw($name) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Publication decisions require the database row.
        $value = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name));
        return $wpdb->last_error === '' ? $value : false;
    }

    public static function read() {
        $raw = self::raw(self::OPTION);
        if (!is_string($raw)) return $raw;
        $data = json_decode($raw, true);
        if (!is_array($data) || !is_bool($data['active'] ?? null) || !is_int($data['until'] ?? null)
            || !is_string($data['revision'] ?? null) || !preg_match('/\A[a-f0-9]{32}\z/', $data['revision'])) return false;
        if (array_key_exists('editorial_revision', $data) && (!is_string($data['editorial_revision'])
            || !preg_match('/\A[a-f0-9]{32}\z/', $data['editorial_revision']))) return false;
        return ['raw' => $raw, 'data' => $data];
    }

    private static function empty_data($active) {
        return ['active'=>$active, 'until'=>0, 'snapshot'=>[], 'state'=>[], 'token'=>null];
    }

    /** Each successor is unique. wpdb replay cannot apply the same transition twice. */
    public static function replace($previous, $data) {
        global $wpdb;
        $data['revision'] = bin2hex(random_bytes(16));
        $next = wp_json_encode($data);
        if (!is_string($next)) return false;
        if ($previous === null) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Insert only when no authority exists. Never overwrite a concurrent initialization.
            $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::OPTION, $next));
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Lease, publication and revocation change together under a single exact predicate.
            $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s", $next, self::OPTION, $previous['raw']));
        }
        // A reconnect may have replayed an operation which already succeeded.
        if (self::raw(self::OPTION) !== $next) return false;
        wp_cache_delete(self::OPTION, 'options');
        wp_cache_delete('notoptions', 'options');
        return ['raw'=>$next, 'data'=>$data];
    }

    public static function start($reactivate = false) {
        $row = self::read();
        if ($row === false) return false;
        if ($row !== null && ($row['data']['active'] || !$reactivate)) return $row['data']['active'];
        return self::replace($row, self::empty_data(true)) !== false;
    }

    public static function stop() {
        for ($attempt=0; $attempt<4; ++$attempt) {
            $row = self::read();
            if ($row === false) return false;
            if ($row !== null && !$row['data']['active']) return $row;
            $stopped = self::replace($row, self::empty_data(false));
            if ($stopped !== false) return $stopped;
        }
        return false;
    }

    public static function remove_stopped($row) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete only this uninstall's exact stopped revision.
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = %s", self::OPTION, $row['raw']));
        wp_cache_delete(self::OPTION, 'options');
        wp_cache_delete('notoptions', 'options');
    }
}
