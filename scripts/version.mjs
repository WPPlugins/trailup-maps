import { existsSync, readFileSync, writeFileSync } from 'node:fs';
const version = JSON.parse(readFileSync('package.json', 'utf8')).version;
if (!/^\d+\.\d+\.\d+$/.test(version)) throw Error('Expected a stable numeric plugin version.');
const write = process.argv.includes('--write');
const edits = [
  ['trailup-maps.php', /Version: \d+\.\d+\.\d+/, `Version: ${version}`],
  [
    'trailup-maps.php',
    /TRAILUP_MAPS_VERSION', '\d+\.\d+\.\d+'/,
    `TRAILUP_MAPS_VERSION', '${version}'`,
  ],
  ['readme.txt', /^Stable tag: .+$/m, `Stable tag: ${version}`],
  ['docs/README_PL.md', /^Wersja: \*\*\d+\.\d+\.\d+\*\*/m, `Wersja: **${version}**`],
  [
    'README.md',
    /Install `dist\/trailup-maps-\d+\.\d+\.\d+\.zip`/,
    `Install \`dist/trailup-maps-${version}.zip\``,
  ],
  ['README.md', /Installable package \*\*\d+\.\d+\.\d+\*\*/, `Installable package **${version}**`],
];
if (existsSync('tests/phpstan-bootstrap.php'))
  edits.push([
    'tests/phpstan-bootstrap.php',
    /TRAILUP_MAPS_VERSION', '\d+\.\d+\.\d+'/,
    `TRAILUP_MAPS_VERSION', '${version}'`,
  ]);
for (const [file, pattern, value] of edits) {
  const source = readFileSync(file, 'utf8');
  if (!pattern.test(source)) throw Error('Missing version field: ' + file);
  const next = source.replace(pattern, value);
  if (source !== next && !write) throw Error('Version drift: ' + file);
  if (write) writeFileSync(file, next);
}
for (const file of ['src/blocks/route-map/block.json', 'src/blocks/route-collection/block.json']) {
  const data = JSON.parse(readFileSync(file, 'utf8'));
  if (data.version !== version && !write) throw Error('Version drift: ' + file);
  if (write) {
    data.version = version;
    writeFileSync(file, JSON.stringify(data, null, 2) + '\n');
  }
}
const lock = JSON.parse(readFileSync('package-lock.json', 'utf8'));
if (lock.version !== version || lock.packages[''].version !== version)
  throw Error('Version drift: package-lock.json');
const readme = readFileSync('readme.txt', 'utf8');
const changes = readme.split('== Changelog ==')[1];
const releases = [...(changes ?? '').matchAll(/^= (\d+\.\d+\.\d+) =$/gm)].map((match) => match[1]);
if (releases[0] !== version || new Set(releases).size !== releases.length)
  throw Error('Missing current or duplicate changelog release.');
console.log('Release metadata synchronized: ' + version);
