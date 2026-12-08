import { readFileSync, readdirSync, statSync } from 'node:fs';
import { resolve, relative } from 'node:path';
import { createHash } from 'node:crypto';
import { spawnSync } from 'node:child_process';

export const artworkFiles = [
  'banner-772x250.png',
  'banner-1544x500.png',
  'banner-772x250-pl.png',
  'banner-1544x500-pl.png',
  'icon-128x128.png',
  'icon-256x256.png',
  'screenshot-1.png',
  'screenshot-2.png',
  'screenshot-3.png',
];

export function checkStage(stage, root = process.cwd()) {
  const version = JSON.parse(readFileSync(resolve(root, 'package.json'), 'utf8')).version;
  const required = [
    'trailup-maps.php',
    'uninstall.php',
    'readme.txt',
    'LICENSE',
    'vendor/autoload.php',
    'build/frontend.js',
    'build/frontend.asset.php',
    'build/style-frontend.css',
    'build/admin.js',
    'build/blocks/route-map/block.json',
    'build/blocks/route-collection/block.json',
    'src/frontend/loader.ts',
    'scripts/version.mjs',
    'includes/Plugin.php',
    'docs/DEVELOPMENT.md',
  ];
  for (const file of required)
    if (!statSync(resolve(stage, file)).isFile()) throw Error(`Missing packaged file: ${file}`);
  const files = (directory) =>
    readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
      const path = resolve(directory, entry.name);
      return entry.isDirectory() ? files(path) : [path];
    });
  const packaged = files(stage);
  for (const path of packaged) {
    const name = relative(stage, path).replaceAll('\\', '/');
    if (
      /(^|\/)(?:node_modules|tests|history|performance|\.git|\.cache|\.wordpress-org)(\/|$)|(^|\/)(?:\.env(?:\..*)?|auth\.json|\.DS_Store)$|\.(?:spec\.tsx?|pem|key|p12|pfx)$|Test\.php$/.test(
        name,
      )
    )
      throw Error(`Development or private file in ZIP: ${name}`);
    if (/^languages\/trailup-maps-en_US(?:\.po|\.mo|-[a-f0-9]{32}\.json)$/.test(name))
      throw Error(`Redundant English source-language translation in ZIP: ${name}`);
    if (!name.startsWith('vendor/')) {
      const source = resolve(root, name);
      if (!readFileSync(path).equals(readFileSync(source)))
        throw Error(`Packaged file differs from release source: ${name}`);
    }
  }
  const header = readFileSync(resolve(stage, 'trailup-maps.php'), 'utf8');
  const readme = readFileSync(resolve(stage, 'readme.txt'), 'utf8');
  const pluginUri = header.match(/Plugin URI:\s*(.+)/)?.[1]?.trim();
  const authorUri = header.match(/Author URI:\s*(.+)/)?.[1]?.trim();
  if (pluginUri && authorUri && pluginUri === authorUri)
    throw Error(
      'Plugin URI and Author URI must differ; omit the optional plugin URI when no dedicated page exists.',
    );
  if (
    !header.includes(`Version: ${version}`) ||
    !header.includes(`TRAILUP_MAPS_VERSION', '${version}'`) ||
    !readme.includes(`Stable tag: ${version}`)
  )
    throw Error('Release version mismatch.');
  const installed = JSON.parse(
    readFileSync(resolve(stage, 'vendor/composer/installed.json'), 'utf8'),
  );
  const productionNames = installed.packages.map((item) => item.name);
  if (productionNames.some((name) => /phpunit|phpstan|phpcodesniffer|wpcs/.test(name)))
    throw Error('Development Composer dependencies in ZIP.');
  if (installed['dev'] !== false) throw Error('Composer autoloader was not built with --no-dev.');
  const wpAssets = readFileSync(resolve(stage, 'build/admin.asset.php'), 'utf8');
  if (!wpAssets.includes('wp-element') || !wpAssets.includes('wp-components'))
    throw Error('WordPress frontend libraries were not externalized.');
  console.log(
    `Package contents verified: ${version}, ${packaged.length} files, production Composer autoloader.`,
  );
}

