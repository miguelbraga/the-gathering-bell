"""Exercise credential validation against disposable filesystem fixtures and mocked Google calls."""

import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile

REPO = Path(__file__).resolve().parents[1]
ROOT_ERROR = 'Cannot verify the public web roots. Check DOCUMENT_ROOT and GATHERING_BELL_PUBLIC_ROOT.'
PATH_ERROR = 'Use an absolute filesystem path for the Google credentials in wp-config.php.'
ACCESS_ERROR = 'PHP cannot access the credentials file.'
PRIVATE_ERROR = 'The credentials file must be outside the public web root and WordPress installation.'
KEY = b'{"type":"service_account","client_email":"fake@example.com","private_key":"fake-test-key"}'


def run_matrix(folder, php):
    fixture = Path(folder)
    web = fixture / "WPR004-PRIVATE web's área"
    wp = fixture / 'wordpress'
    private = web.with_name(web.name + '-sibling')
    for path in (web, wp, private):
        path.mkdir()
    key = private / "private's chave á.json"
    public_key = web / 'public.json'
    wp_key = wp / 'wp.json'
    contents = {key: KEY, public_key: b'public fixture sentinel', wp_key: b'wp fixture sentinel'}
    for path, data in contents.items():
        path.write_bytes(data)
    common = {'abspath': str(wp), 'document': str(web), 'key': str(key)}
    cases = checks = 0

    def case(name, *, accept=False, message=ROOT_ERROR, absent=(), allowed=(), **override):
        nonlocal cases, checks
        config = {**common, 'accept': accept, 'message': message, **override}
        if allowed:
            config['open_basedir'] = os.pathsep.join(map(str, (REPO, *allowed)))
        for field in absent:
            config.pop(field)
        command = [
            *php, '-d', 'error_reporting=32767',
            'tests/regression.php', '--wpr004-case', json.dumps(config),
        ]
        result = subprocess.run(command, cwd=REPO, capture_output=True, encoding='utf-8', timeout=20)
        totals = [line for line in result.stdout.splitlines() if line.startswith('TOTAL ')]
        if result.returncode or len(totals) != 1 or result.stderr:
            raise RuntimeError(f'{name} failed ({result.returncode})\n{result.stdout}{result.stderr}')
        cases += 1
        checks += int(totals[0].split()[1])
        print(f'PASS {name}')

    case('private path with apostrophe, spaces, non-ASCII and sibling prefix', accept=True)
    case('private path with a restricted open_basedir', allowed=(wp, web, private), accept=True)
    invalid_key = private / 'invalid.json'
    invalid_key.write_bytes(b'{"type":"service_account","client_email":"invalid","private_key":"fake-test-key"}')
    contents[invalid_key] = invalid_key.read_bytes()
    case('invalid private service account rejected before using cached token',
         key=str(invalid_key), message='Invalid service account JSON file.')
    case('credential in document root', key=str(public_key), message=PRIVATE_ERROR)
    case('credential in separate ABSPATH', key=str(wp_key), message=PRIVATE_ERROR)
    case('configured additional root cannot hide DOCUMENT_ROOT', root=str(private), key=str(public_key), message=PRIVATE_ERROR)
    case('configured additional root also denies credentials', root=str(private), message=PRIVATE_ERROR)
    case('invalid additional root blocks even with usable DOCUMENT_ROOT', root=str(fixture / 'missing'))
    case('type-invalid additional root', root=False)
    case('missing credential path', key=str(private / 'missing'), message=ACCESS_ERROR)
    case('directory credential path', key=str(private), message=ACCESS_ERROR)
    case('inaccessible credential under PHP policy', allowed=(wp, web), message=ACCESS_ERROR)
    case('missing constant', absent=['key'], message='Configure the calendar ID in the plugin settings and the credentials path in wp-config.php.')
    case('empty constant', key='', message='Configure the calendar ID in the plugin settings and the credentials path in wp-config.php.')
    for label, value in {
        'boolean': True, 'integer': 12, 'array': [str(key)], 'null': None, 'relative': 'private.json',
        'wrapper': 'php://memory', 'file wrapper': 'file://' + str(key), 'NUL': str(key) + '\x00',
        'control character': str(key) + '\n', 'windows UNC': r'\\fixture.invalid\share\key.json',
        'slash UNC': '//fixture.invalid/share/key.json', 'Windows device namespace': r'\\.\NUL',
        'Windows extended namespace': r'\\?\C:\private\key.json',
    }.items():
        case(f'reject {label}', key=value, message=PATH_ERROR)
    case('CLI absent DOCUMENT_ROOT', absent=['document'])
    case('CLI absent DOCUMENT_ROOT with explicit root', absent=['document'], root=str(web), accept=True)
    case('CLI empty DOCUMENT_ROOT', document='')
    case('CLI empty DOCUMENT_ROOT with explicit root', document='', root=str(web), accept=True)
    case('CLI present malformed root cannot be replaced', document='relative', root=str(web))
    case('present type-invalid DOCUMENT_ROOT', document=None, root=str(web))
    case('inaccessible DOCUMENT_ROOT', root=str(wp), allowed=(wp, private))
    case('inaccessible ABSPATH', allowed=(web, private))
    case('HTTP absent DOCUMENT_ROOT fails closed', absent=['document'], http_roots=False)
    case('HTTP absent DOCUMENT_ROOT with explicit root', absent=['document'], root=str(web), http_roots=True)
    case('HTTP empty DOCUMENT_ROOT cannot be replaced', document='', root=str(web), http_roots=False)
    case('HTTP invalid DOCUMENT_ROOT cannot be replaced', document='relative', root=str(web), http_roots=False)
    case('HTTP usable DOCUMENT_ROOT', http_roots=True)
    case('HTTP inaccessible DOCUMENT_ROOT cannot be replaced', root=str(wp), http_roots=False, allowed=(wp, private))

    if os.name == 'nt':
        case('Windows lowercase drive and case-insensitive public directory',
             key=str(public_key).lower(), message=PRIVATE_ERROR)
        case('Windows forward slash drive path', key=key.as_posix(), accept=True)
        for label, name in {
            'drive-relative': 'C:key.json', 'drive-less absolute': r'\key.json',
            'alternate stream': str(key) + ':other', 'DOS device': str(private / 'NUL.json'),
            'trailing dot': str(key) + '.', 'trailing space': str(key) + ' ',
        }.items():
            case(f'Windows {label}', key=name, message=PATH_ERROR)
    else:
        backslash_file = private / r'private\key.json'
        backslash_file.write_bytes(KEY)
        contents[backslash_file] = KEY
        case('POSIX literal backslash in a filename', key=str(backslash_file), accept=True)
        case_directory = web.with_name(web.name.upper())
        case_directory.mkdir()
        case_file = case_directory / 'private.json'
        case_file.write_bytes(KEY)
        contents[case_file] = KEY
        case('POSIX case-sensitive public root comparison', key=str(case_file), accept=True)
        for special in ('/dev/null', '/proc/self/root/private.json', '/sys/special'):
            case('POSIX special namespace ' + special, key=special, message=PATH_ERROR)

    private_link = private / 'to-private.json'
    try:
        private_link.symlink_to(key)
    except OSError as exc:
        print(f'SKIP symlink and realpath-cache fixtures (OS error {exc.winerror if os.name == "nt" else exc.errno})')
    else:
        inside_link = web / 'to-private.json'
        inside_link.symlink_to(key)
        alias = private / 'web-alias'
        alias.symlink_to(web, target_is_directory=True)
        case('private link to private credentials', key=str(private_link), accept=True)
        case('public link to private credentials', key=str(inside_link), message=PRIVATE_ERROR)
        case('alias of a public parent with a link back outside it', key=str(alias / inside_link.name), message=PRIVATE_ERROR)
        case('cached private link retargeted to public credentials', key=str(private_link),
             replace_link=[str(private_link), str(public_key)], message=PRIVATE_ERROR)
        case('private link to public credentials', key=str(private_link), message=PRIVATE_ERROR)
        case('configured public root is also checked after resolution', root=str(alias),
             absent=['document'], key=str(public_key), message=PRIVATE_ERROR)
    for path, data in contents.items():
        if path.read_bytes() != data:
            raise RuntimeError('Fixture content changed')
    print(f'TOTAL {cases} cases, {checks} assertions; fixture contents preserved')


if __name__ == '__main__':
    if len(sys.argv) < 2:
        raise SystemExit('Usage: python -X utf8 -B tests/credential_paths.py PHP [PHP_OPTIONS...]')
    with tempfile.TemporaryDirectory(prefix='tgb-wpr004-') as folder:
        run_matrix(folder, sys.argv[1:])
