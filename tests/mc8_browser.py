"""MC8 TimeGrid geometry, disclosure, keyboard and source identity with local assets."""
from collections import Counter
from datetime import datetime, timedelta
from pathlib import Path
import json
import os
import subprocess

from browser_support import launch_chromium
from mobile_list import assets, day, events, fixture, long_title, long_word

themes = assets / 'vendor/fullcalendar/themes'
views = ('timeGridWeek', 'timeGridDay', 'dayGridMonth')
card = '.gathering-bell-event'
more = '.gathering-bell-more'
period = '.gathering-bell-period'
popover = '.gathering-bell-popover'


def meeting(index, minute=0, duration=15, title=long_title):
    start = datetime.fromisoformat(day + 'T09:00:00+00:00') + timedelta(minutes=minute)
    end = start + timedelta(minutes=duration)
    name = f'Community {index} ' + long_word
    return {'id': f'{index:064x}', 'title': title, 'start': start.isoformat(), 'end': end.isoformat(),
            'allDay': False, 'extendedProps': {'dateLabel': start.strftime('%H:%M'),
            'location': 'Test location', 'source': {'name': name, 'color': '#0044FF', 'id': f'{index:032x}'}}}


def render(theme, palette, view, rows, width=960, details=True, font=14):
    html = fixture(theme, width, view=view, font=font).replace('"today": "2026-12-12"', f'"today": "{day}"')
    default = next(iter(sorted((themes/theme/'palettes').glob('*.css'))), themes/theme/'palette.css')
    html = html.replace(default.read_text(), palette.read_text())
    html = html.replace(json.dumps(events), json.dumps(rows))
    return html.replace('"details": true', '"details": false') if not details else html


def load(page, html):
    page.goto('about:blank')
    page.set_content(html)
    page.locator(period+' summary').first.wait_for(timeout=5000)
    # FullCalendar remeasures the grid after the initial render.
    page.wait_for_timeout(120)


def geometry(page):
    return page.evaluate("""() => {
        const nodes = [...document.querySelectorAll('.gathering-bell-event,.gathering-bell-more')]
            .filter(e=>getComputedStyle(e).visibility==='visible' && e.getBoundingClientRect().right>0);
        const issues = [];
        const boxes = nodes.map(n => n.getBoundingClientRect());
        for (const [i,n] of nodes.entries()) {
            const b = boxes[i];
            if (b.width < 1 || b.height < 1) issues.push('empty box');
            for (const s of n.querySelectorAll('.gathering-bell-card > span,.gathering-bell-more > div > span')) {
                const r = s.getBoundingClientRect();
                if (r.width && (r.left < b.left-1 || r.right > b.right+1 || r.top < b.top-1 || r.bottom > b.bottom+1))
                    issues.push('outside event');
            }
            if (boxes.slice(i+1).some(c => b.left < c.right-1 && b.right > c.left+1 &&
                b.top < c.bottom-1 && b.bottom > c.top+1)) issues.push('intersection');
        }
        return issues;
    }""")


def verify_list(page, rows):
    summary = page.locator(period+' summary')
    summary.press('Enter')
    items = page.locator(period+' li')
    items.first.wait_for()
    assert items.count() == len(rows)
    names = Counter(item['extendedProps']['source']['name'] for item in rows)
    assert Counter(items.locator('.gathering-bell-source').all_text_contents()) == names
    assert Counter(items.locator('strong,button').all_text_contents()) == Counter(item['title'] for item in rows)
    assert items.evaluate_all('items => items.every(e => e.scrollWidth <= e.clientWidth+1)')
    summary.press('Space')
    assert not page.locator(period).evaluate('e=>e.open')


def exercise_more(page, rows, details):
    trigger = page.locator(more+':visible').first
    assert trigger.get_attribute('title') and trigger.get_attribute('role') == 'button'
    trigger.press('Enter')
    panel = page.locator(popover)
    panel.wait_for(timeout=3000)
    visible = page.locator(card).evaluate_all("""nodes=>nodes.filter(n=>getComputedStyle(n).visibility==='visible'
        && !n.closest('.gathering-bell-popover')).map(n=>n.querySelector('.gathering-bell-source').textContent)""")
    names = panel.locator('.gathering-bell-source').all_text_contents()
    assert len(names) == panel.locator(card).count()
    assert set(visible + names) == {row['extendedProps']['source']['name'] for row in rows}, (len(visible), len(names))
    assert panel.evaluate('el=>el.contains(document.activeElement)')
    assert panel.locator('.gathering-bell-card-title').evaluate_all(
        'nodes=>nodes.every(e=>e.scrollWidth<=e.clientWidth+1)')
    if details:
        item = panel.locator(card).first
        item.press('Space')
        dialog = page.locator('dialog[open]')
        dialog.wait_for(timeout=3000)
        assert dialog.locator('.gathering-bell-source').inner_text() in item.get_attribute('aria-label')
        page.keyboard.press('Escape')
        assert item.evaluate('e=>e===document.activeElement')
    else:
        assert not panel.locator('[role=button].gathering-bell-event').count()
    page.keyboard.press('Escape')
    panel.wait_for(state='detached')
    assert trigger.evaluate('e=>e===document.activeElement')


