<?php
namespace TheGatheringBell;

use InvalidArgumentException;

if (!defined('ABSPATH')) exit;

final class CatalogAdmin {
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
            foreach (['active','publish'] as $field) {
                if (isset($input[$field]) && $input[$field] !== '1') throw new InvalidArgumentException();
            }
            $id = $input['google_id'];
            $name = $input['name'];
            $active = isset($input['active']);
            $publish = isset($input['publish']);
            if ($key === '') {
                $key = $catalog->add($id, $name, $active, $publish);
            } else {
                $key = $catalog->change($key, $id, $name, $active, $publish,
                    $active && $publish && ($settings['catalog']['sources'][$key]['federate'] ?? false));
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
        echo '<details'.($key === '' ? ' open' : '').'><summary><strong>'.esc_html($title).'</strong></summary>';
        self::form('save', $revision, $key);
        foreach (['name'=>__('Calendar name', 'the-gathering-bell'), 'google_id'=>__('Google Calendar ID', 'the-gathering-bell'),
            'color'=>__('Calendar color', 'the-gathering-bell')] as $name=>$label) {
            echo '<p><label>'.esc_html($label).' <input required type="'.($name==='color' ? 'color' : 'text').
                '" name="'.esc_attr($name).'" value="'.esc_attr($source[$name] ?? ($name==='color' ? '#0B3D6E' : '')).'"></label></p>';
        }
        foreach (['active'=>__('Active', 'the-gathering-bell'), 'publish'=>__('Authorize publication', 'the-gathering-bell')] as $name=>$label) {
            echo '<p><label><input type="checkbox" name="'.esc_attr($name).'" value="1" '.
                checked($source[$name] ?? false, true, false).'> '.esc_html($label).'</label></p>';
        }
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
