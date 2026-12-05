"""Compare the bilingual UI inventory with a clean, integrated 4cms source tree."""

import argparse
from collections import defaultdict
import difflib
import hashlib
import json
from pathlib import Path, PurePosixPath
import re
from textwrap import wrap
import zipfile


ROOT = Path(__file__).resolve().parents[2]
DEV = ROOT / 'dev'
MARKER = '<!-- surface-inventory -->'
END = '<!-- /surface-inventory -->'
# Dispatch may continue in a separate file. Do not count outbound links to
# another controller as actions on the referring page.
HANDLERS = {
    'admin/index.php': ['admin/admin_global.php'],
    'admin/progress.php': ['admin/fourcms-admin-progress.php'],
    'admin/resizer.php': ['admin/fourcms-admin-resizer.php'],
    'admin/backup.php': ['admin/fourcms-admin-backup.php', 'admin/fourcms-admin-backup-view.php'],
    'admin/email.php': ['admin/fourcms-admin-mail.php', 'admin/fourcms-admin-mail-view.php'],
    'admin/plugins/clear_cache.php': ['admin/fourcms-admin-cache.php'],
    'admin/plugins/migrate_keywords.php': ['admin/fourcms-admin-keyword-migration.php', 'admin/fourcms-admin-keyword-migration-view.php'],
    'admin/plugins/files_check.php': ['admin/fourcms-admin-file-audit.php', 'admin/fourcms-admin-file-audit-view.php'],
    'rss.php': ['includes/fourcms-gallery-rss.php'],
    'admin/plugins/rebuild_searchindex.php': ['admin/fourcms-admin-search-index.php', 'admin/fourcms-admin-search-index-view.php'],
    'install.php': ['fourcms-setup.php'],
    'download.php': ['includes/fourcms-gallery-download.php', 'includes/fourcms-gallery-download-notice.php'],
    'logout.php': ['includes/fourcms-gallery-signout.php'],
    'member.php': ['includes/fourcms-gallery-contributor-route.php', 'includes/fourcms-gallery-upload.php'],
    'postcards.php': ['includes/fourcms-gallery-postcard-route.php'],
    **{f'admin/{page}.php': [f'admin/fourcms-admin-{handler}.php'] for page, handler in (
        ('categories', 'categories'), ('comments', 'comments'), ('settings', 'settings-view'),
        ('stats', 'stats'), ('templates', 'templates'), ('usergroups', 'groups'),
    )},
}
SUPPORT = {'config.new.php', 'global.php', 'admin/admin_functions.php', 'admin/admin_global.php'}
LITERAL = r"""['"]([a-z][a-z0-9_]*)['"]"""
COMPARED = re.compile(r'\$action\s*(?:===?|!==?)\s*' + LITERAL)
LIST = re.compile(r'in_array\s*\(\s*\$action\s*,\s*\[([^\]]*)\]', re.S)
LINK = re.compile(r"""['"]([\w/]+\.php)\?action=([a-z0-9_]+)""")
FIELD = re.compile(r"""'([a-z0-9_]+)'\s*=>\s*'([a-z]+)'""")


def relevant(name):
    path = PurePosixPath(name)
    return (bool(name) and name != 'config.php' and
            (path.suffix == '.php' or
             (path.parts[0] in {'templates', 'lang', 'admin'} and path.suffix in {'.html', '.xml', '.css', '.js'})))


def digests(archive):
    baseline = json.loads((DEV / 'baseline.json').read_text())
    if hashlib.sha256(archive.read_bytes()).hexdigest() != baseline['archiveSha256']:
        raise ValueError('Supply the pinned 4images 1.11 archive.')
    with zipfile.ZipFile(archive) as source:
        original = {n.removeprefix('4images/'): hashlib.sha256(source.read(n)).hexdigest()
                    for n in source.namelist() if relevant(n.removeprefix('4images/'))}
    expected = dict(original)
    for manifest in sorted((DEV / 'patches').glob('*.json')):
        patch = json.loads(manifest.read_text())
        if relevant(patch['path']):
            if 'source' in patch:
                asset = manifest.parent / patch['source']
                if hashlib.sha256(asset.read_bytes()).hexdigest() != patch['after']:
                    raise ValueError(f'Patch asset differs from its manifest: {asset.name}')
            expected[patch['path']] = patch['after']
    return original, expected


