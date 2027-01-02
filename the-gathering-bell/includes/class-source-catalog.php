<?php
namespace TheGatheringBell;

use InvalidArgumentException;

if (!defined('ABSPATH')) exit;

/** Versioned settings for a single installation. */
final class SourceCatalog {
    private const VERSION = 1;

    private function __construct(
        private array $sources,
        private ?string $default,
        private bool $invalid,
        private string $installation,
        private bool $aggregate = false
    ) {}

    private static function requireValid(bool $condition): void {
        if (!$condition) throw new InvalidArgumentException('Invalid calendar catalog.');
    }

    private static function available(array $source): bool {
        return $source['active'] && $source['publish'];
    }

    public static function read(array $settings): self {
        $catalog = $settings['catalog'] ?? null;
        self::requireValid(!array_key_exists('id', $settings) && is_array($catalog)
            && ($catalog['version'] ?? null) === self::VERSION
            && is_string($catalog['installation'] ?? null)
            && preg_match('/^[a-f0-9]{32}$/D', $catalog['installation'])
            && is_array($catalog['sources'] ?? null) && is_bool($catalog['invalid'] ?? null)
            && is_bool($catalog['aggregate'] ?? false)
            && array_key_exists('default', $catalog));
        $ids = [];
        foreach ($catalog['sources'] as $key => $source) {
            self::requireValid(is_string($key) && preg_match('/^[a-f0-9]{32}$/D', $key)
                && is_array($source) && is_string($source['name'] ?? null)
                && trim($source['name']) !== '' && is_bool($source['active'] ?? null)
                && self::validColor($source['color'] ?? '#0B3D6E')
                && is_bool($source['publish'] ?? null) && is_bool($source['federate'] ?? null)
                && (!$source['federate'] || self::available($source)));
            $id = Core::validate_calendar_id($source['google_id'] ?? null);
            self::requireValid($id !== null && $id !== '' && $id === $source['google_id']
                && !isset($ids[$id]));
            $ids[$id] = true;
        }
        $default = $catalog['default'];
        self::requireValid($default === null || (is_string($default)
            && isset($catalog['sources'][$default]) && self::available($catalog['sources'][$default])));
        self::requireValid(!$catalog['invalid'] || !$catalog['sources']);
        return new self($catalog['sources'], $default, $catalog['invalid'], $catalog['installation'],
            $catalog['aggregate'] ?? false);
    }

    private static function validColor(mixed $color): bool {
        return is_string($color) && preg_match('/^#[a-fA-F0-9]{6}$/D', $color);
    }

    public function setColor(string $key, string $color): void {
        self::requireValid(isset($this->sources[$key]) && self::validColor($color));
        $this->sources[$key]['color'] = strtoupper($color);
    }

    public function aggregate(): void {
        self::requireValid((bool)array_filter($this->sources, [self::class, 'available']));
        $this->aggregate = true;
    }

    /** Run only under the publication lease after the catalog-aware runtime is installed. */
    public static function migrateOption(): bool {
        $raw = Publication::raw(Core::SETTINGS);
        if ($raw === false) return false;
        $saved = $raw === null ? null : maybe_unserialize($raw);
        $next = self::migrate($saved);
        if ($next === $saved) return true;
        return self::writeOption($raw, $next);
    }

    public static function writeOption(?string $raw, array $next): bool {
        global $wpdb;
        if ($raw === null) {
            add_option(Core::SETTINGS, $next, '', false);
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare the exact option read before migration.
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",
                maybe_serialize($next), Core::SETTINGS, $raw
            ));
        }
        wp_cache_delete(Core::SETTINGS, 'options');
        wp_cache_delete('notoptions', 'options');
        wp_cache_delete('alloptions', 'options');
        return Publication::raw(Core::SETTINGS) === maybe_serialize($next);
    }

    /** null means absent option. */
    public static function migrate(mixed $saved): array {
        if (is_array($saved) && array_key_exists('catalog', $saved)) {
            // MC3 catalogs predate installation binding. Preserve their source identities.
            if (is_array($saved['catalog']) && !array_key_exists('installation', $saved['catalog'])) {
                $saved['catalog']['installation'] = bin2hex(random_bytes(16));
            }
            self::read($saved);
            return $saved;
        }
        $defaults = Core::defaults();
        $settings = array_replace($defaults, is_array($saved) ? $saved : []);
        $id = $saved === null || is_array($saved)
            ? Core::validate_calendar_id($settings['id'] ?? null) : null;
        $catalog = new self([], null, $id === null, bin2hex(random_bytes(16)));
        if ($id !== null && $id !== '') {
            $name = $settings['name'] ?? '';
            $catalog->default = $catalog->add($id, is_string($name) && trim($name) !== ''
                ? $name : $defaults['name'], true, true, false);
        }
        return $catalog->settings($settings);
    }

    public function settings(array $settings): array {
        unset($settings['id']);
        $settings['catalog'] = [
            'version' => self::VERSION, 'installation' => $this->installation, 'sources' => $this->sources,
            'default' => $this->default, 'invalid' => $this->invalid, 'aggregate' => $this->aggregate,
        ];
        return $settings;
    }

    public function add(string $googleId, string $name, bool $active = false,
        bool $publish = false, bool $federate = false): string {
        $id = Core::validate_calendar_id($googleId);
        $name = sanitize_text_field($name);
        self::requireValid($id !== null && $id !== '' && $name !== ''
            && (!$federate || ($active && $publish)));
        foreach ($this->sources as $source) {
            self::requireValid($source['google_id'] !== $id);
        }
        do {
            $key = bin2hex(random_bytes(16));
        } while (isset($this->sources[$key]));
        $this->sources[$key] = [
            'google_id' => $id, 'name' => $name, 'active' => $active,
            'publish' => $publish, 'federate' => $federate, 'color'=>'#0B3D6E',
        ];
        $this->invalid = false;
        return $key;
    }

    public function change(string $key, string $googleId, string $name, bool $active,
        bool $publish, bool $federate): string {
        self::requireValid(isset($this->sources[$key]));
        $old = $this->sources[$key];
        if (Core::validate_calendar_id($googleId) !== $old['google_id']) {
            // Validate before removing the old source. A replacement needs new consent.
            $replacement = $this->add($googleId, $name);
            $this->remove($key);
            return $replacement;
        }
        $name = sanitize_text_field($name);
        self::requireValid($name !== '' && (!$federate || ($active && $publish)));
        $this->sources[$key] = ['google_id' => $old['google_id'], 'name' => $name,
            'active' => $active, 'publish' => $publish, 'federate' => $federate,
            'color'=>$old['color'] ?? '#0B3D6E'];
        if ($this->default === $key && (!$active || !$publish)) $this->default = null;
        return $key;
    }

    public function remove(string $key): void {
        self::requireValid(isset($this->sources[$key]));
        unset($this->sources[$key]);
        if ($this->default === $key) $this->default = null;
    }

    public function select(string $key): void {
        self::requireValid(isset($this->sources[$key]) && self::available($this->sources[$key]));
        $this->default = $key;
        $this->aggregate = false;
    }

    /** Prepare a singular option only after stopping publication and backing up the catalog. */
    public static function rollback(array $settings, ?string $selected): array {
        $catalog = self::read($settings);
        if ($selected !== null) $catalog->select($selected);
        unset($settings['catalog']);
        $settings['id'] = $selected === null ? '' : $catalog->sources[$selected]['google_id'];
        return $settings;
    }
}
