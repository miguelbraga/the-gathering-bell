"""Package only the plugin directory, not development files."""
from pathlib import Path
import hashlib, re, zipfile
root=Path(__file__).resolve().parents[1]
plugin=root/'the-gathering-bell'
version=re.search(r'^ \* Version: (.+)$',(plugin/'the-gathering-bell.php').read_text(),re.M).group(1).strip()
out=root/'dist';out.mkdir(exist_ok=True)
file=out/f'the-gathering-bell-{version}.zip'
with zipfile.ZipFile(file,'w',zipfile.ZIP_DEFLATED,compresslevel=9) as z:
    for p in sorted(plugin.rglob('*')):
        if p.is_file(): z.write(p,p.relative_to(root).as_posix())
with zipfile.ZipFile(file) as z:
    assert z.testzip() is None
print(file)
print('SHA256',hashlib.sha256(file.read_bytes()).hexdigest())
