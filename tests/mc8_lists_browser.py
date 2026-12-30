"""MC8.3 public list tests on real PHP markup and simulated local REST responses."""
import json
import os
from pathlib import Path
import subprocess
from urllib.parse import parse_qs, urlsplit

from browser_support import launch_chromium

root = Path(__file__).resolve().parents[1]
assets = root / 'the-gathering-bell/assets'
origin = 'https://test.invalid/'
css = ''.join((assets / 'css' / name).read_text(encoding='utf-8')
              for name in ('frontend.css', 'freshness.css'))
scripts = ''.join('<script>' + (assets / 'js' / name).read_text(encoding='utf-8') + '</script>'
                  for name in ('freshness.js', 'frontend.js'))
wp = """<script>window.wp={i18n:{__:s=>s,_n:(s,p,n)=>n===1?s:p,sprintf:(s,v)=>s.replace(/%[sd]/,v)}};</script>"""
items = 'ul.gathering-bell-agenda > li'
status = '.gathering-bell-live-status'
fallback = '.gathering-bell-live-fallback a'


def fixture(*args):
    php = json.loads(os.environ.get('TGB_MC8_PHP', '["php"]'))
    result = subprocess.run([*php, str(root / 'tests/mc8_lists.php'), *args],
                            cwd=root, capture_output=True, check=True)
    return json.loads(result.stdout)


def document(body, width=320, js=True):
    return (f'<!doctype html><meta charset="utf-8"><style>{css}body{{font:16px/1.5 Arial;'
            f'max-width:{width}px;margin:12px auto}}</style>{body}' + (wp+scripts if js else ''))


def visit(page, html, responses=()):
    requests = []

    def serve(route):
        url = urlsplit(route.request.url)
        if route.request.url == origin:
            return route.fulfill(content_type='text/html', body=html)
        if url.hostname != 'test.invalid' or not url.path.endswith('/upcoming'):
            return route.abort()
        params = parse_qs(url.query)
        requests.append(params)
        if not responses:
            return route.abort()
        response = responses.pop(0)
        if response is None:
            return route.abort()
        if isinstance(response, int):
            return route.fulfill(status=response, body='{}')
        return route.fulfill(json=response['rows'], headers=response['headers'])

    page.unroute_all(behavior='wait')
    page.route('**/*', serve)
    page.goto(origin)
    return requests


def compare(scope, rows):
    expected = [[r['extendedProps']['dateLabel'], r['title'], r['extendedProps']['source']['name'],
                 r['extendedProps']['location']] for r in rows]
    actual = scope.locator(items).evaluate_all("""nodes=>nodes.map(li=>Array.from(li.children,e=>e.textContent))""")
    assert actual == expected, (len(actual), len(expected))
    assert scope.locator(items).evaluate_all("""nodes=>nodes.every(li=>
        li.scrollWidth<=li.clientWidth+1 && li.querySelector('strong') && li.querySelector('.gathering-bell-source'))""")
    assert all(a['start'] <= b['start'] for a,b in zip(rows, rows[1:]))
    assert len({r['id'] for r in rows}) == len(rows)
    assert len({r['extendedProps']['location'] for r in rows}) == len(rows)


