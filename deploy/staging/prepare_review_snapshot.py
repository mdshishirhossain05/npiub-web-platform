#!/usr/bin/env python3
"""Prepare an isolated, content-only SQLite review snapshot. Never execute the SQL dump."""
import argparse
import gzip
import json
import re
import shutil
import sqlite3
import stat
import tempfile
import zipfile
from pathlib import Path, PurePosixPath

TABLES = (
    'academic_terms', 'alumni', 'department_person', 'departments', 'downloads',
    'events', 'faculties', 'features', 'gallery_albums', 'gallery_images',
    'media', 'menu_items', 'menus', 'news', 'notices', 'pages', 'people',
    'programs', 'research', 'site_settings', 'sliders', 'stats',
)
PUBLIC_SETTINGS = set('site_name address phone email welcome_eyebrow welcome_lead welcome_body_1 welcome_body_2 alumni_count lead_eyebrow lead_title academics_eyebrow academics_title news_eyebrow news_title events_eyebrow research_eyebrow research_title alumni_eyebrow alumni_title gallery_eyebrow gallery_title cta_title chrome_scheme chrome_custom chrome_custom_deep hero_style masthead creds_show creds_label creds_1_title creds_1_note creds_2_title creds_2_note academics_style'.split())
TOKEN = re.compile(r"\s*(?:('(?:\\.|[^'\\])*')|(NULL|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)|([(),;]))", re.S)
IDENT = re.compile(r'^[A-Za-z_][A-Za-z0-9_]*$')
FILE_TYPES = {'.jpg', '.jpeg', '.png', '.webp', '.pdf', '.gif', '.avif', '.doc', '.docx', '.xls', '.xlsx', '.ppt', '.pptx'}

def ident(value):
    if not IDENT.fullmatch(value):
        raise ValueError('Unsafe SQL identifier')
    return '"' + value + '"'

def decode(value):
    escapes = {'0': '\0', 'n': '\n', 'r': '\r', 't': '\t', 'b': '\b', 'Z': '\x1a'}
    return re.sub(r'\\(.)', lambda m: escapes.get(m[1], m[1]), value[1:-1], flags=re.S)

def parse_table(sql, table):
    rows = []
    if not re.search(r'CREATE TABLE\s+' + chr(96) + table + chr(96), sql):
        raise ValueError('Required table missing: ' + table)
    pattern = r'INSERT INTO\s+' + chr(96) + table + chr(96) + r'\s*\(([^)]+)\)\s*VALUES\s*'
    for match in re.finditer(pattern, sql):
        columns = re.findall(chr(96) + r'([^' + chr(96) + r']+)' + chr(96), match[1])
        if not columns or not all(IDENT.fullmatch(c) for c in columns):
            raise ValueError('Unexpected columns in ' + table)
        pos, values, inside = match.end(), [], False
        while True:
            token = TOKEN.match(sql, pos)
            if not token:
                raise ValueError(f'Unsupported dump syntax in {table} at byte {pos}')
            pos = token.end()
            quoted, scalar, punct = token.groups()
            if quoted is not None or scalar is not None:
                if not inside:
                    raise ValueError('Unexpected scalar in ' + table)
                values.append(decode(quoted) if quoted is not None else None if scalar == 'NULL' else scalar)
            elif punct == '(':
                if inside:
                    raise ValueError('Nested record in ' + table)
                inside = True
            elif punct == ')':
                if not inside or len(values) != len(columns):
                    raise ValueError('Column count mismatch in ' + table)
                rows.append(dict(zip(columns, values)))
                values, inside = [], False
            elif punct == ';':
                if inside:
                    raise ValueError('Incomplete row in ' + table)
                break
    return rows

