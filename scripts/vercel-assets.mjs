import { cpSync, mkdirSync } from 'node:fs';

mkdirSync('public', { recursive: true });
for (const path of ['assets', 'robots.txt', 'logo.png', 'pulcsi.jpg']) {
  cpSync(path, `public/${path}`, { recursive: true });
}
