"""MC8.6 isolated probes. Use TGB_MC8_PHP and TGB_MC8_WP as for mc8_admin_browser."""
import json
import os
from mc8_browser import (card, day, geometry, meeting, more, period, render, themes,
                         verify_list, views)
from mc8_admin_browser import fixture, styles, show, plugin
from mobile_list import wp, translations as fixture_messages
from mc8_settings_browser import generator
from browser_support import launch_chromium


def contrast(page):
    # Resolve computed CSS colors, including OKLab, to sRGB before measuring.
    # This samples solid backgrounds, not gradients, images or overlapping layers.
    return page.evaluate("""() => {
        const ctx = document.createElement('canvas').getContext('2d',{willReadFrequently:true});
        function rgba(value) {
            ctx.clearRect(0,0,1,1);
            ctx.fillStyle = value;
            ctx.fillRect(0,0,1,1);
            const [r,g,b,a] = ctx.getImageData(0,0,1,1).data;
            return [r,g,b,a/255];
        }
        const luminance = rgb => rgb.map(v=>v/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4)
            .reduce((l,v,i)=>l+v*[.2126,.7152,.0722][i],0)+.05;
        const results = [];
        for (const node of document.querySelectorAll('main *')) {
            if (!node.getClientRects().length || node.closest('[hidden],:disabled')) continue;
            const style = getComputedStyle(node);
            if (style.visibility !== 'visible') continue;
            const text = [...node.childNodes].filter(n=>n.nodeType===3).map(n=>n.textContent).join('').trim();
            if (!text) continue;
            let bg = [255,255,255], opacity = 1;
            const layers = [];
            for (let el=node; el; el=el.parentElement) {
                const s = getComputedStyle(el);
                layers.unshift(rgba(s.backgroundColor));
                opacity *= Number(s.opacity);
            }
            for (const b of layers) bg = bg.map((v,i)=>v+(b[i]-v)*b[3]);
            const fg = rgba(style.color);
            const alpha = fg[3]*opacity;
            const ratio = luminance(bg.map((v,i)=>v+(fg[i]-v)*alpha))/luminance(bg);
            const size = parseFloat(style.fontSize);
            const threshold = size>=24 || size>=18.67 && +style.fontWeight>=700 ? 3 : 4.5;
            results.push([Math.max(ratio,1/ratio),threshold,text.slice(0,25)]);
        }
        return results;
    }""")


def calendar(theme, palette, view, width=960, english=False, controls=True):
    rows = [meeting(1,0,5), meeting(2,3,30), meeting(3,15,90), meeting(4,3,20)]
    rows[3].update(allDay=True, start=day, end='2026-12-20')
    for row, color in zip(rows, ['#ffffff','#ffffff','#111111','#111111']):
        row['extendedProps']['source']['color'] = color
    html = render(theme, palette, view, rows, width, details=controls)
    # Match Display::text_color for the default event background.
    html = html.replace('"textColor": "#ffffff"', '"textColor": "#000000"')
    if not controls:
        html = html.replace('"switcher": true', '"switcher": false')
    if english:
        html = html.replace(wp, wp.replace(json.dumps(fixture_messages), '{}')).replace('pt-PT','en-US')
    else:
        catalog = plugin/'languages/the-gathering-bell-pt_PT-gathering-bell-calendar-view.json'
        messages = json.loads(catalog.read_text(encoding='utf-8'))['locale_data']['messages']
        translations = {key: value[0] for key, value in messages.items() if key and value}
        html = html.replace(wp, wp.replace(json.dumps(fixture_messages), json.dumps(translations)))
    # Place the events on the fixture's current date to exercise today's accent.
    html = html.replace(day,'2026-12-12').replace('2026-12-20','2026-12-13')
    return html, rows


def mount(page, html):
    page.goto('about:blank')
    page.set_content(html)
    page.locator(card+':visible').first.wait_for()
    # Allow FullCalendar to finish its measurement pass.
    page.wait_for_timeout(120)


def matrix(page):
    minimum = 100
    count = 0
    for theme in ('classic','breezy','forma','monarch','pulse'):
        palettes = sorted((themes/theme/'palettes').glob('*.css')) or [themes/theme/'palette.css']
        for palette in palettes:
            for view in (*views,'listMonth'):
                html, rows = calendar(theme, palette, view)
                mount(page, html)
                scores = contrast(page)
                assert scores
                for score, threshold, text in scores:
                    assert score >= threshold, (theme,palette.stem,view,score,text)
                    minimum = min(minimum, score)
                assert not geometry(page), (theme, palette.stem, view, geometry(page))
                assert page.get_by_role('button', name='Hoje', exact=True).count() == 1
                assert page.get_by_role('tab', selected=True).count() == 1
                assert page.locator(more+'[role=button]').evaluate_all(
                    'els=>els.every(e=>e.getBoundingClientRect().width>=24 && e.getBoundingClientRect().height>=24)'), (theme,palette.stem,view)
                if view == 'listMonth':
                    assert page.locator(card+' .gathering-bell-source').count() == len(rows)
                else:
                    verify_list(page, rows)
                count += 1
    assert count == 72
    print('PASS 18 palettes x 4 views, lowest sampled text contrast', round(minimum,2), flush=True)


