"""Verify grouping and spacing of real FullCalendar list DOM in Chromium."""
from mobile_list import fixture, inspect
from playwright.sync_api import sync_playwright
import os

geometry = '''() => {
 const r = e => e.getBoundingClientRect();
 const near = (a,b) => Math.abs(a-b) <= 1;
 const headers = [...document.querySelectorAll('.gathering-bell-calendar-mount [data-date]')].filter(e => e.nextElementSibling?.getAttribute('role') === 'list');
 let previous = null;
 return headers.map(h => {
   const group = h.parentElement, list = h.nextElementSibling;
   const heading = h.querySelector('.gathering-bell-list-date-compact');
   const events = [...list.querySelectorAll('.gathering-bell-event')];
   const first = events[0], last = events.at(-1);
   const a = r(heading), b = r(first), g = r(group);
   const style = getComputedStyle(h), ls = getComputedStyle(list);
   const out = {above: a.top-g.top, below: b.top-a.bottom,
     preceding: previous === null ? null : a.top-r(previous).bottom,
     headingInset: a.left-g.left, eventInset: b.left-g.left,
     layoutGap: r(list).top-r(h).bottom,
     interEvent: events.slice(1).map((e,i) => r(e).top-r(events[i]).bottom),
     headingBorder: parseFloat(style.borderBlockEndWidth), listBorder: parseFloat(ls.borderBlockStartWidth),
     groupBorder: parseFloat(getComputedStyle(group).borderBlockEndWidth),
     topPadding: parseFloat(style.paddingTop), listTopPadding: parseFloat(ls.paddingTop)};
   previous = last;
   return out;
 });
}'''

if __name__ == '__main__':
 with sync_playwright() as pw:
    browser = pw.chromium.launch(headless=True, **({'executable_path':os.environ['CHROMIUM_PATH']} if os.environ.get('CHROMIUM_PATH') else {}))
    page = browser.new_page(viewport={'width':1280,'height':1000})
    errors=[];page.on('pageerror',lambda e: errors.append(str(e)))
    count=0
    for theme in ['classic','breezy','forma','monarch','pulse']:
     for width in [280,320,360,390,430]:
        page.goto('about:blank');page.set_content(fixture(theme,width));page.locator('.gathering-bell-list-title').first.wait_for()
        rows=page.evaluate(geometry);result=page.evaluate(inspect)
        assert len(rows)>=2 and not result['clipping'] and result['overflow']<=1,(theme,width,result)
        assert any(row['interEvent'] for row in rows),(theme,width,rows)
        for row in rows:
            assert row['topPadding']==24 and row['listTopPadding']==0,(theme,width,row)
            assert abs(row['layoutGap']-8)<=1 and 0<=row['below']<=18,(theme,width,row)
            assert row['preceding'] is None or row['preceding']>=row['below']+16,(theme,width,row)
            assert abs(row['headingInset']-16)<=1 and abs(row['eventInset']-row['headingInset'])<=1,(theme,width,row)
            assert all(abs(g-12)<=1 for g in row['interEvent']),(theme,width,row)
            assert row['headingBorder']==0 and row['listBorder']==0,(theme,width,row)
        assert all(row['groupBorder']>=1 for row in rows[:-1]),(theme,width,rows)
        count+=1;print('PASS spacing',theme,width,flush=True)
    assert not errors,errors
    browser.close();print('TOTAL',count)
