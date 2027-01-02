"""MC8.4 admin HTML, keyboard and layout probes using the isolated PHP fixture."""
import gettext
import json
import os
from pathlib import Path
import subprocess
from time import perf_counter

from browser_support import launch_chromium

root = Path(__file__).resolve().parents[1]
plugin = root / 'the-gathering-bell'
panel = '.gathering-bell-source-panel'


def fixture(name='mc8_admin.php'):
    php = json.loads(os.environ.get('TGB_MC8_PHP', '["php"]'))
    with (plugin/'languages/the-gathering-bell-pt_PT.mo').open('rb') as mo:
        catalog = gettext.GNUTranslations(mo)
    messages = {k:v for k,v in catalog._catalog.items() if isinstance(k,str) and k}
    result = subprocess.run([*php, str(root/'tests'/name), 'html', 'pt_PT'],
                            input=json.dumps(messages).encode(), capture_output=True, check=True)
    return json.loads(result.stdout)


def styles():
    css = ''
    if os.environ.get('TGB_MC8_WP'):
        wp = Path(os.environ['TGB_MC8_WP'])
        for path in ('wp-includes/css/buttons.min.css', 'wp-admin/css/common.min.css', 'wp-admin/css/forms.min.css'):
            css += (wp/path).read_text(encoding='utf-8')
    return css + (plugin/'assets/css/catalog-admin.css').read_text(encoding='utf-8')


def show(page, html, css, width=1100, zoom=1):
    page.goto('about:blank')
    page.set_viewport_size({'width':width, 'height':820})
    page.set_content(f'<!doctype html><meta charset="utf-8"><style>{css}body{{margin:12px;zoom:{zoom}}}</style>'
                     f'<body class="wp-admin wp-core-ui"><main>{html}</main></body>')
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
    assert page.evaluate("""() => {
        const ids = [...document.querySelectorAll('[id]')].map(e=>e.id);
        return new Set(ids).size===ids.length;
    }""")


def main():
    pages = fixture()
    css = styles()
    directory = os.environ.get('TGB_MC8_VISUALS')
    if directory:
        directory = Path(directory).resolve()
        assert not directory.is_relative_to(root)
        directory.mkdir(parents=True, exist_ok=True)

    def capture(name):
        if directory:
            page.screenshot(path=directory/f'{name}.png', full_page=True)

    with launch_chromium() as browser:
        page = browser.new_page()
        page.set_default_timeout(3000)
        page.route('**/*', lambda route: route.abort())
        for size in (1,3,10):
            show(page, pages[f'normal{size}'], css)
            reports = page.locator(panel)
            assert reports.count() == size+1
            assert not page.locator('details[open]').count()
            assert not page.locator('summary button,summary input,summary form').count()
            assert page.locator('summary strong').count() == size
            assert page.locator('form').first.locator('input[name=operation]').get_attribute('value') == 'sync'
            assert page.locator('form').last.locator('input[name=operation]').get_attribute('value') == 'clear'
            assert page.locator('form').evaluate_all("""forms=>forms.every(form=>{
                const op=form.querySelector('input[name=operation]').value;
                return form.method==='post' && form.querySelector('input[name=_wpnonce]').value==='gathering_bell_catalog_'+op
                  && form.querySelector('input[name=revision]').value.length===32;
            })""")
            assert page.locator('.gathering-bell-overview').inner_text().count('Automatic WP-Cron') == 1
            assert page.locator('main').text_content().count('Shared credentials') == 1
            assert page.locator('main').text_content().count('Next WP-Cron task') == 1
            assert page.locator('main').text_content().count('Last attempt duration') == size
            page.keyboard.press('Tab')
            assert page.locator('#gathering-bell-sync-global').evaluate('e=>e===document.activeElement')
            page.keyboard.press('Tab')
            summary = reports.first.locator('summary')
            assert summary.evaluate('e=>e===document.activeElement && getComputedStyle(e).outlineStyle!=="none"')
            page.keyboard.press('Enter')
            assert reports.first.evaluate('e=>e.open')
            page.keyboard.press('Tab')
            assert reports.first.locator('input[type=submit]').first.evaluate('e=>e===document.activeElement')
            page.keyboard.press('Shift+Tab')
            page.keyboard.press('Space')
            assert not reports.first.evaluate('e=>e.open')
            print('PASS keyboard, order and scope', size, flush=True)
        show(page, pages['translated'], css)
        assert page.get_by_text('Limites de sincronização e publicação', exact=True).count()==1
        assert 'Limites experimentais' not in page.locator('main').inner_text()
        assert page.get_by_text('Calendários ativos', exact=True).count()==1
        capture('normal')
        show(page, pages['degraded'], css)
        assert page.locator('.gathering-bell-overview dd').all_text_contents()[:6] == ['10','9','8','5/8','5','4']
        assert page.locator('#gathering-bell-sync-global').is_disabled()
        assert page.locator('.gathering-bell-problem-label').count() == 5
        assert page.locator('.gathering-bell-problems dd').inner_text() == '5'
        assert page.locator('.notice-warning[role=status]').is_visible()
        assert page.get_by_text('Latest success across calendars', exact=True).is_visible()
        assert 'Reload this page' in page.locator('.notice-info[role=status]').inner_text()
        capture('degraded')
        summaries = page.locator(panel+' summary')
        assert 'Valid cache, last attempt failed' in summaries.nth(1).inner_text()
        assert 'Calendar access denied.' in summaries.nth(2).inner_text()
        assert 'Expired' in summaries.nth(3).inner_text()
        assert 'Not synchronized yet' in summaries.nth(4).inner_text()
        assert 'Inactive' in summaries.nth(7).inner_text()
        assert 'Publication not authorized' in summaries.nth(8).inner_text()
        started = perf_counter()
        page.keyboard.press('Tab')
        for _ in range(2):
            page.keyboard.press('Tab')
        assert summaries.nth(2).evaluate('e=>document.activeElement===e')
        page.keyboard.press('Enter')
        assert page.locator('details[open]').count()==1
        print('PASS locate access denial with global sync disabled, 4 keys, seconds', round(perf_counter()-started,3))
        capture('expanded')
        show(page, pages['focused'], css)
        assert page.locator('details[open]').count()==1 and page.locator('[role=status]').count()>=1
        show(page, pages['settings'], css)
        assert page.locator(panel+' summary').count()==11
        assert 'Federation authorized: Yes' in page.locator(panel+' summary').first.inner_text()
        assert 'Publication authorized: No' in page.locator(panel+' summary').nth(8).inner_text()
        capture('management')
        page.locator(panel+' summary').nth(9).press('Enter')
        assert page.locator(panel).nth(9).locator('input[name=name]').is_visible()
        assert page.locator(panel).nth(9).locator('input[name=confirm]').get_attribute('required') is not None
        assert page.locator(panel).nth(9).locator('input[type=submit]').count()==2
        show(page, pages['identity'], css)
        assert page.locator('summary').first.inner_text().find('Shared credentials rejected.') >= 0
        page.locator('summary').last.press('Enter')
        assert page.get_by_text('Not scheduled', exact=True).is_visible()
        show(page, pages['invalid'], css)
        assert page.get_by_role('alert').is_visible()
        for key in ('translated','degraded','settings','translatedSettings'):
            show(page, pages[key], css, 320)
            page.locator(panel+' summary').first.press('Enter')
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1'), key
            show(page, pages[key], css, 760, 2)
        print('PASS 320 px and 200% zoom, English and pt_PT')


if __name__ == '__main__':
    main()
