// Copies Bootstrap Icons (npm package) into public/vendor/bootstrap-icons so the
// site and admin serve the icon font locally (no CDN). Run after updating the
// package:  npm run icons:publish   — the copied files are committed to git, so
// the Docker image / server don't need Node.
import { cpSync, mkdirSync, readFileSync, writeFileSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const src = join(root, 'node_modules', 'bootstrap-icons', 'font');
const dest = join(root, 'public', 'vendor', 'bootstrap-icons');
const pkg = JSON.parse(readFileSync(join(root, 'node_modules', 'bootstrap-icons', 'package.json'), 'utf8'));

rmSync(dest, { recursive: true, force: true });
mkdirSync(join(dest, 'fonts'), { recursive: true });
cpSync(join(src, 'bootstrap-icons.min.css'), join(dest, 'bootstrap-icons.min.css'));
cpSync(join(src, 'fonts'), join(dest, 'fonts'), { recursive: true });

// Icon names only (the picker's searchable catalog), sorted.
const names = Object.keys(JSON.parse(readFileSync(join(src, 'bootstrap-icons.json'), 'utf8'))).sort();
writeFileSync(join(dest, 'icons.json'), JSON.stringify({ version: pkg.version, icons: names }));
cpSync(join(root, 'node_modules', 'bootstrap-icons', 'LICENSE'), join(dest, 'LICENSE'));

console.log(`bootstrap-icons ${pkg.version}: ${names.length} ícones publicados em public/vendor/bootstrap-icons`);
