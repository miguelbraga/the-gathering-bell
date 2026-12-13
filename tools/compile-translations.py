"""Compile pt_PT with Babel and normalize the empty hash-table offset for WordPress 6.4 POMO."""
from pathlib import Path
from io import BytesIO
import gettext
import struct
from babel.messages.pofile import read_po
from babel.messages.mofile import write_mo

root = Path(__file__).resolve().parents[1]
lang = root / 'the-gathering-bell' / 'languages'
po = lang / 'the-gathering-bell-pt_PT.po'
mo = po.with_suffix('.mo')
with po.open('rb') as f:
    catalog = read_po(f, locale='pt_PT', abort_invalid=True)
for message in catalog:
    errors = message.check(catalog)
    if errors:
        raise ValueError(f'{message.id!r}: {errors}')
output = BytesIO()
write_mo(output, catalog)
raw = bytearray(output.getvalue())
magic, revision, count, originals, translations, hash_size, hash_offset = struct.unpack_from('<7I', raw)
if magic != 0x950412de or revision != 0 or hash_size != 0 or originals != 28 or translations != 28 + 8 * count:
    raise ValueError('Unexpected MO layout; review compiler before publishing.')
# POMO in WordPress 6.4 expects this offset, including when hash size is zero.
struct.pack_into('<I', raw, 24, translations + 8 * count)
gettext.GNUTranslations(BytesIO(raw))
mo.write_bytes(raw)
print(f'Compiled {count} MO entries; empty hash-table offset = {translations + 8 * count}.')
