import { cpSync, mkdirSync, readFileSync, rmSync, writeFileSync, mkdtempSync } from 'node:fs';
import { resolve, basename } from 'node:path';
import { spawnSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { createHash } from 'node:crypto';
import {
  checkStage,
  checkDirectoryAssets,
  checkArchive,
  checkArtworkArchive,
  artworkFiles,
} from './check-package.mjs';
import { composer } from './php-tools.mjs';

const version = JSON.parse(readFileSync('package.json', 'utf8')).version;
const stage = resolve('dist/trailup-maps');
rmSync(stage, { recursive: true, force: true });
mkdirSync(stage, { recursive: true });
for (const file of [
  'trailup-maps.php',
  'uninstall.php',
  'readme.txt',
  'LICENSE',
  'README.md',
  'composer.json',
  'composer.lock',
  'package.json',
  'package-lock.json',
  'webpack.config.cjs',
  'tsconfig.json',
  'build',
  'src',
  'includes',
  ...[
    'ARCHITECTURE',
    'DEVELOPMENT',
    'PLAYER_PROTOCOL',
    'README_PL',
    'RELEASE',
    'SECURITY',
    'VALIDATION',
  ].map((name) => `docs/${name}.md`),
  ...[
    'check-budgets.mjs',
    'check-contracts.mjs',
    'check-package.mjs',
    'i18n.mjs',
    'version.mjs',
    'package.mjs',
    'php-tools.mjs',
    'php-tools.Dockerfile',
  ].map((name) => `scripts/${name}`),
  'contracts',
  'languages',
]) {
  cpSync(file, resolve(stage, file), {
    recursive: true,
    filter: (path) =>
      !/\.(spec\.ts|spec\.tsx)$|Test\.php$|WORDPRESS_ORG_REVIEW\.md$/.test(path) &&
      !['.DS_Store', 'Thumbs.db'].includes(basename(path)),
  });
}
composer(
  ['install', '--no-dev', '--no-interaction', '--prefer-dist', '--optimize-autoloader'],
  stage,
);
checkStage(stage);
checkDirectoryAssets();
const zip = resolve(`dist/trailup-maps-${version}.zip`);
rmSync(zip, { force: true });
const result = spawnSync('zip', ['-qr', zip, 'trailup-maps'], {
  cwd: resolve('dist'),
  stdio: 'inherit',
});
if (result.status !== 0) throw new Error('ZIP packaging failed');
checkArchive(zip, stage);
const checksum = createHash('sha256').update(readFileSync(zip)).digest('hex');
writeFileSync(zip + '.sha256', `${checksum}  trailup-maps-${version}.zip\n`);
console.log(zip);

const artworkZip = resolve(`dist/trailup-maps-wordpress-org-assets-${version}.zip`);
const temporary = mkdtempSync(resolve(tmpdir(), 'trailup-wordpress-artwork-'));
try {
  const assets = resolve(temporary, 'assets');
  mkdirSync(assets);
  for (const file of artworkFiles) cpSync(resolve('.wordpress-org', file), resolve(assets, file));
  rmSync(artworkZip, { force: true });
  const archive = spawnSync('zip', ['-qr', artworkZip, 'assets'], {
    cwd: temporary,
    stdio: 'inherit',
  });
  if (archive.status !== 0) throw Error('Artwork ZIP packaging failed.');
  const digest = createHash('sha256').update(readFileSync(artworkZip)).digest('hex');
  writeFileSync(
    artworkZip + '.sha256',
    `${digest}  trailup-maps-wordpress-org-assets-${version}.zip\n`,
  );
  checkArtworkArchive(artworkZip);
  console.log(artworkZip);
} finally {
  rmSync(temporary, { recursive: true, force: true });
}
