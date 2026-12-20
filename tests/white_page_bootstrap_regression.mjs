import assert from 'node:assert/strict';
import { readFile, readdir } from 'node:fs/promises';

const root = new URL('../', import.meta.url);
const indexHtml = await readFile(new URL('index.html', root), 'utf8');
const indexPhp = await readFile(new URL('index.php', root), 'utf8');
const assetsHeaders = await readFile(new URL('assets/.htaccess', root), 'utf8');

const entryMatch = indexHtml.match(/<script\s+type="module"\s+crossorigin\s+src="([^"]+)"/);
assert.ok(entryMatch, 'Main module script is missing');
assert.equal(entryMatch[1], '/assets/js/index-B0odO8FB.js');

const entryUrl = new URL(entryMatch[1], 'https://example.test/');
const sharedImportUrl = new URL('./index-B0odO8FB.js', 'https://example.test/assets/js/index-Ca8YAcD6.js');
assert.equal(
  entryUrl.href,
  sharedImportUrl.href,
  'The entry and shared imports must use one module URL or Vue mounts twice',
);

assert.ok(indexHtml.includes('http-equiv="Cache-Control"'));
assert.ok(indexPhp.includes("header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')"));
assert.ok(assetsHeaders.includes('no-cache, no-store, must-revalidate, max-age=0'));

const jsDirectory = new URL('assets/js/', root);
const jsFiles = (await readdir(jsDirectory)).filter((name) => name.endsWith('.js'));
let canonicalSharedImports = 0;
for (const name of jsFiles) {
  const source = await readFile(new URL(name, jsDirectory), 'utf8');
  canonicalSharedImports += (source.match(/from"\.\/index-B0odO8FB\.js"/g) || []).length;
}
assert.ok(canonicalSharedImports > 200, 'Expected compiled chunks to share the canonical entry URL');

console.log(JSON.stringify({
  ok: true,
  entryModule: entryMatch[1],
  sharedModuleUrl: new URL('./index-B0odO8FB.js', 'https://example.test/assets/js/index-Ca8YAcD6.js').pathname,
  duplicateVueMountPrevented: true,
  canonicalSharedImports,
}, null, 2));
