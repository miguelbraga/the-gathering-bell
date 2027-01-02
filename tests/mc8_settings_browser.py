"""MC8.5 configuration and shortcode tasks using the isolated WordPress fixture."""
import json
import os
from pathlib import Path

from browser_support import launch_chromium
from mc8_admin_browser import fixture, panel, plugin, root, show, styles

result = '#gathering-bell-result'
copy = '#gathering-bell-copy'
status = '#gathering-bell-copy-status'
sources = '#gathering-bell-gen-sources input'


def generator(html, portuguese=False):
    messages = {}
    if portuguese:
        path = plugin/'languages/the-gathering-bell-pt_PT-gathering-bell-shortcodes.json'
        messages = json.loads(path.read_text(encoding='utf-8'))['locale_data']['messages']
    script = (plugin/'admin-shortcodes.js').read_text(encoding='utf-8')
    return html + """<script>
        window.wp={i18n:{__:s=>messages[s]?.[0]||s}};
        Object.defineProperty(navigator,'clipboard',{value:{writeText:async text=>{
            if(window.deny) throw new Error('denied');
            window.copied=text;
        }}});
    </script><script>const messages=""" + json.dumps(messages) + ';</script><script>' + script + '</script>'


def copy_code(page, expected):
    assert page.locator(result).input_value() == expected
    page.locator(copy).press('Enter')
    page.wait_for_function('window.copied===document.querySelector("#gathering-bell-result").value')
    assert page.locator(status).inner_text() in ('Copied.', 'Copiado.')


