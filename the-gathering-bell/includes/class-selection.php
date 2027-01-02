<?php
namespace TheGatheringBell;

use InvalidArgumentException;

if (!defined('ABSPATH')) exit;

final class Selection {
    const MAX_IDS = 50;

    public static function scope(array $settings, bool $federation = false): array {
        $catalog = $settings['catalog'] ?? [];
        $out = [];
        foreach ($catalog['sources'] ?? [] as $key=>$source) {
            if (($source['active'] ?? null) !== true || ($source['publish'] ?? null) !== true) continue;
            if ($federation && ($source['federate'] ?? null) !== true) continue;
            if (empty($catalog['aggregate']) && ($catalog['default'] ?? null) !== $key) continue;
            $out[$key] = ['id'=>$key, 'name'=>$source['name'], 'color'=>$source['color'] ?? '#0B3D6E'];
        }
        return $out;
    }

    public static function parse(array $params): ?array {
        if (!array_key_exists('sources',$params) && !array_key_exists('fontes',$params)) return null;
        $value = $params['sources'] ?? $params['fontes'] ?? null;
        if (!is_string($value) || strlen($value) > self::MAX_IDS * 34 ||
            (array_key_exists('sources',$params) && array_key_exists('fontes',$params))) {
            throw new InvalidArgumentException('Invalid selector',400);
        }
        $ids = explode(',', $value);
        if (count($ids)>self::MAX_IDS) throw new InvalidArgumentException('Invalid selector',400);
        $unique = [];
        foreach ($ids as $id) {
            $id = strtolower(trim($id,' '));
            if (!preg_match('/^[a-f0-9]{32}$/D',$id)) throw new InvalidArgumentException('Invalid selector',400);
            $unique[$id] = true;
        }
        $keys = array_keys($unique);
        sort($keys,SORT_STRING);
        return $keys;
    }

    public static function authorized(array $settings, ?array $keys): bool {
        if ($keys === null) return true;
        return $keys && !array_diff($keys, array_keys(self::scope($settings)));
    }

    public static function resolve(array $atts): ?array {
        $keys = self::parse($atts);
        if (!self::authorized(Core::settings(),$keys)) throw new InvalidArgumentException('Unavailable selector',404);
        return $keys;
    }

    public static function params(?array $keys): array {
        return $keys === null ? [] : ['sources'=>implode(',', $keys)];
    }
}