def admin(page):
    assert os.environ.get('TGB_MC8_WP'), 'Supply the WordPress styles for this test'
    pages = fixture('mc8_settings.php')
    reports = fixture()
    css = styles()
    spacing = ('*{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important}'
               'p{margin-bottom:2em!important}')
    for name in ('translatedOverview','translatedAppearance','invalidAppearance','translatedSettings',
                 'translatedIntegration','translatedGenerator','degraded','translated'):
        html = reports[name] if name in reports else pages[name]
        if name == 'translatedGenerator':
            html = generator(html, True)
        show(page, html, css, 320)
        if name in ('degraded','translated','translatedSettings'):
            page.locator('details').last.evaluate('e=>e.open=true')
        page.add_style_tag(content=spacing)
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1'), name
        assert page.locator('main').evaluate("""e=>[...e.querySelectorAll('input,button,select,textarea')]
            .every(n=>!n.getClientRects().length||n.getBoundingClientRect().right<=innerWidth+1)"""), name
        if name == 'translatedAppearance':
            assert page.get_by_role('checkbox', name='Mostrar horas nos eventos do calendário').count() == 1
            assert page.get_by_role('checkbox', name='Mostrar local na vista em lista').count() == 1
            assert page.locator('#gathering-bell-d-design option').count() == 18
        if name == 'invalidAppearance':
            assert '0–12' in page.get_by_role('alert').inner_text()
        if name == 'translatedSettings':
            show(page, html, css, 320)
            page.add_style_tag(content='*{font-size:26px!important;line-height:1.5!important}'
                                       'input,select{height:auto!important}')
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
            button = page.locator('#gathering-bell-global-settings + form button')
            assert button.evaluate('e=>e.scrollWidth<=e.clientWidth+1')
    print('PASS admin spacing at 320px, names and invalid appearance', flush=True)


def keyboard(page):
    palette = themes/'classic/palette.css'
    for english in (False,True):
        html, rows = calendar('classic',palette,'timeGridWeek',english=english)
        mount(page, html)
        assert page.get_by_role('button',name='Today' if english else 'Hoje',exact=True).count()==1
        page.keyboard.press('Tab')
        assert page.locator(period+' summary').evaluate('e=>e===document.activeElement')
        page.keyboard.press('Tab')
        next_button = page.get_by_role('button', name='Next' if english else 'Seguinte')
        assert next_button.evaluate('e=>e===document.activeElement')
        page.keyboard.press('Enter')
        page.get_by_role('button',name='Previous' if english else 'Anterior').press('Enter')
        page.locator(period+' summary').wait_for()
        page.get_by_role('tab').last.press('Enter')
        page.locator('.gathering-bell-list-title').first.wait_for()
        assert page.get_by_role('tab',selected=True).inner_text() in ('Lista','List')
        page.get_by_role('tab').nth(1).press('Enter')
        page.locator(more+'[role=button]').first.wait_for()
        page.emulate_media(forced_colors='active',reduced_motion='reduce')
        target = page.locator(more+'[role=button]').first
        target.press('Enter')
        page.get_by_role('dialog').wait_for()
        page.keyboard.press('Escape')
        assert target.evaluate("""e=>e===document.activeElement && e.matches(':focus-visible')
            && getComputedStyle(e).outlineStyle==='solid'""")
        page.emulate_media(forced_colors='none',reduced_motion='no-preference')
    for view in views:
        html, rows = calendar('classic',palette,view,320,controls=False)
        page.goto('about:blank')
        page.set_content(html)
        page.locator(period+' summary').wait_for()
        assert not page.get_by_role('tab').count()
        verify_list(page,rows)
    page.set_viewport_size({'width':320,'height':800})
    for view in (*views, 'listMonth'):
        html, rows = calendar('classic',palette,view,320)
        page.goto('about:blank')
        page.set_content(html)
        if view == 'listMonth':
            page.locator('.gathering-bell-list-title').first.wait_for()
        else:
            page.locator(period+' summary').press('Enter')
        page.add_style_tag(content='*{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important}'
                                   'p{margin-bottom:2em!important}.gathering-bell-calendar{font-size:36px!important;'
                                   '--gathering-bell-font:28px!important}')
        assert page.evaluate('document.documentElement.scrollWidth<=320+1'), view
        if view != 'listMonth':
            assert page.locator(period+' li').count() == len(rows)
            assert page.locator(period).evaluate('e=>e.scrollWidth<=e.clientWidth+1')
            buttons = page.locator(period+' button')
            assert buttons.count() == len(rows)
            assert len(set(buttons.evaluate_all('els=>els.map(e=>e.getAttribute("aria-label"))'))) == len(rows)
            assert buttons.evaluate_all('els=>els.every(e=>e.offsetWidth>=24&&e.offsetHeight>=24)')
            buttons.first.press('Enter')
            dialog = page.locator('dialog[open]')
            dialog.wait_for()
            assert dialog.locator('.gathering-bell-source').inner_text() in page.locator(period+' li').first.inner_text()
            page.keyboard.press('Escape')
            assert buttons.first.evaluate('e=>e===document.activeElement')
            page.evaluate("GatheringBellFreshness.expire(document.querySelector('.gathering-bell-calendar'))")
            assert page.locator('.gathering-bell-calendar').evaluate('e=>e===document.activeElement')
            assert not buttons.count()
        else:
            assert page.locator('.gathering-bell-list-title').count() == len(rows)
    page.set_viewport_size({'width':1100,'height':800})
    print('PASS keyboard, forced colors, reduced motion and disabled controls',flush=True)


def main():
    with launch_chromium() as browser:
        page = browser.new_page(viewport={'width':1100,'height':800},has_touch=True)
        page.set_default_timeout(4000)
        errors = []
        page.on('pageerror', lambda error: errors.append(str(error)))
        admin(page)
        page.set_viewport_size({'width':1100,'height':800})
        keyboard(page)
        matrix(page)
        assert not errors, errors


if __name__ == '__main__':
    main()
