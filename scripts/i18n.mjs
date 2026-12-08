import { readdir, readFile, writeFile, mkdir, rm } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { parse } from '@babel/parser';
import gettext from 'gettext-parser';

const pluginVersion = JSON.parse(await readFile('package.json', 'utf8')).version;
const entries = new Map();
const compareText = (left, right) => {
  if (left === right) return 0;
  return left < right ? -1 : 1;
};
function add(message, path, line = 1) {
  if (!message) return;
  const refs = entries.get(message) ?? new Set();
  refs.add(`${path}:${line}`);
  entries.set(message, refs);
}
async function files(directory) {
  const found = [];
  for (const entry of await readdir(directory, { withFileTypes: true })) {
    const path = directory + '/' + entry.name;
    if (entry.isDirectory()) found.push(...(await files(path)));
    else found.push(path);
  }
  return found;
}
function walk(node, visit) {
  if (!node || typeof node !== 'object') return;
  if (Array.isArray(node)) {
    for (const child of node) walk(child, visit);
    return;
  }
  visit(node);
  for (const [key, child] of Object.entries(node))
    if (!['loc', 'start', 'end', 'comments', 'tokens'].includes(key)) walk(child, visit);
}
for (const path of [...(await files('includes')), 'trailup-maps.php', 'uninstall.php']) {
  if (!path.endsWith('.php')) continue;
  const source = await readFile(path, 'utf8');
  const pattern =
    /\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\s*\(\s*'((?:\\.|[^'\\])*)'\s*,\s*'trailup-maps'\s*\)/g;
  for (const match of source.matchAll(pattern))
    add(
      match[1].replace(/\\([\\'])/g, '$1'),
      path,
      source.slice(0, match.index).split('\n').length,
    );
}
for (const path of await files('src')) {
  if (path.includes('/generated/') || /\.spec\.tsx?$|\.d\.ts$/.test(path)) continue;
  if (/\.tsx?$/.test(path)) {
    const source = await readFile(path, 'utf8');
    walk(parse(source, { sourceType: 'module', plugins: ['typescript', 'jsx'] }), (node) => {
      if (
        node.type !== 'CallExpression' ||
        node.callee?.type !== 'Identifier' ||
        node.callee.name !== '__'
      )
        return;
      if (
        node.arguments[0]?.type !== 'StringLiteral' ||
        node.arguments[1]?.value !== 'trailup-maps'
      )
        throw Error('Use a literal gettext source/domain: ' + path);
      add(node.arguments[0].value, path, node.loc.start.line);
    });
  } else if (path.endsWith('/block.json')) {
    const metadata = JSON.parse(await readFile(path, 'utf8'));
    for (const value of [metadata.title, metadata.description, ...(metadata.keywords ?? [])])
      add(value, path);
  }
}
const plugin = await readFile('trailup-maps.php', 'utf8');
for (const field of ['Plugin Name', 'Description'])
  add(new RegExp('\\* ' + field + ': (.*)').exec(plugin)?.[1], 'trailup-maps.php');
const messages = [...entries.keys()].sort(compareText);
const headers = {
  'project-id-version': `TrailUp Maps ${pluginVersion}`,
  'mime-version': '1.0',
  'content-type': 'text/plain; charset=UTF-8',
  'content-transfer-encoding': '8bit',
  'x-generator': 'TrailUp gettext source extractor',
};
function catalog(locale, dictionary) {
  return {
    charset: 'utf-8',
    headers: {
      ...headers,
      language: locale,
      'plural-forms':
        locale === 'pl_PL'
          ? 'nplurals=3; plural=(n==1 ? 0 : n%10>=2 && n%10<=4 && (n%100<12 || n%100>14) ? 1 : 2);'
          : 'nplurals=2; plural=(n != 1);',
    },
    translations: {
      '': Object.fromEntries(
        messages.map((message) => [
          message,
          {
            msgid: message,
            msgstr: [dictionary[message] ?? ''],
            comments: { reference: [...entries.get(message)].sort(compareText).join('\n') },
          },
        ]),
      ),
    },
  };
}
await mkdir('languages', { recursive: true });
await writeFile('languages/trailup-maps.pot', gettext.po.compile(catalog('', {}), { sort: true }));
const polish = JSON.parse(await readFile('languages/pl_PL.json', 'utf8').catch(() => '{}'));
const missing = messages.filter((message) => !polish[message]);
if (process.argv.includes('--extract')) {
  await mkdir('.cache', { recursive: true });
  await writeFile(
    '.cache/i18n-missing.json',
    JSON.stringify(Object.fromEntries(missing.map((message) => [message, ''])), null, 2) + '\n',
  );
  console.log(
    messages.length + ' strings extracted; ' + missing.length + ' need Polish translation.',
  );
} else {
  if (missing.length) throw Error('Missing Polish translations: ' + missing.join('\n'));
  // English is the source language; remove redundant payloads from older builds.
  for (const name of await readdir('languages')) {
    if (/^trailup-maps-en_US(?:\.po|\.mo|-[a-f0-9]{32}\.json)$/.test(name))
      await rm(`languages/${name}`);
  }
  for (const [locale, dictionary] of [['pl_PL', polish]]) {
    const data = catalog(locale, dictionary);
    await writeFile(
      `languages/trailup-maps-${locale}.po`,
      gettext.po.compile(data, { sort: true }),
    );
    await writeFile(`languages/trailup-maps-${locale}.mo`, gettext.mo.compile(data));
    const json = JSON.stringify({
      translation_revision_date: '2026-11-19 00:00+0000',
      generator: 'TrailUp gettext',
      domain: 'messages',
      locale_data: {
        messages: {
          '': { domain: 'messages', lang: locale, 'plural-forms': data.headers['plural-forms'] },
          ...Object.fromEntries(messages.map((message) => [message, [dictionary[message]]])),
        },
      },
    });
    for (const script of ['build/admin.js', 'build/blocks/route-map/index.js']) {
      const digest = createHash('md5').update(script).digest('hex'); // NOSONAR WordPress requires MD5 of the relative script path for translation filenames; this never authenticates data or credentials.
      await writeFile(`languages/trailup-maps-${locale}-${digest}.json`, json + '\n');
    }
  }
  console.log(
    `English source and Polish gettext catalogs complete: ${messages.length} strings, PHP MO and WordPress script JSON.`,
  );
}
