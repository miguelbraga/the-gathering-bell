<?php
namespace TheGatheringBell;

use InvalidArgumentException;

if (!defined('ABSPATH')) exit;

final class CatalogAdmin {
    public static function generator(): string {
        $scope = Selection::scope(Core::settings());
        if (!$scope) return '';
        $html = '<p><label for="gathering-bell-gen-sources">'.esc_html__('Calendars', 'the-gathering-bell').
            '</label><br><select multiple id="gathering-bell-gen-sources">';
        foreach ($scope as $source) {
            $html .= '<option value="'.esc_attr($source['id']).'">'.esc_html($source['name']).'</option>';
        }
        return $html.'</select><br>'.esc_html__('Leave unselected to use the public view.', 'the-gathering-bell').'</p>';
    }
    public static function change(array $settings, string $operation, array $input): array {
        $catalog = SourceCatalog::read($settings);
        $key = $input['source'] ?? '';
        if (!is_string($key)) throw new InvalidArgumentException();
        if ($operation === 'remove') {
            if (($input['confirm'] ?? null) !== '1') throw new InvalidArgumentException();
            $catalog->remove($key);
        } elseif ($operation === 'select') {
            if ($key === 'aggregate') $catalog->aggregate();
            else $catalog->select($key);
        } elseif ($operation === 'save') {
            foreach (['name','google_id','color'] as $field) {
                if (!is_string($input[$field] ?? null)) throw new InvalidArgumentException();
            }
            foreach (['active','publish','federate'] as $field) {
                if (isset($input[$field]) && $input[$field] !== '1') throw new InvalidArgumentException();
            }
            $id = $input['google_id'];
            $name = $input['name'];
            $active = isset($input['active']);
            $publish = isset($input['publish']);
            $federate = isset($input['federate']);
            if ($key === '') {
                $key = $catalog->add($id, $name, $active, $publish, $federate);
            } else {
                $key = $catalog->change($key, $id, $name, $active, $publish, $federate);
            }
            $catalog->setColor($key, $input['color']);
        } else {
            throw new InvalidArgumentException();
        }
        return $catalog->settings($settings);
    }

    public static function form(string $operation, string $revision, string $key = ''): void {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        $fields = ['action'=>'gathering_bell_catalog', 'operation'=>$operation, 'revision'=>$revision];
        if ($key !== '') $fields['source'] = $key;
        foreach ($fields as $name=>$value) {
            echo '<input type="hidden" name="'.esc_attr($name).'" value="'.esc_attr($value).'">';
        }
        wp_nonce_field('gathering_bell_catalog_'.$operation);
    }

    private static function confirm(string $label): void {
        echo '<p><label><input type="checkbox" name="confirm" value="1" required> '.esc_html($label).'</label></p>';
    }

    public static function migration(string $revision): void {
        echo '<h2>'.esc_html__('Multiple calendars', 'the-gathering-bell').'</h2><p>'.
            esc_html__('Migration keeps the current calendar as the default and clears its cache. Events may be unavailable until the next successful synchronization.', 'the-gathering-bell').'</p>';
        self::form('migrate', $revision);
        self::confirm(__('I understand that publication may be interrupted.', 'the-gathering-bell'));
        submit_button(__('Migrate settings', 'the-gathering-bell'), 'secondary');
        echo '</form>';
    }

    private static function source(string $revision, string $key, array $source): void {
        $title = $key === '' ? __('Add calendar', 'the-gathering-bell') : $source['name'];
        echo '<details'.($key === '' ? ' open' : '').'><summary>';
        if ($key !== '') self::marker($source);
        echo '<strong>'.esc_html($title).'</strong></summary>';
        self::form('save', $revision, $key);
        foreach (['name'=>__('Calendar name', 'the-gathering-bell'), 'google_id'=>__('Google Calendar ID', 'the-gathering-bell'),
            'color'=>__('Calendar color', 'the-gathering-bell')] as $name=>$label) {
            echo '<p><label>'.esc_html($label).' <input required type="'.($name==='color' ? 'color' : 'text').
                '" name="'.esc_attr($name).'" value="'.esc_attr($source[$name] ?? ($name==='color' ? '#0B3D6E' : '')).'"></label></p>';
        }
        foreach (['active'=>__('Active', 'the-gathering-bell'), 'publish'=>__('Authorize publication', 'the-gathering-bell'),
            'federate'=>__('Include in federation export', 'the-gathering-bell')] as $name=>$label) {
            echo '<p><label><input type="checkbox" name="'.esc_attr($name).'" value="1" '.
                checked($source[$name] ?? false, true, false).'> '.esc_html($label).'</label></p>';
        }
        echo '<p>'.esc_html__('The export includes only selected public calendars. Other public events remain available through the REST API.', 'the-gathering-bell').'</p>';
        submit_button($key === '' ? $title : __('Save calendar', 'the-gathering-bell'));
        echo '</form>';
        if ($key !== '') {
            self::form('remove', $revision, $key);
            self::confirm(__('Remove this calendar from the site.', 'the-gathering-bell'));
            submit_button(__('Remove calendar', 'the-gathering-bell'), 'secondary');
            echo '</form>';
        }
        echo '</details>';
    }

    private static function marker(array $source): void {
        $color = $source['color'] ?? '#0B3D6E';
        echo '<span aria-hidden="true" style="display:inline-block;width:1em;height:1em;margin-inline-end:.5em;border:1px solid currentColor;background-color:'.esc_attr($color).'"></span>';
    }