def read_site(site, expected):
    # Never execute gallery files or load installation-specific configuration.
    observed = {p.relative_to(site).as_posix() for p in site.glob('*.php') if p.name != 'config.php'}
    for folder in ('admin', 'includes', 'lang', 'templates'):
        observed.update(p.relative_to(site).as_posix() for p in (site / folder).rglob('*')
                        if relevant(p.relative_to(site).as_posix()))
    if observed != set(expected):
        raise ValueError(f'Use a clean integrated tree. Missing {sorted(set(expected) - observed)}, '
                         f'unclassified {sorted(observed - set(expected))}')
    code = {}
    for name, digest in sorted(expected.items()):
        path = site / name
        if path.resolve() != path or not path.is_file():
            raise ValueError(f'Expected a regular file in the integrated tree: {name}')
        data = path.read_bytes()
        if hashlib.sha256(data).hexdigest() != digest:
            raise ValueError(f'Integrated file differs from this checkout: {name}')
        if name.endswith('.php'):
            code[name] = data.decode('utf-8', errors='replace')
    return code


def actions(page, code):
    source = '\n'.join(code[path] for path in [page, *HANDLERS.get(page, [])])
    found = set(COMPARED.findall(source))
    for block in LIST.findall(source):
        found.update(re.findall(LITERAL, block))
    if page in {'admin/index.php', 'admin/backup.php', 'admin/email.php', 'admin/plugins/clear_cache.php', 'admin/plugins/migrate_keywords.php',
                'admin/plugins/rebuild_searchindex.php', 'admin/plugins/files_check.php'}:
        found.update(re.findall(r'name="action" value="([a-z]+)"', source))
    if page == 'admin/backup.php':
        writes = source.split('$writeActions = [', 1)[1].split('];', 1)[0]
        found.update(re.findall(LITERAL, writes))
    if page == 'admin/plugins/files_check.php':
        found.update(re.findall(r'\?action=([a-z]+)', source))
    if page in {'rss.php', 'install.php'}:
        found.update(re.findall(r'\bcase\s+' + LITERAL, source))
    if page == 'admin/validateimages.php':
        block = source.split('match ($action) {', 1)[1].split('default =>', 1)[0]
        for keys in re.findall(r'^\s*(.*?)\s*=>', block, re.M):
            found.update(re.findall(LITERAL, keys))
    if page == 'admin/usergroups.php':
        screens = source.split('$screens = [', 1)[1].split('];', 1)[0]
        found.update(re.findall(LITERAL + r'\s*=>', screens))
    if page.startswith('admin/'):
        shell = code['admin/fourcms-admin-shell.php']
        found.update(action for path, action in LINK.findall(shell) if 'admin/' + path == page)
    return sorted(found)


def is_page(name):
    path = PurePosixPath(name)
    return (str(path.parent) in {'.', 'admin', 'admin/plugins'} and name not in SUPPORT
            and not path.name.startswith(('fourcms-', 'update_')))


