#!/usr/bin/env node
/**
 * Static PHP syntax check for environments without a PHP binary.
 * Parses every .php file with php-parser and reports syntax errors.
 *
 * Usage:  node tools/php-lint.js [dir]
 * Exit:   0 = all files parsed, 1 = at least one syntax error
 */
const fs = require('fs');
const path = require('path');
const Engine = require('php-parser');

const root = path.resolve(process.argv[2] || '.');
const engine = new Engine({
    parser: { extractDoc: true, php7: true, suppressErrors: false },
    ast: { withPositions: true },
});

const SKIP = new Set(['node_modules', '.git', 'vendor', 'dist', 'build']);

function walk(dir, out = []) {
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        if (SKIP.has(entry.name)) continue;
        const full = path.join(dir, entry.name);
        if (entry.isDirectory()) walk(full, out);
        else if (entry.name.endsWith('.php')) out.push(full);
    }
    return out;
}

const files = walk(root);
const failures = [];

for (const file of files) {
    const code = fs.readFileSync(file, 'utf8');
    try {
        engine.parseCode(code, file);
    } catch (err) {
        failures.push({
            file: path.relative(root, file),
            line: err.lineNumber ?? err.loc?.start?.line,
            message: String(err.message).split('\n')[0],
        });
    }
}

for (const f of failures) {
    console.error(`✗ ${f.file}:${f.line ?? '?'}  ${f.message}`);
}

console.log(
    `\n${failures.length === 0 ? '✓' : '✗'} parsed ${files.length} PHP file(s), ${failures.length} with syntax errors`
);

process.exit(failures.length === 0 ? 0 : 1);
