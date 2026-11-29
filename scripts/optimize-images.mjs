// Runs after `astro build`. Shrinks large photos uploaded through the editor
// so the live site stays fast, without changing their file names or paths.
import { readdir, stat, rename } from 'node:fs/promises';
import path from 'node:path';
import sharp from 'sharp';

const dir = path.resolve('dist/images/uploads');
const MAX_WIDTH = 1800;

let files = [];
try { files = await readdir(dir); } catch { process.exit(0); }

for (const name of files) {
  const ext = path.extname(name).toLowerCase();
  if (!['.jpg', '.jpeg', '.png', '.webp'].includes(ext)) continue;
  const file = path.join(dir, name);
  const before = (await stat(file)).size;
  const img = sharp(file).rotate();
  const { width } = await img.metadata();
  if (before < 400_000 && (!width || width <= MAX_WIDTH)) continue;
  const tmp = file + '.tmp';
  let pipe = img.resize({ width: MAX_WIDTH, withoutEnlargement: true });
  pipe = ext === '.png' ? pipe.png({ compressionLevel: 9 }) : ext === '.webp' ? pipe.webp({ quality: 80 }) : pipe.jpeg({ quality: 80, mozjpeg: true });
  await pipe.toFile(tmp);
  await rename(tmp, file);
  const after = (await stat(file)).size;
  console.log(`optimized ${name}: ${Math.round(before / 1024)} KB -> ${Math.round(after / 1024)} KB`);
}