def inventory(site, archive):
    original, expected = digests(archive)
    code = read_site(site, expected)
    pages = sorted(name for name in code if is_page(name))
    if set(HANDLERS) - set(pages):
        raise ValueError('A mapped controller disappeared. Review HANDLERS.')
    # New dispatch code outside the known pages needs ownership review.
    mapped = set(pages) | {handler for paths in HANDLERS.values() for handler in paths}
    shared = sorted(name for name, source in code.items() if name not in mapped
                    and (COMPARED.search(source) or LIST.search(source)))

    def mark(name):
        return '+' if name not in original else '=' if original[name] == expected[name] else '~'

    browser = (DEV / 'browser/index.php').read_text()
    states = set()
    for expression in re.findall(r'archivePage\(\$lang, [^,]+, ([^,]+),', browser):
        # A conditional may choose the state based on the archive source.
        states.update(re.findall(LITERAL, expression.rsplit('?', 1)[-1]))
    lines = ['```text', '+ dev/browser/index.php  ' + ' '.join(sorted(states)), '']
    templates = {PurePosixPath(name).stem for name in expected
                 if name.startswith('templates/default_960px/') and name.endswith(('.html', '.xml'))}
    for page in pages:
        labels = ' '.join(actions(page, code)) or '–'
        lines.extend(wrap(f'{mark(page)} {page}  {labels}', width=100, subsequent_indent='    '))
        if page in HANDLERS:
            lines.append('    ↳ ' + ', '.join(HANDLERS[page]))
        if '/' not in page and page != 'install.php':
            source = '\n'.join(code[path] for path in [page, *HANDLERS.get(page, [])])
            names = re.findall(r'(?:parse_template\(\s*|\$main_template\s*=\s*)' + LITERAL, source)
            direct = sorted(set(names) & templates)
            if direct:
                lines.extend(wrap('    ◇ ' + ' '.join(direct), width=100, subsequent_indent='      '))
    lines.append('')
    for path in shared:
        lines.append(f'↳ {path}  ' + ' '.join(actions(path, code)))
    lines.extend(['', 'admin/settings.php'])
    sections = code['admin/fourcms-admin-settings.php'].split('function fourcmsSettingsSections()', 1)[1].split('\n}', 1)[0]
    fields = {}
    current = None
    for line in sections.splitlines():
        if section := re.match(r"        '([a-z]+)' => \[", line):
            current = section[1]
            fields[current] = []
        for field, kind in FIELD.findall(line):
            if current is None:
                raise ValueError('A settings field has no recognised section.')
            fields[current].append(f'{field}({kind})')
    if not fields or not all(fields.values()):
        raise ValueError('Review the settings section parser.')
    for section, controls in fields.items():
        lines.append('  ' + section)
        lines.extend(wrap(' '.join(controls), width=100, initial_indent='    ', subsequent_indent='    '))
    groups = defaultdict(list)
    for name in sorted(set(expected) - set(pages)):
        path = PurePosixPath(name)
        groups[str(path.parent), mark(name)].append(path.name)
    identical = defaultdict(list)
    for (folder, status), files in sorted(groups.items()):
        identical[status, tuple(files)].append(folder)
    for (status, files), folders in identical.items():
        lines.extend(['', status + ' ' + ' '.join(folder + '/' for folder in folders)])
        lines.extend(wrap(' '.join(files), width=100, initial_indent='  ', subsequent_indent='  ',
                          break_on_hyphens=False))
    lines.append('```')
    return '\n'.join(lines) + '\n'


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('archive', type=Path)
    parser.add_argument('--site', type=Path, default=ROOT / '.local/site')
    parser.add_argument('--print', action='store_true', dest='show', help='Print the current block for manual review.')
    args = parser.parse_args()
    try:
        block = inventory(args.site.resolve(strict=True), args.archive)
    except (OSError, ValueError, IndexError, KeyError) as error:
        parser.error(str(error))
    if args.show:
        print(block, end='')
        return
    stale = False
    for suffix in ('', '.de'):
        path = ROOT / f'docs/SURFACES{suffix}.md'
        document = path.read_text(encoding='utf-8')
        if document.count(MARKER + '\n') != 1 or document.count(END) != 1:
            parser.error(f'Missing or duplicate inventory markers in {path}')
        current = document.split(MARKER + '\n', 1)[1].split(END, 1)[0]
        if current != block:
            print(''.join(difflib.unified_diff(current.splitlines(True), block.splitlines(True),
                                               fromfile=str(path), tofile='integrated site')))
            stale = True
    if stale:
        raise SystemExit('Review the changed surfaces and update both inventories.')
    print('Both documented inventories match the integrated source files. Runtime and visual checks remain separate.')


if __name__ == '__main__':
    main()
