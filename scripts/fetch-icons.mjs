// Downloads Bootstrap Icons straight from the jsDelivr mirror of the npm package
// into public/vendor/bootstrap-icons — for networks where registry.npmjs.org is
// blocked. Produces exactly what scripts/publish-icons.mjs does.
//   npm run icons:fetch            (version below)
//   node scripts/fetch-icons.mjs 1.11.3
import { mkdirSync, writeFileSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const version = process.argv[2] || '1.11.3';
const base = `https://cdn.jsdelivr.net/npm/bootstrap-icons@${version}`;
const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const dest = join(root, 'public', 'vendor', 'bootstrap-icons');

async function get(path, binary = false) {
    const res = await fetch(`${base}/${path}`);
    if (!res.ok) throw new Error(`${res.status} ao baixar ${base}/${path}`);
    return binary ? Buffer.from(await res.arrayBuffer()) : res.text();
}

// Download everything first, so a network failure never leaves a half-written folder.
const [css, woff2, woff, json, license] = await Promise.all([
    get('font/bootstrap-icons.min.css'),
    get('font/fonts/bootstrap-icons.woff2', true),
    get('font/fonts/bootstrap-icons.woff', true),
    get('font/bootstrap-icons.json'),
    get('LICENSE'),
]);

const names = Object.keys(JSON.parse(json)).sort();
if (names.length < 1000 || !css.includes('.bi-') || woff2.length < 50_000) {
    throw new Error('Arquivos baixados parecem incompletos — nada foi alterado.');
}

rmSync(dest, { recursive: true, force: true });
mkdirSync(join(dest, 'fonts'), { recursive: true });
writeFileSync(join(dest, 'bootstrap-icons.min.css'), css);
writeFileSync(join(dest, 'fonts', 'bootstrap-icons.woff2'), woff2);
writeFileSync(join(dest, 'fonts', 'bootstrap-icons.woff'), woff);
writeFileSync(join(dest, 'icons.json'), JSON.stringify({ version, icons: names }));
writeFileSync(join(dest, 'LICENSE'), license);

console.log(`bootstrap-icons ${version}: ${names.length} ícones publicados em public/vendor/bootstrap-icons`);