    private static function actions(string $revision, string $key = ''): void {
        foreach (['sync'=>__('Synchronize now', 'the-gathering-bell'),
            'clear'=>__('Clear cache and diagnostics', 'the-gathering-bell')] as $op=>$label) {
            self::form($op, $revision, $key);
            submit_button($label, 'secondary');
            echo '</form>';
        }
    }

    private static function date(?int $time): string {
        return $time ? wp_date(Core::date_format().' '.Core::time_format(), $time, Core::display_timezone())
            : __('No data', 'the-gathering-bell');
    }

    public static function diagnostics(array $settings, array $data): void {
        $valid = $count = 0;
        $results = [
            'capacity'=>__('Synchronization budget exceeded.', 'the-gathering-bell'),
            'identity'=>__('Shared credentials rejected.', 'the-gathering-bell'),
            'authorization'=>__('Calendar access denied.', 'the-gathering-bell'),
            'quota'=>__('Google request limit reached.', 'the-gathering-bell'),
            'temporary'=>__('Temporary synchronization failure.', 'the-gathering-bell'),
        ];
        $origins = ['front'=>__('On demand', 'the-gathering-bell'), 'manual'=>__('Manual', 'the-gathering-bell'), 'cron'=>'WP-Cron'];
        foreach ($settings['catalog']['sources'] as $key=>$source) {
            $entry = $data['sources'][$key] ?? [];
            $state = $entry['state'] ?? [];
            $cache = CatalogPublication::snapshot($data, $settings, $key);
            $last = $entry['last_success'] ?? $entry['snapshot']['at'] ?? null;
            $expiry = $last ? $last + $settings['max_age'] * 60 : null;
            $valid += (int)(bool)$cache;
            $events = count($cache['events'] ?? []);
            $count += $events;
            $status = $cache ? __('Valid', 'the-gathering-bell') : ($expiry && $expiry <= time()
                ? __('Expired', 'the-gathering-bell') : __('No data', 'the-gathering-bell'));
            $result = !empty($state['ok']) ? Core::diagnostic_message('Synchronization completed.')
                : ($results[$state['failure'] ?? ''] ?? __('No data', 'the-gathering-bell'));
            if (!$cache && ($state['failure'] ?? '') === 'capacity') {
                $result = __('No valid cache. The calendar exceeds the available synchronization budget.', 'the-gathering-bell');
            }
            echo '<h2>';
            self::marker($source);
            echo esc_html($source['name']).'</h2><table class="widefat striped"><tbody>';
            $rows = [
                __('Active', 'the-gathering-bell')=>$source['active'] ? __('Yes', 'the-gathering-bell') : __('No', 'the-gathering-bell'),
                __('Publication authorized', 'the-gathering-bell')=>$source['publish'] ? __('Yes', 'the-gathering-bell') : __('No', 'the-gathering-bell'),
                __('Cached events', 'the-gathering-bell')=>$events,
                __('Last attempt', 'the-gathering-bell')=>self::date($state['at'] ?? null),
                __('Last successful synchronization', 'the-gathering-bell')=>self::date($last),
                __('Cache status', 'the-gathering-bell')=>$status,
                __('Expiry', 'the-gathering-bell')=>self::date($expiry),
                __('Last attempt source', 'the-gathering-bell')=>$origins[$state['source'] ?? ''] ?? __('No data', 'the-gathering-bell'),
                __('Result', 'the-gathering-bell')=>$result,
            ];
            foreach ($rows as $label=>$value) {
                echo '<tr><th scope="row">'.esc_html($label).'</th><td>'.esc_html((string)$value).'</td></tr>';
            }
            echo '</tbody></table>';
            if ($entry) self::actions($data['revision'], $key);
        }
        echo '<h2>'.esc_html__('All authorized calendars', 'the-gathering-bell').'</h2><p>'.
            esc_html__('Valid caches', 'the-gathering-bell').' '.esc_html($valid.'/'.count($data['sources'])).' · '.
            esc_html__('Cached events', 'the-gathering-bell').' '.esc_html((string)$count).'</p>';
        echo '<p>'.esc_html__('Experimental limits for multiple calendars: 10 sources and 20 calendar requests per run, 5,000 events and 2 MiB of publication data in total.', 'the-gathering-bell').'</p>';
        if ($data['sources']) self::actions($data['revision']);
    }

    public static function settings(array $catalog, string $revision): void {
        echo '<h2>'.esc_html__('Multiple calendars', 'the-gathering-bell').'</h2><p>'.
            esc_html__('Share only publication calendars with the same service account as a reader. Replacing a Google Calendar ID requires new authorization and selection.', 'the-gathering-bell').'</p>';
        self::form('select', $revision);
        $selection = ($catalog['aggregate'] ?? false) ? 'aggregate' : $catalog['default'];
        echo '<label>'.esc_html__('Public view', 'the-gathering-bell').' <select name="source" required>';
        echo '<option value="">'.esc_html__('Select a calendar', 'the-gathering-bell').'</option>';
        $options = [];
        foreach ($catalog['sources'] as $key=>$source) {
            if ($source['active'] && $source['publish']) $options[$key] = $source['name'];
        }
        if ($options) $options['aggregate'] = __('All authorized calendars', 'the-gathering-bell');
        foreach ($options as $key=>$name) {
            echo '<option value="'.esc_attr($key).'" '.selected($selection, $key, false).'>'.esc_html($name).'</option>';
        }
        echo '</select></label>';
        submit_button(__('Save public view', 'the-gathering-bell'));
        echo '</form>';
        foreach ($catalog['sources'] as $key=>$source) self::source($revision, $key, $source);
        self::source($revision, '', []);
    }
}
