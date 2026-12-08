import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';

for (const file of ['build/frontend.js', 'build/style-frontend.css']) {
  const size = gzipSync(readFileSync(file)).length;
  if (size > 5 * 1024) throw new Error(`${file}: ${size} gzip bytes exceeds 5 KiB`);
  console.log(`${file}: ${size} gzip bytes / 5120`);
}
