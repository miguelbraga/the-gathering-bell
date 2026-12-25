<?php
namespace TheGatheringBell;

if (!defined('ABSPATH')) exit;

/** One catalog and one publication lease per site. The settings option owns the configuration. */
final class CatalogPublication {
    public const SCHEMA = 3;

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
        $data = [
            'active'=>true, 'until'=>$previous['until'], 'schema'=>self::SCHEMA,
            'installation'=>$catalog['installation'], 'configuration'=>hash('sha256', $raw),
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
            && ($data['configuration'] ?? null) === hash('sha256', $raw)
            && ($data['installation'] ?? null) === ($settings['catalog']['installation'] ?? null)
            && maybe_unserialize($raw) === $settings;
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
