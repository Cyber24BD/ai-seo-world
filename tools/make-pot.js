#!/usr/bin/env node
/**
 * Minimal .pot generator (replacement for `wp i18n make-pot` on machines without PHP).
 *
 * Extracts gettext calls from PHP sources and writes languages/seo-world.pot:
 *   __() _e() esc_html__() esc_attr__() esc_html_e() esc_attr_e()
 *   _x( $text, $context, $domain )  _n( $single, $plural, $number, $domain )
 *
 * Usage: node tools/make-pot.js
 */
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const DOMAIN = 'seo-world';
const OUT = path.join(ROOT, 'languages', 'seo-world.pot');
const VERSION = (() => {
    const m = fs.readFileSync(path.join(ROOT, 'seo-world.php'), 'utf8').match(/Version:\s*([0-9.]+)/);
    return m ? m[1] : '0.0.0';
})();

// Group 1 = opening quote, group 2 = string body (backreference keeps the quote paired).
const STR = String.raw`(['"])((?:\\.|(?!\1)[^\\])*)\1`;

const RE_SIMPLE = new RegExp(
    String.raw`\b(?:__|_e|esc_html__|esc_attr__|esc_html_e|esc_attr_e)\s*\(\s*` + STR,
    'g'
);
// _x( $text, $context, $domain ) — group 2 = text, group 4 = context
const RE_X = new RegExp(
    String.raw`\b_x\s*\(\s*` + STR + String.raw`\s*,\s*` + STR.replace(/\\1/g, '\\3'),
    'g'
);
// _n( $single, $plural, $number, $domain ) — group 2 = single, group 4 = plural
const RE_N = new RegExp(
    String.raw`\b_n\s*\(\s*` + STR + String.raw`\s*,\s*` + STR.replace(/\\1/g, '\\3'),
    'g'
);

const SKIP = new Set(['node_modules', '.git', 'vendor', 'tools', 'dist', 'build']);

function walk(dir, out = []) {
    for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
        if (SKIP.has(e.name)) continue;
        const full = path.join(dir, e.name);
        if (e.isDirectory()) walk(full, out);
        else if (e.name.endsWith('.php')) out.push(full);
    }
    return out;
}

function unescape(s) {
    return s.replace(/\\(['"\\])/g, '$1').replace(/\\n/g, '\n').replace(/\\t/g, '\t');
}

const entries = new Map(); // key -> { msgid, plural, context, refs:Set }

function add(entry, ref) {
    const key = `${entry.context || ''}\u0004${entry.msgid}\u0004${entry.plural || ''}`;
    if (!entries.has(key)) entries.set(key, { ...entry, refs: new Set() });
    entries.get(key).refs.add(ref);
}

for (const file of walk(ROOT)) {
    const code = fs.readFileSync(file, 'utf8');
    const rel = path.relative(ROOT, file).split(path.sep).join('/');
    const lineAt = (index) => code.slice(0, index).split('\n').length;

    for (const m of code.matchAll(RE_SIMPLE)) {
        const text = unescape(m[2]);
        if (text.trim() === '') continue;
        add({ msgid: text }, `${rel}:${lineAt(m.index)}`);
    }

    for (const m of code.matchAll(RE_X)) {
        const text = unescape(m[2]);
        const context = unescape(m[4]);
        if (text.trim() === '') continue;
        add({ msgid: text, context }, `${rel}:${lineAt(m.index)}`);
    }

    for (const m of code.matchAll(RE_N)) {
        const single = unescape(m[2]);
        const plural = unescape(m[4]);
        if (single.trim() === '') continue;
        add({ msgid: single, plural }, `${rel}:${lineAt(m.index)}`);
    }
}

function q(s) {
    return '"' + s.replace(/\\/g, '\\\\').replace(/"/g, '\\"').replace(/\n/g, '\\n') + '"';
}

const list = [...entries.values()].sort((a, b) =>
    (a.context || '').localeCompare(b.context || '') || a.msgid.localeCompare(b.msgid)
);

const now = new Date().toISOString().replace('T', ' ').slice(0, 16) + '+0000';

let out = `# Copyright (C) ${new Date().getFullYear()} SEO World Team
# This file is distributed under the GPL-2.0-or-later license.
msgid ""
msgstr ""
"Project-Id-Version: SEO World AI ${VERSION}\\n"
"Report-Msgid-Bugs-To: https://seoworld.ai\\n"
"POT-Creation-Date: ${now}\\n"
"MIME-Version: 1.0\\n"
"Content-Type: text/plain; charset=UTF-8\\n"
"Content-Transfer-Encoding: 8bit\\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\\n"
"X-Domain: ${DOMAIN}\\n"

`;

for (const e of list) {
    for (const ref of [...e.refs].sort()) out += `#: ${ref}\n`;
    if (e.context) out += `msgctxt ${q(e.context)}\n`;
    out += `msgid ${q(e.msgid)}\n`;
    if (e.plural) {
        out += `msgid_plural ${q(e.plural)}\nmsgstr[0] ""\nmsgstr[1] ""\n`;
    } else {
        out += `msgstr ""\n`;
    }
    out += '\n';
}

fs.mkdirSync(path.dirname(OUT), { recursive: true });
fs.writeFileSync(OUT, out, 'utf8');

console.log(`✓ wrote ${path.relative(ROOT, OUT)} — ${list.length} strings from ${walk(ROOT).length} PHP files`);
