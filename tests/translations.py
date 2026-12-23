"""Regression for the legacy WordPress POMO MO header and translation content."""
from pathlib import Path
from io import BytesIO
import gettext, struct, json
from babel.messages.pofile import read_po
from babel.messages.mofile import write_mo
root = Path(__file__).resolve().parents[1] / 'the-gathering-bell' / 'languages'
mo = root / 'the-gathering-bell-pt_PT.mo'
completed = 0
raw = mo.read_bytes()
magic, rev, count, orig, trans, size, offset = struct.unpack_from('<7I', raw)
assert magic == 0x950412de and rev == 0 and orig == 28 and trans == orig + 8*count and size == 0 and offset == trans + 8*count
completed += 1
print('PASS legacy POMO header offsets (including zero-sized hash table)')
for table in (orig, trans):
    for i in range(count):
        n, pos = struct.unpack_from('<II',raw,table+8*i)
        assert offset <= pos and pos+n < len(raw) and raw[pos+n] == 0
        raw[pos:pos+n].decode('utf-8')
completed += 1
print('PASS string table bounds, terminators and UTF-8')
with mo.with_suffix('.po').open('rb') as f:
    catalog = read_po(f, locale='pt_PT', abort_invalid=True)
expected=BytesIO(); write_mo(expected,catalog);expected.seek(0)
a=gettext.GNUTranslations(BytesIO(raw)); b=gettext.GNUTranslations(expected)
assert a._catalog == b._catalog and a.gettext('Settings') == 'Definições'
version = (root.parent / 'the-gathering-bell.php').read_text(encoding='utf-8').split(' * Version: ',1)[1].splitlines()[0]
assert a.info()['project-id-version'] == f'The Gathering Bell {version}'
completed += 1
print('PASS PO/MO equivalence, Settings translation and release metadata')
files=list(root.glob('*.json')); assert len(files)==8
for p in files: json.loads(p.read_text())
completed += 1
print('PASS eight JS translation JSON files')
print('TOTAL',completed)
