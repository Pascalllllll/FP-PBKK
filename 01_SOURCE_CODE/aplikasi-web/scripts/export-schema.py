#!/usr/bin/env python3
"""Export a reproducible SQLite schema from fresh Laravel migrations, without user data."""

import argparse
import json
import os
from pathlib import Path
import sqlite3
import subprocess
import tempfile


def schema(connection):
    return connection.execute("SELECT type,name,tbl_name,sql FROM sqlite_master WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite_%' ORDER BY type,name").fetchall()


def main():
    arguments = argparse.ArgumentParser()
    arguments.add_argument('--check', action='store_true', help='Verify committed artifacts without rewriting them')
    options = arguments.parse_args()
    app = Path(__file__).resolve().parents[1]
    output = app.parents[1] / '02_DATABASE'
    environment = os.environ.copy()
    environment.update(APP_ENV='testing', DB_CONNECTION='sqlite', DB_URL='', CACHE_STORE='array', SESSION_DRIVER='array')
    with tempfile.TemporaryDirectory(prefix='pustaka-schema-') as directory:
        database = Path(directory) / 'fresh.sqlite'
        database.touch()
        environment['DB_DATABASE'] = str(database)
        subprocess.run(['php', 'artisan', 'migrate', '--force'], cwd=app, env=environment, check=True, stdout=subprocess.DEVNULL)
        with sqlite3.connect(database) as connection:
            objects = schema(connection)
            statements = [
                '-- Ruang Pustaka: SQLite schema generated from fresh Laravel migrations.',
                '-- Contains schema, role constants and migration history only; no accounts, sessions or member data.',
                '-- Regenerate: cd 01_SOURCE_CODE/aplikasi-web && python3 scripts/export-schema.py',
                'PRAGMA foreign_keys = OFF;', 'BEGIN TRANSACTION;',
            ]
            statements.extend(row[3] + ';' for row in objects if row[0] == 'table')
            for table in ['roles', 'migrations']:
                for row in connection.execute(f'SELECT * FROM "{table}" ORDER BY id'):
                    literals = [connection.execute('SELECT quote(?)', (value,)).fetchone()[0] for value in row]
                    statements.append(f'INSERT INTO "{table}" VALUES ({", ".join(literals)});')
            statements.extend(row[3] + ';' for row in objects if row[0] != 'table')
            statements.extend(['COMMIT;', 'PRAGMA foreign_keys = ON;', ''])
            sql = '\n'.join(statements)
            tables = {}
            for _, name, _, _ in objects:
                if name in tables or not any(row[0] == 'table' and row[1] == name for row in objects):
                    continue
                tables[name] = {
                    'columns': [dict(zip(['cid', 'name', 'type', 'notnull', 'default', 'pk'], row)) for row in connection.execute(f'PRAGMA table_info("{name}")')],
                    'foreign_keys': [dict(zip(['id', 'seq', 'table', 'from', 'to', 'on_update', 'on_delete', 'match'], row)) for row in connection.execute(f'PRAGMA foreign_key_list("{name}")')],
                    'indexes': [dict(zip(['seq', 'name', 'unique', 'origin', 'partial'], row)) for row in connection.execute(f'PRAGMA index_list("{name}")')],
                }
                for index in tables[name]['indexes']:
                    index['columns'] = [row[2] for row in connection.execute(f'PRAGMA index_info("{index["name"]}")')]
            metadata = json.dumps({'database': 'SQLite', 'tables': tables}, indent=2, ensure_ascii=False) + '\n'
            with sqlite3.connect(Path(directory) / 'imported.sqlite') as imported:
                imported.executescript(sql)
                assert schema(imported) == objects, 'Exported schema differs from the migrations'
                assert imported.execute('PRAGMA integrity_check').fetchone()[0] == 'ok'
                assert imported.execute('PRAGMA foreign_key_check').fetchall() == []
                assert imported.execute('SELECT COUNT(*) FROM users').fetchone()[0] == 0
                assert imported.execute('SELECT COUNT(*) FROM roles').fetchone()[0] == 2
        for filename, contents in [('database.sql', sql), ('schema.json', metadata)]:
            target = output / filename
            if options.check:
                if not target.exists() or target.read_text() != contents:
                    raise SystemExit(f'Outdated artifact: {target}')
            else:
                target.write_text(contents)
    print('SQLite export matches fresh migrations; import, integrity and foreign keys verified.')


if __name__ == '__main__':
    main()
