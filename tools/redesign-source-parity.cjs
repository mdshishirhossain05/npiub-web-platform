const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const base = process.argv[2];
assert.ok(base, 'Baseline commit required');
const git = (...args) => execFileSync('git', args, { encoding: 'utf8' });
const paths = ref => git('ls-tree', '-r', '--name-only', '-z', ref).split('\0').filter(Boolean);
const before = paths(base);
const after = new Set(paths('HEAD'));
const missing = before.filter(path => !after.has(path));
assert.deepEqual(missing, [], 'No original source file may disappear');
for (const prefix of ['routes/', 'app/Http/Controllers/', 'app/Models/', 'app/Filament/', 'database/migrations/']) {
    const changed = git('diff', '--name-only', base, 'HEAD', '--', prefix).trim();
    assert.equal(changed, '', 'Backend contracts require an explicitly reviewed migration: ' + prefix);
}
console.log(JSON.stringify({baseline:base, originalFiles:before.length, currentFiles:after.size, missing}, null, 2));
