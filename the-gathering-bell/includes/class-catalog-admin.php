<?php
namespace TheGatheringBell;

use InvalidArgumentException;

if (!defined('ABSPATH')) exit;

final class CatalogAdmin {
    public static function generator(): string {
        $scope = Selection::scope(Core::settings());
        if (!$scope) return '';
        $html = '<fieldset id="gathering-bell-gen-sources" aria-describedby="gathering-bell-sources-help"><legend>'.
            esc_html__('Calendars in the public view', 'the-gathering-bell').'</legend>';
        $html .= '<p id="gathering-bell-sources-help" class="description">'.
            esc_html__('Leave unselected to follow the current public view. Selecting calendars fixes the list, even if you select all of them. Each must still be authorized.', 'the-gathering-bell').'</p>';
        foreach ($scope as $source) {
            $html .= '<label><input type="checkbox" value="'.esc_attr($source['id']).'"> '.esc_html($source['name']).'</label>';
        }
        return $html.'</fieldset>';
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
        // Multiple forms share the required nonce name, but must not share a DOM id.
        $nonce = wp_nonce_field('gathering_bell_catalog_'.$operation, '_wpnonce', true, false);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core generates and escapes both hidden fields.
        echo str_replace(' id="_wpnonce"', '', (string)$nonce);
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

    private static function focused(string $key): bool {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only disclosure. Strict comparison with the known string rejects arrays and altered keys before normalization.
        if ($key === '' || !isset($_GET['gathering_bell_source']) || $_GET['gathering_bell_source'] !== $key) return false;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only an exact match opens a panel. No state is written.
        return sanitize_key(wp_unslash($_GET['gathering_bell_source'])) === $key;
    }

    private static function source(string $revision, string $key, array $source, bool $open = false): void {
        $title = $key === '' ? __('Add calendar', 'the-gathering-bell') : $source['name'];
        echo '<details class="gathering-bell-source-panel"'.($open || self::focused($key) ? ' open' : '').'><summary>';
        if ($key !== '') self::marker($source);
        echo '<strong>'.esc_html($title).'</strong>';
        if ($key !== '') {
            $yes = __('Yes', 'the-gathering-bell');
            $no = __('No', 'the-gathering-bell');
            echo '<span class="gathering-bell-summary">'.esc_html(implode(' · ', [
                $source['active'] ? __('Active', 'the-gathering-bell') : __('Inactive', 'the-gathering-bell'),
                __('Publication authorized', 'the-gathering-bell').': '.($source['publish'] ? $yes : $no),
                __('Federation authorized', 'the-gathering-bell').': '.($source['federate'] ? $yes : $no),
                __('Calendar color', 'the-gathering-bell').': '.($source['color'] ?? '#0B3D6E'),
            ])).'</span>';
        }
        echo '</summary>';
        self::form('save', $revision, $key);
        foreach (['name'=>__('Calendar name', 'the-gathering-bell'), 'google_id'=>__('Google Calendar ID', 'the-gathering-bell'),
            'color'=>__('Calendar color', 'the-gathering-bell')] as $name=>$label) {
            $type = $name === 'color' ? 'color' : 'text';
            echo '<p><label>'.esc_html($label).' <input required type="'.esc_attr($type).'"';
            if ($name === 'google_id') echo ' pattern=" *[^@ ]+@[^@ ]+ *" spellcheck="false"';
            echo ' name="'.esc_attr($name).'" value="'.esc_attr($source[$name] ?? ($name==='color' ? '#0B3D6E' : '')).'"></label></p>';
        }
        foreach (['active'=>__('Active', 'the-gathering-bell'), 'publish'=>__('Authorize publication', 'the-gathering-bell'),
            'federate'=>__('Include in federation export', 'the-gathering-bell')] as $name=>$label) {
            echo '<p><label><input type="checkbox" name="'.esc_attr($name).'" value="1" '.
                checked($source[$name] ?? false, true, false).'> '.esc_html($label).'</label></p>';
        }
        echo '<p>'.esc_html__('The export includes only selected public calendars. Other public events remain available through the REST API.', 'the-gathering-bell').'</p>';
        self::button($key === '' ? $title : __('Save calendar', 'the-gathering-bell'), 'save', $key, $title, true);
        echo '</form>';
        if ($key !== '') {
            self::form('remove', $revision, $key);
            self::confirm(__('Remove this calendar from the site.', 'the-gathering-bell'));
            self::button(__('Remove calendar', 'the-gathering-bell'), 'remove', $key, $title);
            echo '</form>';
        }
        echo '</details>';
    }

    private static function marker(array $source): void {
        $color = $source['color'] ?? '#0B3D6E';
        echo '<span aria-hidden="true" style="display:inline-block;width:1em;height:1em;margin-inline-end:.5em;border:1px solid currentColor;background-color:'.esc_attr($color).'"></span>';
    }

    private static function button(string $label, string $operation, string $key, string $name, bool $primary = false, bool $locked = false): void {
        $attrs = [
            'id'=>'gathering-bell-'.$operation.'-'.($key ?: 'global'),
            'aria-label'=>$label.' — '.$name,
        ];
        if ($locked) $attrs['disabled'] = 'disabled';
        submit_button($label, $primary ? 'primary' : 'secondary', 'submit', true, $attrs);
    }

    private static function action(string $operation, string $revision, string $key, string $name, bool $locked = false): void {
        $sync = $operation === 'sync';
        self::form($operation, $revision, $key);
        if (!$sync) {
            echo '<p class="description">'.esc_html__('Clearing the cache does not remove the calendar or credentials. WP-Cron or an on-demand request may refill it.', 'the-gathering-bell').'</p>';
        }
        self::button($sync ? __('Synchronize now', 'the-gathering-bell') : __('Clear cache and diagnostics', 'the-gathering-bell'),
            $operation, $key, $name, $sync && $key === '', $locked);
        echo '</form>';
    }

    private static function date(?int $time): string {
        return $time ? wp_date(Core::date_format().' '.Core::time_format(), $time, Core::display_timezone())
            : __('No data', 'the-gathering-bell');
    }

    public static function diagnostics(array $settings, array $data, array $runtime = []): void {
        $sources = $settings['catalog']['sources'];
        $active = $eligible = $valid = $count = $problems = $attempt = $success = 0;
        $reports = [];
        $now = time();
        $results = [
            'capacity'=>__('Synchronization budget exceeded.', 'the-gathering-bell'),
            'identity'=>__('Shared credentials rejected.', 'the-gathering-bell'),
            'authorization'=>__('Calendar access denied.', 'the-gathering-bell'),
            'quota'=>__('Google request limit reached.', 'the-gathering-bell'),
            'temporary'=>__('Temporary synchronization failure.', 'the-gathering-bell'),
        ];
        $origins = ['front'=>__('On demand', 'the-gathering-bell'), 'manual'=>__('Manual', 'the-gathering-bell'), 'cron'=>'WP-Cron'];
        foreach ($sources as $key=>$source) {
            $entry = $data['sources'][$key] ?? [];
            $state = $entry['state'] ?? [];
            $cache = CatalogPublication::snapshot($data, $settings, $key);
            $last = $entry['last_success'] ?? $entry['snapshot']['at'] ?? null;
            $storedAt = $entry['snapshot']['at'] ?? null;
            $expiry = is_int($storedAt) ? $storedAt + $settings['max_age'] * 60 : null;
            $available = $source['active'] && $source['publish'];
            $active += (int)$source['active'];
            $eligible += (int)$available;
            $valid += (int)(bool)$cache;
            $events = count($cache['events'] ?? []);
            $count += $events;
            $attempt = max($attempt, $state['at'] ?? 0);
            $success = max($success, $last ?? 0);
            $failed = ($state['ok'] ?? null) === false;
            $problem = $available && (!$cache || $failed);
            $problems += (int)$problem;
            if (!$source['active']) $status = __('Inactive', 'the-gathering-bell');
            elseif (!$available) $status = __('Publication not authorized', 'the-gathering-bell');
            elseif ($cache) $status = $failed ? __('Valid cache, last attempt failed', 'the-gathering-bell') : __('Valid', 'the-gathering-bell');
            elseif ($expiry && $expiry <= $now) $status = __('Expired', 'the-gathering-bell');
            elseif (!$state && !$last) $status = __('Not synchronized yet', 'the-gathering-bell');
            else $status = __('Unavailable', 'the-gathering-bell');
            $result = !empty($state['ok']) ? Core::diagnostic_message('Synchronization completed.')
                : ($results[$state['failure'] ?? ''] ?? ($failed ? __('Synchronization failed.', 'the-gathering-bell') : __('Not attempted yet', 'the-gathering-bell')));
            if (!$cache && ($state['failure'] ?? '') === 'capacity') {
                $result = __('No valid cache. The calendar exceeds the available synchronization budget.', 'the-gathering-bell');
            }
            $reports[$key] = [
                'problem'=>$problem,
                'summary'=>[$status, $result, __('Cached events', 'the-gathering-bell').': '.($cache ? $events : __('No data', 'the-gathering-bell'))],
                'rows'=>[
                    __('Active', 'the-gathering-bell')=>$source['active'] ? __('Yes', 'the-gathering-bell') : __('No', 'the-gathering-bell'),
                    __('Publication authorized', 'the-gathering-bell')=>$source['publish'] ? __('Yes', 'the-gathering-bell') : __('No', 'the-gathering-bell'),
                    __('Last attempt', 'the-gathering-bell')=>self::date($state['at'] ?? null),
                    __('Last successful synchronization', 'the-gathering-bell')=>self::date($last),
                    __('Cache age', 'the-gathering-bell')=>$cache ? max(0, $now-$cache['at']).' s' : __('No data', 'the-gathering-bell'),
                    __('Expiry', 'the-gathering-bell')=>self::date($expiry),
                    __('Last attempt source', 'the-gathering-bell')=>$origins[$state['source'] ?? ''] ?? __('No data', 'the-gathering-bell'),
                    __('Last attempt duration', 'the-gathering-bell')=>isset($state['duration'])
                        ? number_format_i18n((float)$state['duration'], 2).' s' : __('No data', 'the-gathering-bell'),
                ],
            ];
        }
        $all = __('All authorized calendars', 'the-gathering-bell');
        echo '<div class="gathering-bell-diagnostics"><h2>'.esc_html($all).'</h2>';
        $locked = ($data['until'] ?? 0) > $now;
        if ($data['sources']) self::action('sync', $data['revision'], '', $all, $locked);
        elseif (!$sources) echo '<p>'.esc_html__('No calendars configured.', 'the-gathering-bell').'</p>';
        if ($locked) {
            echo '<div class="notice notice-info inline" role="status"><p>'.
                esc_html__('Synchronization is in progress. Try again when it finishes.', 'the-gathering-bell').' '.
                esc_html__('Reload this page to check the lock.', 'the-gathering-bell').'</p></div>';
        }
        if (!empty($settings['catalog']['invalid'])) echo '<p role="alert">'.esc_html__('Invalid settings.', 'the-gathering-bell').'</p>';
        $summary = [
            __('Configured calendars', 'the-gathering-bell')=>count($sources),
            __('Active calendars', 'the-gathering-bell')=>$active,
            __('Active and authorized', 'the-gathering-bell')=>$eligible,
            __('Valid caches', 'the-gathering-bell')=>$valid.'/'.$eligible,
            __('Calendars with problems', 'the-gathering-bell')=>$problems,
            __('Cached events', 'the-gathering-bell')=>$count,
            __('Last attempt', 'the-gathering-bell')=>self::date($attempt),
            __('Latest success across calendars', 'the-gathering-bell')=>self::date($success),
        ];
        $operational = array_intersect_key($runtime, array_flip([
            __('Automatic WP-Cron', 'the-gathering-bell'), __('Lock', 'the-gathering-bell'),
        ]));
        $summary += $operational;
        echo '<dl class="gathering-bell-overview">';
        foreach ($summary as $label=>$value) {
            $highlight = $problems && $label === __('Calendars with problems', 'the-gathering-bell');
            echo '<div'.($highlight ? ' class="gathering-bell-problems"' : '').'><dt>'.esc_html($label).'</dt><dd>'.esc_html((string)$value).'</dd></div>';
        }
        echo '</dl><p class="description">'.esc_html__('Problems include active, authorized calendars without a valid cache or with a failed last attempt.', 'the-gathering-bell').'</p>';
        echo '<p class="description">'.esc_html__('The latest success is the most recent recorded success of any calendar. Check each calendar for its own validity.', 'the-gathering-bell').'</p>';
        if ($valid && $valid < $eligible) {
            echo '<div class="notice notice-warning inline" role="status"><p>'.esc_html__('Some calendars are unavailable. This view may be incomplete.', 'the-gathering-bell').'</p></div>';
        }
        echo '<h2>'.esc_html__('Calendars', 'the-gathering-bell').'</h2>';
        foreach ($reports as $key=>$report) {
            $name = $sources[$key]['name'];
            echo '<details class="gathering-bell-source-panel'.($report['problem'] ? ' gathering-bell-problem' : '').'"'.(self::focused($key) ? ' open' : '').'><summary>';
            self::marker($sources[$key]);
            echo '<strong>'.esc_html($name).'</strong>';
            if ($report['problem']) echo ' <strong class="gathering-bell-problem-label">'.esc_html__('Needs attention', 'the-gathering-bell').'</strong>';
            echo '<span class="gathering-bell-summary">'.esc_html(implode(' · ', $report['summary'])).'</span></summary>';
            self::table($report['rows']);
            $failure = $data['sources'][$key]['state']['failure'] ?? null;
            if ($failure === 'authorization') echo '<p>'.esc_html__('Check that the service account has reader access to this calendar.', 'the-gathering-bell').'</p>';
            if ($failure === 'identity') echo '<p>'.esc_html__('Check the shared credentials before synchronizing again.', 'the-gathering-bell').'</p>';
            if (isset($data['sources'][$key])) {
                self::action('sync', $data['revision'], $key, $name);
                self::action('clear', $data['revision'], $key, $name);
            }
            echo '</details>';
        }
        if ($runtime) {
            echo '<details class="gathering-bell-source-panel"><summary>'.esc_html__('Synchronization settings', 'the-gathering-bell').'</summary>';
            self::table(array_diff_key($runtime, $operational));
            echo '</details>';
        }
        echo '<h2>'.esc_html__('Synchronization and publication limits', 'the-gathering-bell').'</h2>';
        echo '<p>'.esc_html__('Per run: 10 sources and 20 Calendar API requests.', 'the-gathering-bell').'</p>';
        echo '<p>'.esc_html__('Aggregate publication: 5,000 events. Storage for multiple sources: 2 MiB of publication data.', 'the-gathering-bell').'</p>';
        if ($data['sources']) self::action('clear', $data['revision'], '', $all);
        echo '</div>';
    }

    private static function table(array $rows): void {
        echo '<table class="widefat striped"><tbody>';
        foreach ($rows as $label=>$value) {
            echo '<tr><th scope="row">'.esc_html($label).'</th><td>'.esc_html((string)$value).'</td></tr>';
        }
        echo '</tbody></table>';
    }

    public static function settings(array $catalog, string $revision): void {
        echo '<h2>'.esc_html__('Multiple calendars', 'the-gathering-bell').'</h2><p>'.
            esc_html__('Share only publication calendars with the same service account as a reader. Replacing a Google Calendar ID requires new authorization and selection.', 'the-gathering-bell').'</p>';
        self::form('select', $revision);
        $selection = ($catalog['aggregate'] ?? false) ? 'aggregate' : $catalog['default'];
        echo '<label>'.esc_html__('Public view', 'the-gathering-bell').' <select id="gathering-bell-public-view" name="source" required>';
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
        submit_button(__('Save public view', 'the-gathering-bell'), 'primary', 'submit', true, ['id'=>'gathering-bell-save-view']);
        echo '</form>';
        foreach ($catalog['sources'] as $key=>$source) self::source($revision, $key, $source);
        self::source($revision, '', [], !$catalog['sources'] || self::focused('add'));
    }
}
