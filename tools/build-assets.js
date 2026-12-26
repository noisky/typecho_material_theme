#!/usr/bin/env node
/**
 * Material 主题静态资源构建脚本（零外部依赖）
 *
 * 用法：node tools/build-assets.js
 * 功能：
 *   1. 压缩 css/customs.css -> css/customs.min.css
 *   2. 压缩 js/custom.js -> js/custom.min.js
 *   3. 压缩 js/jquery.headindex.js -> js/jquery.headindex.min.js，并同步更新 js/merge.min.js
 */
'use strict';

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const themeDir = path.resolve(__dirname, '..');

function minifyCss(css) {
    let out = '';
    let i = 0;
    const len = css.length;
    let inString = null;

    while (i < len) {
        const ch = css[i];
        const next = css[i + 1];

        if (inString) {
            out += ch;
            if (ch === '\\' && i + 1 < len) {
                out += next;
                i += 2;
                continue;
            }
            if (ch === inString) {
                inString = null;
            }
            i++;
            continue;
        }

        if (ch === '"' || ch === "'") {
            inString = ch;
            out += ch;
            i++;
            continue;
        }

        if (ch === '/' && next === '*') {
            i += 2;
            while (i < len && !(css[i] === '*' && css[i + 1] === '/')) {
                i++;
            }
            i += 2;
            continue;
        }

        out += ch;
        i++;
    }

    const strings = [];
    out = out.replace(/(["'])(?:\\.|(?!\1)[^\\])*\1/g, (match) => {
        const idx = strings.push(match) - 1;
        return `__STR_${idx}__`;
    });

    const calcs = [];
    out = out.replace(/calc\([^()]*(?:\([^()]*\)[^()]*)*\)/g, (match) => {
        const cleaned = match
            .replace(/\s+/g, ' ')
            .replace(/\(\s+/g, '(')
            .replace(/\s+\)/g, ')');
        const idx = calcs.push(cleaned) - 1;
        return `__CALC_${idx}__`;
    });

    out = out
        .replace(/\s+/g, ' ')
        .replace(/\s*([{};,>~])\s*/g, '$1')
        .replace(/:\s+/g, ':')
        .replace(/;}/g, '}')
        .replace(/__CALC_(\d+)__/g, (_, idx) => calcs[Number(idx)])
        .replace(/__STR_(\d+)__/g, (_, idx) => strings[Number(idx)])
        .trim();

    return out;
}

function minifyJs(code) {
    const len = code.length;
    let i = 0;
    let out = '';
    let prevNonSpace = '';
    let prevIdent = '';

    const regexAllowedAfter = new Set([
        '', '(', ',', '=', ':', '[', '!', '&', '|', '?', '{', '}', ';', '\n', '+', '-', '*', '/', '%', '<', '>', '^', '~'
    ]);
    const regexAllowedKeywords = new Set([
        'return', 'case', 'throw', 'in', 'instanceof', 'typeof', 'void', 'delete', 'new', 'do', 'else', 'yield'
    ]);

    function canStartRegex() {
        return regexAllowedAfter.has(prevNonSpace) || regexAllowedKeywords.has(prevIdent);
    }

    while (i < len) {
        const ch = code[i];
        const next = code[i + 1];

        if (ch === '/' && next === '/') {
            i += 2;
            while (i < len && code[i] !== '\n') i++;
            continue;
        }
        if (ch === '/' && next === '*') {
            i += 2;
            while (i < len && !(code[i] === '*' && code[i + 1] === '/')) i++;
            i += 2;
            continue;
        }
        if (ch === '"' || ch === "'") {
            const quote = ch;
            out += ch;
            i++;
            while (i < len) {
                const c = code[i];
                out += c;
                if (c === '\\' && i + 1 < len) {
                    out += code[i + 1];
                    i += 2;
                    continue;
                }
                i++;
                if (c === quote) break;
            }
            prevNonSpace = quote;
            prevIdent = '';
            continue;
        }
        if (ch === '/' && next !== '/' && next !== '*' && canStartRegex()) {
            out += ch;
            i++;
            let inClass = false;
            while (i < len) {
                const c = code[i];
                out += c;
                if (c === '\\' && i + 1 < len) {
                    out += code[i + 1];
                    i += 2;
                    continue;
                }
                if (c === '[') inClass = true;
                else if (c === ']') inClass = false;
                i++;
                if (c === '/' && !inClass) break;
            }
            while (i < len && /[a-zA-Z]/.test(code[i])) {
                out += code[i++];
            }
            prevNonSpace = '/';
            prevIdent = '';
            continue;
        }
        if (/[a-zA-Z_$]/.test(ch)) {
            let ident = '';
            while (i < len && /[a-zA-Z0-9_$]/.test(code[i])) {
                ident += code[i++];
            }
            out += ident;
            prevNonSpace = ident[ident.length - 1];
            prevIdent = ident;
            continue;
        }
        if (ch === '\r') {
            i++;
            continue;
        }
        if (ch === '\n') {
            i++;
            while (i < len && /[\s\r\n]/.test(code[i])) i++;
            if (out.length > 0 && out[out.length - 1] !== '\n') {
                out += '\n';
                prevNonSpace = '\n';
                prevIdent = '';
            }
            continue;
        }
        if (ch === ' ' || ch === '\t') {
            while (i < len && (code[i] === ' ' || code[i] === '\t')) i++;
            const ahead = code[i] || '';
            const last = out[out.length - 1] || '';
            if (last && last !== '\n' && ahead && ahead !== '\n' && ahead !== '\r') {
                const needSpace =
                    (/[a-zA-Z0-9_$]/.test(last) && /[a-zA-Z0-9_$]/.test(ahead)) ||
                    (last === '+' && ahead === '+') ||
                    (last === '-' && ahead === '-') ||
                    (last === '/' && (ahead === '/' || ahead === '*'));
                if (needSpace) {
                    out += ' ';
                }
            }
            continue;
        }

        out += ch;
        prevNonSpace = ch;
        prevIdent = '';
        i++;
    }

    const lines = out.split('\n').map((line) => line.trim()).filter(Boolean);
    let merged = '';
    for (let k = 0; k < lines.length; k++) {
        const line = lines[k];
        if (!merged) {
            merged = line;
            continue;
        }
        const lastChar = merged[merged.length - 1];
        const firstChar = line[0];
        if (
            lastChar === ';' || lastChar === '{' || lastChar === ',' ||
            lastChar === '(' || lastChar === '[' || lastChar === '?' || lastChar === ':' ||
            (lastChar === '}' && (firstChar === ';' || firstChar === ')' || firstChar === ',' || firstChar === '}' || firstChar === '.'))
        ) {
            merged += line;
        } else {
            merged += '\n' + line;
        }
    }

    return merged.trim();
}