def main():
    pages = fixture('mc8_settings.php')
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
        page.route('**/*', lambda route: route.abort())
        page.set_default_timeout(4000)
        errors = []
        page.on('pageerror', lambda error: errors.append(str(error)))
        for size in (1,3,10):
            show(page, pages[f'settings{size}'], css)
            assert not page.locator('details[open]').count()
            assert page.locator('select[aria-describedby]').evaluate_all(
                'els=>els.length>0&&els.every(e=>document.getElementById(e.getAttribute("aria-describedby"))?.textContent)')
            page.keyboard.press('Tab')
            assert page.locator('a[href="#gathering-bell-global-settings"]').evaluate('e=>e===document.activeElement')
            page.keyboard.press('Enter')
            assert page.locator('#gathering-bell-global-settings').evaluate('e=>e===document.activeElement')
            page.locator('#gathering-bell-max_age').select_option('15')
            assert page.locator('form').last.get_by_role('button', name='Save global settings').count() == 1
            add = page.locator(panel).last
            add.locator('summary').press('Enter')
            add.locator('input[name=name]').fill('New calendar')
            field = add.locator('input[name=google_id]')
            assert field.get_attribute('spellcheck') == 'false'
            assert add.locator('input[name=color]').get_attribute('type') == 'color'
            assert not add.locator('input[name=name]').get_attribute('pattern')
            field.fill('invalid')
            assert not field.evaluate('e=>e.checkValidity()')
            field.fill('reader@example.invalid')
            assert field.evaluate('e=>e.checkValidity()')
            assert add.locator('input[name=name]').input_value() == 'New calendar'
            page.locator(panel).first.locator('summary').press('Enter')
            assert page.locator(panel).first.locator('input[name=federate]').is_checked()
            show(page, generator(pages[f'generator{size}']), css)
            assert page.locator(sources).count()==size
            assert page.locator(result).input_value()=='[gathering_bell_agenda]'
            page.locator(sources).first.press('Space')
            if size > 1:
                page.locator(sources).last.press('Space')
            ids = page.locator(sources+':checked').evaluate_all('nodes=>nodes.map(e=>e.value)')
            assert len(ids)==min(2,size)
            selection = ' sources="'+','.join(ids)+'"'
            page.locator('#gathering-bell-days').select_option('7')
            limit = page.locator('#gathering-bell-gen-limit')
            for bound in ('1','500'):
                limit.fill(bound)
                assert page.locator(result).input_value().endswith(f'limit="{bound}"]')
            limit.fill('20')
            copy_code(page,'[gathering_bell_agenda'+selection+' days="7" limit="20"]')
            page.locator('#gathering-bell-type').select_option('gathering_bell_upcoming')
            copy_code(page,'[gathering_bell_upcoming'+selection+' days="7" limit="20"]')
            for invalid in ('0','501','2.5'):
                limit.fill(invalid)
                assert page.locator(copy).is_disabled() and not page.locator(result).input_value()
                assert limit.get_attribute('aria-invalid')=='true'
            page.locator('#gathering-bell-type').select_option('gathering_bell_calendar')
            height = page.locator('#gathering-bell-gen-height')
            for bound in ('300','1200'):
                height.fill(bound)
                assert page.locator(result).input_value().endswith(f'height="{bound}"]')
            for invalid in ('299','1201','350.5'):
                height.fill(invalid)
                assert page.locator(copy).is_disabled() and not page.locator(result).input_value()
            height.fill('600')
            page.locator('#gathering-bell-gen-view').select_option('semana')
            page.locator('#gathering-bell-gen-mobile').select_option('lista')
            page.locator('#gathering-bell-gen-details').uncheck()
            page.locator('#gathering-bell-gen-mode').select_option('servidor')
            copy_code(page,'[gathering_bell_calendar'+selection+' view="week" mobile="list" height="600" details="no" loading="server"]')
            page.evaluate('window.deny=true')
            page.locator(copy).press('Enter')
            page.wait_for_function('document.activeElement.id==="gathering-bell-result"')
            assert page.locator(result).evaluate('e=>e.selectionEnd===e.value.length')
            for _ in ids:
                page.locator(sources+':checked').first.uncheck()
            assert 'sources=' not in page.locator(result).input_value()
            print('PASS settings, source selection, three shortcodes and copy',size,flush=True)
        show(page, pages['translatedSettings'], css)
        capture('settings')
        show(page, generator(pages['translatedGenerator'], True), css)
        for box in page.locator(sources).all():
            box.check()
        assert len(page.locator(result).input_value().split(','))==10
        page.locator(copy).press('Enter')
        page.get_by_text('Copiado.',exact=True).wait_for()
        capture('generator')
        page.locator(sources).first.evaluate("""box => {
            box.value = 'invalid';
            box.dispatchEvent(new Event('change', {bubbles:true}));
        }""")
        assert page.locator(copy).is_disabled() and not page.locator(result).input_value()
        show(page, pages['translatedIntegration'], css)
        assert page.locator('.gathering-bell-endpoints a').count()==3
        assert 'CORS' in page.locator('#gathering-bell-origin-help').inner_text()
        assert page.locator('#gathering-bell-origins').get_attribute('aria-describedby')=='gathering-bell-origin-help'
        capture('integration')
        show(page, pages['translatedAppearance'], css)
        for key in ('times','places'):
            box = page.locator('#gathering-bell-d-'+key)
            assert box.evaluate('e=>e.labels.length===1 && e.labels[0].control===e')
            assert box.get_attribute('type')=='checkbox'
        show(page, pages['invalidIntegration'], css)
        assert page.get_by_role('alert').is_visible()
        for key in ('settings10','generator10','integration','translatedSettings','translatedGenerator','translatedIntegration'):
            body = generator(pages[key],key.startswith('translated')) if 'generator' in key.lower() else pages[key]
            for width, zoom in ((320,1),(760,2)):
                show(page, body, css, width, zoom)
                if 'settings' in key.lower():
                    page.locator(panel).first.locator('summary').press('Enter')
                assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1'), key
                assert page.evaluate("""() => [...document.querySelectorAll('label[for]')].every(e=>e.control)""")
        assert not errors, errors
        print('PASS English and pt_PT, 320 px and 200% zoom, integration and invalid state')


if __name__ == '__main__':
    main()
