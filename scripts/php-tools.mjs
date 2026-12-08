import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { mkdirSync, readFileSync } from 'node:fs';
import { createHash } from 'node:crypto';

const root = fileURLToPath(new URL('../', import.meta.url));

function toolsImage() {
  const dockerfile = `${root}/scripts/php-tools.Dockerfile`;
  const digest = createHash('sha256').update(readFileSync(dockerfile)).digest('hex').slice(0, 16);
  const image = `trailup-wordpress-tools:${digest}`;
  const cached = spawnSync('docker', ['image', 'inspect', image], { stdio: 'ignore' });
  if (cached.error) throw cached.error;
  if (cached.status !== 0) {
    const built = spawnSync(
      'docker',
      ['build', '--file', dockerfile, '--tag', image, `${root}/scripts`],
      { stdio: 'inherit' },
    );
    if (built.error) throw built.error;
    if (built.status !== 0) throw new Error('Cannot build the PHP tools image.');
  }
  return image;
}

export function composer(args, cwd = root) {
  mkdirSync(`${root}/.cache/composer`, { recursive: true });
  const result = spawnSync(
    'docker',
    [
      'run',
      '--rm',
      '--volume',
      `${cwd}:/app`,
      '--workdir',
      '/app',
      '--volume',
      `${root}/.cache/composer:/tmp/composer-cache`,
      '--env',
      'COMPOSER_CACHE_DIR=/tmp/composer-cache',
      '--env',
      `COMPOSER_ROOT_VERSION=${JSON.parse(readFileSync(`${root}/package.json`, 'utf8')).version}`,
      '--env',
      'COMPOSER_AUTH',
      '--env',
      'COMPOSER_ALLOW_SUPERUSER=1',
      toolsImage(),
      'composer',
      ...args,
    ],
    { stdio: 'inherit' },
  );
  if (result.error) throw result.error;
  if (result.status !== 0 && !(args[0] === 'format' && result.status === 1)) {
    throw new Error(`Composer failed (${result.status})`);
  }
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  switch (process.argv[2]) {
    case 'install':
      composer(['install', '--no-interaction', '--prefer-dist']);
      break;
    case 'check':
      composer(['check']);
      break;
    case 'format':
      composer(['format']);
      break;
    case 'integration': {
      const result = spawnSync(
        `${root}/node_modules/.bin/wp-env`,
        [
          'run',
          'cli',
          'wp',
          'eval-file',
          '/var/www/html/wp-content/plugins/trailup-wordpress/tests/integration/smoke.php',
        ],
        { cwd: root, stdio: 'inherit' },
      );
      if (result.status !== 0) process.exitCode = result.status || 1;
      break;
    }
    default:
      throw new Error('Expected install, check, format or integration');
  }
}