def capture(page, theme, palette, view, directory):
    rows = [meeting(i, title='Synthetic meeting with long title') for i in range(10)]
    for row in rows:
        row['extendedProps']['source']['name'] = 'Community'
    html = render(theme, palette, view, rows)
    for label in ('before', 'after'):
        content = html
        if label == 'before':
            for file in ('css/calendar.css', 'js/calendar.js'):
                original = subprocess.check_output(['git', 'show', '47dc4b11:the-gathering-bell/assets/'+file]).decode()
                current = (assets/file).read_text()
                assert current in content
                content = content.replace(current, original)
        page.goto('about:blank')
        page.set_content(content)
        first = page.locator(card).first
        first.wait_for()
        first.evaluate('e=>e.scrollIntoView({block:"center"})')
        y = first.bounding_box()['y']
        page.screenshot(path=directory/f'{theme}-{view}-{label}.png',
                        clip={'x':0, 'y':max(0, y-65), 'width':1100, 'height':160})


def main():
    count = 0
    directory = os.environ.get('TGB_MC8_VISUALS')
    if directory:
        directory = Path(directory).resolve()
        assert not directory.is_relative_to(assets.parents[1])
        directory.mkdir(parents=True, exist_ok=True)
    with launch_chromium() as browser:
        page = browser.new_page(viewport={'width':1100, 'height':800}, has_touch=True)
        page.set_default_timeout(4000)
        errors = []
        page.on('pageerror', lambda error: errors.append(str(error)))
        for theme in ('classic', 'breezy', 'forma', 'monarch', 'pulse'):
            palettes = sorted((themes/theme/'palettes').glob('*.css')) or [themes/theme/'palette.css']
            for palette in palettes:
                for view in views:
                    rows = [meeting(i) for i in range(10)]
                    load(page, render(theme, palette, view, rows))
                    assert not geometry(page), (theme, palette.name, view, geometry(page))
                    verify_list(page, rows)
                    exercise_more(page, rows, True)
                    count += 1
                print('PASS', theme, palette.name, flush=True)
            for view in views:
                for width in (320, 960):
                    for rows in ([meeting(1)], [meeting(1), meeting(2)],
                                 [meeting(1, duration=5), meeting(2, 3, 30), meeting(3, 15, 90)],
                                 [meeting(i) for i in range(10)]):
                        load(page, render(theme, palettes[0], view, rows, width, False))
                        assert not geometry(page), (theme, view, width, len(rows), geometry(page))
                        verify_list(page, rows)
                        if len(rows) == 10:
                            exercise_more(page, rows, False)
                        count += 1
                rows = [meeting(1, duration=45), meeting(2, 45, 60), meeting(3, 110, 30)]
                rows[0].update(allDay=True, start=day, end='2026-12-20')
                load(page, render(theme, palettes[0], view, rows, 640, font=18))
                verify_list(page, rows)
                assert not geometry(page), (theme, view, geometry(page))
                count += 1
                if directory and view != 'dayGridMonth':
                    capture(page, theme, palettes[0], view, directory)
            assert not errors, errors
        # Two independent roots, one with event dialogs disabled.
        first = render('classic', themes/'classic/palette.css', 'timeGridDay', [meeting(1)])
        second = render('classic', themes/'classic/palette.css', 'timeGridWeek', [meeting(2)], details=False)
        section = second[second.index('<section'):second.index('</section>')+10]
        load(page, first.replace('</section>', '</section>'+section, 1))
        assert page.locator(period).count() == 2
        page.locator(period+' summary').last.tap()
        page.locator(period+' li').first.wait_for()
        assert page.locator(period+' li').inner_text().endswith('Test location')
        assert 'Community 2' in page.locator(period+' li').inner_text()
        page.locator(card).first.tap()
        page.locator('dialog[open]').wait_for()
        page.keyboard.press('Escape')
        page.locator('dialog[open]').wait_for(state='detached')
        assert not page.locator('dialog[open]').count()
        assert not errors, errors
        count += 1
    print('PASS MC8 scenarios', count)


if __name__ == '__main__':
    main()