def main():
    data = fixture()
    sizes = {'agenda1':60, 'agenda3':180, 'agenda10':500, 'upcoming1':20, 'upcoming3':20,
             'upcoming10':20, 'agenda20':20, 'upcoming500':500, 'defaultAgenda':100,
             'defaultUpcoming':5, 'selected':6, 'combined':120, 'partial':500, 'hiddenPartial':20}
    with launch_chromium() as browser:
        page = browser.new_page(viewport={'width':1000, 'height':820})
        offline = browser.new_page(java_script_enabled=False, viewport={'width':360, 'height':820})
        errors = []
        page.on('pageerror', lambda e: errors.append(str(e)))
        page.set_default_timeout(5000)
        for key, size in sizes.items():
            case = data[key]
            rows = case['rows']
            assert len(rows) == size, key
            assert len({r['extendedProps']['source']['name'] for r in rows}) == (
                1 if key in ('agenda1','upcoming1','selected') else 3 if key.endswith('3')
                else 2 if key == 'combined' else 9 if key in ('partial','hiddenPartial') else min(size,10))
            label = 'Upcoming events' if 'upcoming' in key.lower() or key == 'combined' else 'Pastoral agenda'
            visit(offline, document(case['server'], js=False))
            assert offline.get_by_role('region', name=label).count() == 1
            compare(offline, rows)
            requests = visit(page, document(case['dynamic']), [case])
            page.locator(items).first.wait_for()
            assert page.get_by_role('region', name=label).count() == 1
            compare(page, rows)
            assert len(requests) == 1 and requests[0]['include_source'] == ['1']
            if key in ('selected','combined'):
                assert set(requests[0]['sources'][0].split(',')) == {r['extendedProps']['source']['id'] for r in rows}
            if key in ('partial', 'hiddenPartial'):
                assert page.locator(status).is_visible() and offline.locator('.gathering-bell-coverage').is_visible()
                assert all('Source 0 ' not in r['extendedProps']['source']['name'] for r in rows)
                if key == 'hiddenPartial':
                    assert not page.locator('.gathering-bell-freshness').is_visible()
                    assert not offline.locator('.gathering-bell-freshness').is_visible()
            else:
                assert not page.locator(status).is_visible()
            print('PASS',key,size,flush=True)

        for count in (1,3,10):
            visit(offline, document(data[f'calendar{count}'], js=False))
            compare(offline, data[f'agenda{count}']['rows'])
        visit(offline, document(data['selectedCalendar'], js=False))
        compare(offline, data['singleSource']['rows'])
        for key, expected, code in [('all', 'agenda10', 200), ('selected', 'singleSource', 200),
                                    ('expired', None, 503), ('invalid', None, 404)]:
            result = fixture(key)
            assert result['status'] == code
            assert 'example.org' not in result['html'] and 'private-' not in result['html']
            if expected:
                assert 'gathering-bell-frontend' in result['styles']
                visit(offline, document(result['html'], js=False))
                compare(offline, data[expected]['rows'])
            else:
                assert '<li>' not in result['html']
        print('PASS embedded and standalone HTML, scope and status')
        for body in (data['selected']['dynamic'], data['combined']['dynamic'], data['dynamicCalendar']):
            visit(offline, document(body))
            assert offline.locator(status).inner_text() == '' and offline.locator(fallback).is_visible()
            offline.keyboard.press('Tab')
            assert offline.locator(fallback).evaluate('e=>e===document.activeElement')
            assert 'sources=' in offline.locator(fallback).get_attribute('href')
            visit(page, document(body, js=False))
            assert page.locator(status).inner_text() == '' and page.locator(fallback).is_visible()
        print('PASS disabled or blocked scripts')
        case = data['agenda20']
        # Hold a real fetch promise open, then fail it. A rejected origin must never show loading.
        hold = """<script>window.fetch=()=>new Promise((resolve,reject)=>{window.fail=reject});</script>"""
        visit(page, document(case['dynamic']+hold))
        assert page.locator(status).inner_text() == 'Loading calendar…'
        assert page.locator('section').get_attribute('aria-busy') == 'true'
        page.evaluate('window.fail(new Error("offline"))')
        page.locator(fallback).wait_for()
        assert page.locator('section').get_attribute('aria-busy') == 'false'
        blocked = case['dynamic'].replace('test.invalid', 'other.invalid')
        visit(page, document(blocked+hold))
        page.locator('.gathering-bell-live-retry').wait_for()
        assert not page.evaluate('!!window.fail')
        expired = json.loads(case['headers']['X-TGB-Sync'])
        expired['age'] = expired['valid_for']
        stale = dict(case, headers={'X-TGB-Sync':json.dumps(expired)})
        for response in (None, 503, dict(case, rows=[]), dict(case, headers={}), stale):
            visit(page, document(case['dynamic']), [response])
            page.locator(fallback).wait_for()
            assert page.locator(fallback).is_visible()
            if response and isinstance(response, dict) and not response['rows']:
                assert 'No events' in page.locator(status).inner_text()
            else:
                assert page.locator('.gathering-bell-live-retry').is_visible()
            assert page.locator(items).count() == 0
        visit(page, document(case['dynamic']), [503, case])
        page.locator('.gathering-bell-live-retry').press('Enter')
        page.locator(items).first.wait_for()
        assert page.locator('section').evaluate('e=>e===document.activeElement')
        compare(page, case['rows'])
        print('PASS failure, empty, unavailable and keyboard retry')
        visit(offline, document(data['unavailable'], js=False))
        assert not offline.locator(items).count()
        visit(page, document(case['server'], width=320).replace('font:16px', 'font:32px'))
        compare(page, case['rows'])
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
        first, second = data['selected'], data['combined']
        visit(page, document(first['dynamic']+second['dynamic']), [first, second])
        page.locator('section').last.locator(items).first.wait_for()
        compare(page.locator('section').first, first['rows'])
        compare(page.locator('section').last, second['rows'])
        print('PASS multiple instances')
        if os.environ.get('TGB_MC8_VISUALS'):
            output = Path(os.environ['TGB_MC8_VISUALS']).resolve()
            assert not output.is_relative_to(root)
            output.mkdir(parents=True, exist_ok=True)
            for name, body in [('server', case['server']), ('no-js', case['dynamic'])]:
                visit(offline, document(body, js=False))
                offline.screenshot(path=output/f'{name}.png')
            visit(page, document(data['partial']['dynamic'], width=620), [data['partial']])
            page.locator(items).first.wait_for()
            page.screenshot(path=output/'partial.png')
        assert not errors, errors


if __name__ == '__main__':
    main()