def load_sources(sql_path, archive_path):
    opener = gzip.open if sql_path.suffix == '.gz' else open
    with opener(sql_path, 'rt', encoding='utf-8') as fh:
        sql = fh.read()
    rows = {table: parse_table(sql, table) for table in TABLES}
    unknown_settings = {r['key'] for r in rows['site_settings']} - PUBLIC_SETTINGS
    if unknown_settings:
        raise ValueError('Unreviewed site settings; refusing to copy: ' + ', '.join(sorted(unknown_settings)))
    with zipfile.ZipFile(archive_path) as archive:
        files = set(archive.namelist())
        for row in rows['media']:
            if row['disk'] != 'public' or row['conversions_disk'] != 'public':
                raise ValueError('Non-public media disk requires explicit mapping')
            filename = row['file_name']
            if Path(filename).name != filename or not str(row['id']).isdigit():
                raise ValueError('Unsafe media record path')
            path = f"public/{row['id']}/{filename}"
            if path not in files:
                raise ValueError('Missing original media ID ' + str(row['id']))
            if archive.getinfo(path).file_size != int(row['size']):
                raise ValueError('Original media byte size mismatch: ID ' + str(row['id']))
        for info in archive.infolist():
            path = PurePosixPath(info.filename)
            if path.is_absolute() or '..' in path.parts or not path.parts or path.parts[0] != 'public' or '\\' in info.filename:
                raise ValueError('Unsafe archive path')
            if stat.S_ISLNK(info.external_attr >> 16):
                raise ValueError('Archive symlinks are not accepted')
            if not info.is_dir() and path.name != '.gitignore' and path.suffix.lower() not in FILE_TYPES:
                raise ValueError('Unsupported media file extension: ' + path.suffix)
    return rows

def prepare(template, output, rows, archive_path):
    if output.exists():
        raise ValueError('Output already exists; never overwrite a snapshot')
    if not template.is_file():
        raise ValueError('Template must be a freshly migrated SQLite database')
    output.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(prefix='.npiub-review-', dir=output.parent) as temporary:
        work = Path(temporary) / 'snapshot'
        work.mkdir()
        db = work / 'database.sqlite'
        with sqlite3.connect(template.resolve().as_uri() + '?mode=ro', uri=True) as src:
            with sqlite3.connect(db) as dst:
                src.backup(dst)
        with sqlite3.connect(db) as conn:
            # Refuse production or previously provisioned account credentials.
            if conn.execute('SELECT COUNT(*) FROM users').fetchone()[0]:
                raise ValueError('Template must contain zero users; provision a separate review account later')
            conn.execute('PRAGMA foreign_keys=OFF')
            with conn:
                for table, records in rows.items():
                    schema = {r[1] for r in conn.execute('PRAGMA table_info(' + ident(table) + ')')}
                    if not schema:
                        raise ValueError('Migrated template missing table: ' + table)
                    for row in records:
                        missing = set(row) - schema
                        if missing:
                            raise ValueError(f'{table} fields absent in migrated template: {sorted(missing)}')
                    conn.execute('DELETE FROM ' + ident(table))
                    for row in records:
                        columns = ','.join(map(ident, row))
                        marks = ','.join('?' for _ in row)
                        conn.execute(f'INSERT INTO {ident(table)} ({columns}) VALUES ({marks})', tuple(row.values()))
                    actual = conn.execute('SELECT COUNT(*) FROM ' + ident(table)).fetchone()[0]
                    if actual != len(records):
                        raise ValueError('Row count mismatch: ' + table)
                problems = conn.execute('PRAGMA foreign_key_check').fetchall()
                if problems:
                    raise ValueError(f'Imported snapshot contains {len(problems)} foreign key violations; investigate before deployment')
            if conn.execute('PRAGMA integrity_check').fetchone()[0] != 'ok':
                raise ValueError('SQLite integrity check failed')
        with zipfile.ZipFile(archive_path) as archive:
            for info in archive.infolist():
                if info.is_dir() or PurePosixPath(info.filename).name == '.gitignore':
                    continue
                target = work.joinpath(*PurePosixPath(info.filename).parts)
                target.parent.mkdir(parents=True, exist_ok=True)
                with archive.open(info) as source, target.open('wb') as out:
                    shutil.copyfileobj(source, out)
        manifest = {'rows': {k: len(v) for k, v in rows.items()}, 'original_media_verified': len(rows['media']), 'production_accounts_imported': 0}
        (work / 'review-manifest.json').write_text(json.dumps(manifest, indent=2))
        work.rename(output)

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--sql', type=Path, required=True)
    parser.add_argument('--uploads', type=Path, required=True)
    parser.add_argument('--verify-only', action='store_true')
    parser.add_argument('--template', type=Path)
    parser.add_argument('--output', type=Path)
    args = parser.parse_args()
    rows = load_sources(args.sql, args.uploads)
    print(json.dumps({'table_counts': {k: len(v) for k, v in rows.items()}, 'verified_original_media': len(rows['media'])}, indent=2))
    if not args.verify_only:
        if args.template is None or args.output is None:
            parser.error('--template and --output are required unless --verify-only is used')
        prepare(args.template, args.output, rows, args.uploads)
        print('Private review snapshot prepared; no production accounts or messages imported.')

if __name__ == '__main__':
    main()
