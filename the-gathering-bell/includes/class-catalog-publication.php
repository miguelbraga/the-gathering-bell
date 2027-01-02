<?php
namespace TheGatheringBell;

if (!defined('ABSPATH')) exit;

/** One catalog and one publication lease per site. The settings option owns the configuration. */
final class CatalogPublication {
    public const SCHEMA = 3;
    public const SOURCES_PER_RUN = 10;
    public const MAX_BYTES = 2 * 1024 * 1024;

    /** Existing schema 3 rows adopt their current revision on the first lease acquisition. */
    public static function editorialRevision(array $data): string {
        return $data['editorial_revision'] ?? $data['revision'] ?? '';
    }

    public static function prepare(array $lease): array|false {
        $raw = Publication::raw(Core::SETTINGS);
        if (!is_string($raw)) return false;
        $settings = maybe_unserialize($raw);
        if (!is_array($settings)) return false;
        try {
            SourceCatalog::read($settings);
        } catch (\InvalidArgumentException $e) {
            return false;
        }
        $catalog = $settings['catalog'];
        $previous = $lease['data'];
        $same = ($previous['schema'] ?? null) === self::SCHEMA
            && ($previous['installation'] ?? null) === $catalog['installation'];
        $configuration = hash('sha256', $raw);
        $data = [
            'active'=>true, 'until'=>$previous['until'], 'schema'=>self::SCHEMA,
            'installation'=>$catalog['installation'], 'configuration'=>$configuration,
            'editorial_revision'=>$same && ($previous['configuration'] ?? null) === $configuration
                ? self::editorialRevision($previous) : bin2hex(random_bytes(16)),
            'cursor'=>$same ? ($previous['cursor'] ?? null) : null,
            'token'=>$same ? ($previous['token'] ?? null) : null,
            'sources'=>[],
        ];
        foreach ($catalog['sources'] as $key=>$source) {
            if (!$source['active'] || !$source['publish']) continue;
            $fingerprint = Core::fingerprint($source['google_id']);
            $old = $same ? ($previous['sources'][$key] ?? []) : [];
            $data['sources'][$key] = ($old['fingerprint'] ?? null) === $fingerprint
                ? $old : ['fingerprint'=>$fingerprint, 'snapshot'=>[], 'state'=>[], 'next'=>0];
        }
        if (!is_string($data['cursor']) || !isset($data['sources'][$data['cursor']])) $data['cursor'] = null;
        if (!$data['sources']) $data['token'] = null;
        if ($lease['data']['until'] <= time() || !self::matches($data, $settings)) return false;
        return Publication::replace($lease, $data);
    }

    public static function matches(array $data, array $settings): bool {
        $raw = Publication::raw(Core::SETTINGS);
        return is_string($raw) && ($data['schema'] ?? null) === self::SCHEMA
            && is_array($data['sources'] ?? null) && array_key_exists('cursor', $data)
            && isset($settings['catalog']['installation'])
            && ($data['configuration'] ?? null) === hash('sha256', $raw)
            && ($data['installation'] ?? null) === ($settings['catalog']['installation'] ?? null)
            && maybe_unserialize($raw) === $settings;
    }

    /** Rotate ties after the last attempted source and prioritize the earliest expiry. */
    public static function due(array $data, array $settings, string $trigger, ?array $selected = null): array {
        $keys = array_keys($data['sources']);
        $position = array_search($data['cursor'], $keys, true);
        if ($position !== false) {
            $keys = array_merge(array_slice($keys, $position + 1), array_slice($keys, 0, $position + 1));
        }
        $now = time();
        $due = [];
        foreach ($keys as $key) {
            if ($selected !== null && !in_array($key,$selected,true)) continue;
            $entry = $data['sources'][$key];
            $cache = self::snapshot($data, $settings, $key);
            if ($trigger !== 'manual' && (($entry['next'] ?? 0) > $now
                || ($cache && $now - $cache['at'] < $settings['interval'] * 60))) continue;
            $due[$key] = $cache['at'] ?? 0;
        }
        asort($due, SORT_NUMERIC);
        return array_slice(array_keys($due), 0, self::SOURCES_PER_RUN);
    }

    /** A single source retains the 1.0.1 limits, including large valid snapshots. */
    public static function fits(array $data, int $previousBytes = 0): bool {
        if (count($data['sources']) <= 1) return true;
        $count = 0;
        foreach ($data['sources'] as $entry) {
            $count += count($entry['snapshot']['events'] ?? []);
            if ($count > Core::MAX_EVENTS) return false;
        }
        $json = wp_json_encode($data);
        if (!is_string($json) || strlen($json) > self::MAX_BYTES) return false;
        // wpdb holds the old value, new value, escaped arguments and formatted query together.
        // Leave room for those copies before attempting an aggregate write on constrained hosts.
        $limit = ini_parse_quantity((string)ini_get('memory_limit'));
        return $limit <= 0 || memory_get_usage(true) + 6 * ($previousBytes + strlen($json)) <= $limit;
    }

    public static function view(array $data, array $settings, array $denied, ?array $keys = null): array {
        if (!Selection::authorized($settings, $keys)) return [];
        $scope = Selection::scope($settings);
        if ($keys !== null) $scope = array_intersect_key($scope, array_flip($keys));
        $identify = $keys !== null || !empty($settings['catalog']['aggregate']);
        $events = [];
        $oldest = null;
        $partial = false;
        foreach ($scope as $key=>$identity) {
            $cache = isset($denied[$key]) ? [] : self::snapshot($data, $settings, $key);
            if (!$cache) {
                $partial = true;
                continue;
            }
            if (!$identify) return $cache;
            $oldest = min($oldest ?? $cache['at'], $cache['at']);
            foreach ($cache['events'] as $event) {
                if (!is_array($event)) continue;
                $event['source'] = $identity;
                $events[] = $event;
            }
        }
        if ($oldest === null) return [];
        return ['at'=>$oldest, 'events'=>RestApi::ordered($events), 'partial'=>$partial];
    }

    public static function snapshot(array $data, array $settings, string $key): array {
        $source = $settings['catalog']['sources'][$key] ?? [];
        if (($source['active'] ?? null) !== true || ($source['publish'] ?? null) !== true) return [];
        $entry = $data['sources'][$key] ?? [];
        $cache = $entry['snapshot'] ?? [];
        if (!is_array($cache) || ($cache['schema'] ?? null) !== 2
            || !is_int($cache['at'] ?? null) || $cache['at'] <= 0 || $cache['at'] > time()
            || time() - $cache['at'] >= (int)$settings['max_age'] * 60
            || !is_array($cache['events'] ?? null) || count($cache['events']) > Core::MAX_EVENTS
            || ($cache['calendar'] ?? null) !== Core::fingerprint($source['google_id'])
            || ($entry['fingerprint'] ?? null) !== $cache['calendar']) return [];
        return $cache;
    }
}
