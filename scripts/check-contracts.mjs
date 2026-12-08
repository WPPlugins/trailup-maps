import { readFile, readdir, mkdir, rm, writeFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { resolve } from 'node:path';
import { spawnSync } from 'node:child_process';
import { generate } from 'openapi-typescript-codegen';

const snapshot = await readFile('contracts/trailup-wordpress-v1.json', 'utf8');
const source = JSON.parse(await readFile('contracts/source.json', 'utf8'));
if (createHash('sha256').update(snapshot).digest('hex') !== source.snapshotSha256)
  throw new Error('Integration snapshot checksum mismatch. Import a fresh generated export.');
const spec = JSON.parse(snapshot);
const allowedPaths = new Set([
  '/api/v1/publishers/catalog',
  '/api/v1/publishers/catalog/maps',
  '/api/v1/embeds/catalog/resolve',
  '/api/v1/embeds/catalog/{routeId}',
  '/api/v1/embeds/catalog/{routeId}/geometry',
  '/api/v1/embeds/catalog/{routeId}/preview',
  '/api/v1/publishers/planner-sessions',
  '/api/v1/publishers/planner-sessions/{id}',
  '/api/v1/publishers/collections',
  '/api/v1/publishers/collections/{id}',
  '/api/v1/publishers/collections/{id}/preview',
  '/api/v1/publishers/collections/{id}/publish',
  '/api/v1/embeds/collection/{id}',
  '/api/v1/embeds/collection/{id}/geometry',
  '/api/v1/embeds/collection/{id}/preview',
  '/api/v1/embeds/collection/{id}/items/{itemId}/geometry',
  '/api/v1/oembed',
  '/api/v1/publishers/auth/device',
  '/api/v1/publishers/auth/token',
  '/api/v1/publishers/auth/status',
  '/api/v1/publishers/auth/revoke',
  '/api/v1/publishers/routes/imports',
  '/api/v1/publishers/routes/imports/{id}',
  '/api/v1/publishers/library',
  '/api/v1/publishers/submissions',
  '/api/v1/publishers/reports',
  '/api/v1/publishers/maps/{id}',
  '/api/v1/publishers/maps/{id}/preview',
  '/api/v1/publishers/maps/{id}/publish',
  '/api/v1/publishers/maps/{id}/disable',
  '/api/v1/embeds/publisher/{id}',
  '/api/v1/embeds/publisher/{id}/gpx',
  '/api/v1/embeds/publisher/{id}/geometry',
  '/api/v1/embeds/publisher/{id}/preview',
]);
if (Object.keys(spec.paths).some((path) => !allowedPaths.has(path)))
  throw new Error('Unexpected API surface in plugin snapshot.');
const target = process.argv.includes('--write')
  ? 'src/api/generated'
  : '.cache/contracts-generated';
await rm(target, { recursive: true, force: true });
await mkdir(target, { recursive: true });
await generate({
  input: resolve('contracts/trailup-wordpress-v1.json'),
  output: resolve(target),
  useUnionTypes: true,
  exportCore: false,
  exportServices: false,
  exportModels: true,
  exportSchemas: false,
});
await mkdir('.cache', { recursive: true });
await writeFile('.cache/contracts.prettierignore', '');
const formatted = spawnSync(
  process.execPath,
  [
    'node_modules/prettier/bin/prettier.cjs',
    '--ignore-path',
    '.cache/contracts.prettierignore',
    '--write',
    target,
  ],
  { stdio: 'ignore' },
);
if (formatted.status !== 0) throw new Error('Cannot format generated integration types.');
async function files(directory, prefix = '') {
  const result = {};
  for (const entry of await readdir(directory, { withFileTypes: true })) {
    const path = `${prefix}${entry.name}`;
    if (entry.isDirectory())
      Object.assign(result, await files(`${directory}/${entry.name}`, `${path}/`));
    else result[path] = await readFile(`${directory}/${entry.name}`, 'utf8');
  }
  return result;
}
if (!process.argv.includes('--write')) {
  const generated = await files(target),
    committed = await files('src/api/generated');
  if (
    JSON.stringify(Object.entries(generated).sort()) !==
    JSON.stringify(Object.entries(committed).sort())
  )
    throw new Error('Generated integration types drifted. Run npm run contracts:generate.');
}
console.log('WordPress integration contract verified.');