export function checkDirectoryAssets(root = process.cwd()) {
  const directory = resolve(root, '.wordpress-org');
  for (const [name, width, height, maximum] of [
    ['banner-772x250.png', 772, 250, 4 * 1024 * 1024],
    ['banner-1544x500.png', 1544, 500, 4 * 1024 * 1024],
    ['banner-772x250-pl.png', 772, 250, 4 * 1024 * 1024],
    ['banner-1544x500-pl.png', 1544, 500, 4 * 1024 * 1024],
    ['icon-128x128.png', 128, 128, 1024 * 1024],
    ['icon-256x256.png', 256, 256, 1024 * 1024],
  ]) {
    const png = readFileSync(resolve(directory, name));
    if (
      png.toString('hex', 0, 8) !== '89504e470d0a1a0a' ||
      png.readUInt32BE(16) !== width ||
      png.readUInt32BE(20) !== height ||
      png.length > maximum
    )
      throw Error(`Invalid WordPress.org artwork: ${name}`);
  }
  for (let i = 1; i <= 3; i += 1) {
    const png = readFileSync(resolve(directory, `screenshot-${i}.png`));
    if (png.length > 10 * 1024 * 1024 || png.toString('hex', 0, 8) !== '89504e470d0a1a0a')
      throw Error(`Invalid screenshot ${i}`);
  }
  const readme = readFileSync(resolve(root, 'readme.txt'), 'utf8');
  const captions =
    readme
      .split('== Screenshots ==')[1]
      ?.split('== Changelog ==')[0]
      ?.match(/^\d+\. .+/gm) ?? [];
  if (captions.length !== artworkFiles.filter((name) => name.startsWith('screenshot-')).length)
    throw Error('Readme screenshot captions and directory artwork do not match.');
  console.log('WordPress.org artwork dimensions, screenshot count and file budgets verified.');
}

export function checkArchive(zip, stage) {
  const result = spawnSync('unzip', ['-Z1', zip], { encoding: 'utf8' });
  if (result.status !== 0) throw Error('Cannot read the final ZIP.');
  const entries = result.stdout
    .trim()
    .split('\n')
    .filter((entry) => !entry.endsWith('/'));
  const walk = (directory) =>
    readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
      const path = resolve(directory, entry.name);
      return entry.isDirectory() ? walk(path) : [relative(stage, path).replaceAll('\\', '/')];
    });
  const staged = walk(stage)
    .map((entry) => 'trailup-maps/' + entry)
    .sort();
  if (JSON.stringify(entries.toSorted()) !== JSON.stringify(staged))
    throw Error('ZIP contents differ from the staged release.');
  for (const entry of entries) {
    if (!entry.startsWith('trailup-maps/') || entry.includes('../'))
      throw Error('Unsafe ZIP path.');
    const data = spawnSync('unzip', ['-p', zip, entry], { maxBuffer: 16 * 1024 * 1024 });
    if (
      data.status !== 0 ||
      !data.stdout.equals(readFileSync(resolve(stage, entry.slice('trailup-maps/'.length))))
    )
      throw Error('ZIP bytes differ from the staged release: ' + entry);
  }
  console.log(`ZIP payload verified byte-for-byte: ${entries.length} files.`);
}

export function checkArtworkArchive(zip, root = process.cwd()) {
  const result = spawnSync('unzip', ['-Z1', zip], { encoding: 'utf8' });
  if (result.status !== 0) throw Error('Cannot read directory artwork ZIP.');
  const entries = result.stdout
    .trim()
    .split('\n')
    .filter((entry) => !entry.endsWith('/'))
    .toSorted();
  const expected = artworkFiles.map((name) => 'assets/' + name).toSorted();
  if (JSON.stringify(entries) !== JSON.stringify(expected))
    throw Error('Unexpected directory artwork payload.');
  for (const name of artworkFiles) {
    const data = spawnSync('unzip', ['-p', zip, 'assets/' + name], { maxBuffer: 16 * 1024 * 1024 });
    if (
      data.status !== 0 ||
      !data.stdout.equals(readFileSync(resolve(root, '.wordpress-org', name)))
    )
      throw Error('Artwork bytes differ: ' + name);
  }
  const digest = createHash('sha256').update(readFileSync(zip)).digest('hex');
  if (readFileSync(zip + '.sha256', 'utf8').split(/\s/)[0] !== digest)
    throw Error('Artwork ZIP SHA-256 mismatch.');
  console.log(
    `Directory artwork archive verified: ${artworkFiles.length} source-matching PNG files.`,
  );
}

if (process.argv[1] && resolve(process.argv[1]) === resolve('scripts/check-package.mjs')) {
  const version = JSON.parse(readFileSync('package.json', 'utf8')).version;
  const zip = resolve(`dist/trailup-maps-${version}.zip`);
  checkStage(resolve('dist/trailup-maps'));
  checkDirectoryAssets();
  const entries = spawnSync('unzip', ['-Z1', zip], { encoding: 'utf8' });
  if (
    entries.status !== 0 ||
    entries.stdout
      .trim()
      .split('\n')
      .some((entry) => !entry.startsWith('trailup-maps/') || entry.includes('../'))
  )
    throw Error('Unexpected ZIP root or unsafe ZIP path.');
  checkArchive(zip, resolve('dist/trailup-maps'));
  const checksum = createHash('sha256').update(readFileSync(zip)).digest('hex');
  if (readFileSync(zip + '.sha256', 'utf8').split(/\s/)[0] !== checksum)
    throw Error('ZIP SHA-256 mismatch.');
  checkArtworkArchive(resolve(`dist/trailup-maps-wordpress-org-assets-${version}.zip`));
  console.log('Final archive root and SHA-256 verified.');
}