// 1. 压缩 CSS
const cssSrc = path.join(themeDir, 'css/customs.css');
const cssDst = path.join(themeDir, 'css/customs.min.css');
const cssRaw = fs.readFileSync(cssSrc, 'utf8');
const cssMin = minifyCss(cssRaw);
const openBraces = (cssMin.match(/\{/g) || []).length;
const closeBraces = (cssMin.match(/\}/g) || []).length;
if (openBraces !== closeBraces) {
    throw new Error(`CSS brace mismatch in css/customs.min.css: ${openBraces} vs ${closeBraces}`);
}
fs.writeFileSync(cssDst, cssMin, 'utf8');
console.log(`css/customs.min.css: ${cssRaw.length} -> ${cssMin.length} bytes (braces: ${openBraces})`);

// 2. 压缩 JS 并校验语法
for (const [src, dst] of [
    ['js/custom.js', 'js/custom.min.js'],
    ['js/jquery.headindex.js', 'js/jquery.headindex.min.js']
]) {
    const raw = fs.readFileSync(path.join(themeDir, src), 'utf8');
    new vm.Script(raw, { filename: src });
    const min = minifyJs(raw);
    new vm.Script(min, { filename: dst });
    fs.writeFileSync(path.join(themeDir, dst), min, 'utf8');
    console.log(`${dst}: ${raw.length} -> ${min.length} bytes (syntax OK)`);
}

// 3. 同步更新 js/merge.min.js 中的 jquery.headindex.js 区段
const mergePath = path.join(themeDir, 'js/merge.min.js');
const mergeRaw = fs.readFileSync(mergePath, 'utf8');
const headIndexMin = fs.readFileSync(path.join(themeDir, 'js/jquery.headindex.min.js'), 'utf8');
const marker = '/*! jquery.headindex.js */';
const nextMarker = '/*! 打字特效 */';
const startIdx = mergeRaw.indexOf(marker);
const endIdx = mergeRaw.indexOf(nextMarker);
if (startIdx === -1 || endIdx === -1 || endIdx <= startIdx) {
    throw new Error('Could not locate jquery.headindex.js section in js/merge.min.js');
}
const updatedMerge =
    mergeRaw.slice(0, startIdx + marker.length) +
    '\n' +
    headIndexMin +
    '\n' +
    mergeRaw.slice(endIdx);
new vm.Script(updatedMerge, { filename: 'js/merge.min.js' });
fs.writeFileSync(mergePath, updatedMerge, 'utf8');
console.log(`js/merge.min.js: ${mergeRaw.length} -> ${updatedMerge.length} bytes (syntax OK)`);
