import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import test from 'node:test';
import { readJson, repositoryRoot } from '../../tools/lib/canonical.mjs';

const pluginRoot = path.join(repositoryRoot, 'wp-content', 'plugins', 'robbottx-core');
const read = (relative) => fs.readFile(path.join(pluginRoot, relative), 'utf8');

test('Kaia concept page: every compared robot has a source and a read date', async () => {
  const kaia = await readJson(path.join(pluginRoot, 'resources', 'robots', 'kaia.json'));
  assert.equal(kaia.path, '/robots/kaia/');
  assert.equal(kaia.jobs.length, 5);
  assert.equal(kaia.robots.length, 4);
  for (const robot of kaia.robots) {
    assert.ok(['maker', 'lab', 'preliminary'].includes(robot.truth), robot.name);
    assert.match(robot.read, /^\d{4}-\d{2}-\d{2}$/, robot.name);
    assert.ok(robot.sources.length > 0, robot.name);
    for (const source of robot.sources) {
      assert.match(source.url, /^https:\/\//, robot.name);
    }
  }
  assert.ok(!/\u2014/u.test(JSON.stringify(kaia)));
});

test('Kaia concept page is routed, listed and never marked up as an offer', async () => {
  const catalog = await read('src/Catalog/Catalog.php');
  const schema = await read('src/Catalog/Schema.php');
  const view = await read('views/catalog/concept.php');
  const builder = await fs.readFile(path.join(repositoryRoot, 'scripts', 'build-plugin-zip.py'), 'utf8');
  assert.ok(catalog.includes("'robots/kaia/'       => array('type' => 'concept'"));
  assert.ok(catalog.includes("'/robots/kaia/'"));
  assert.ok(schema.includes("case 'concept':"));
  assert.ok(!/Offer|priceCurrency/.test(schema + view));
  assert.ok(builder.includes('"resources/robots/kaia.json"'));
  assert.ok(builder.includes('"views/catalog/concept.php"'));
});

test('Tavor concept page: every compared robot has a source and a read date', async () => {
  const tavor = await readJson(path.join(pluginRoot, 'resources', 'robots', 'tavor.json'));
  assert.equal(tavor.path, '/robots/tavor/');
  assert.equal(tavor.jobs.length, 6);
  assert.equal(tavor.robots.length, 4);
  for (const robot of tavor.robots) {
    assert.ok(['maker', 'lab', 'preliminary'].includes(robot.truth), robot.name);
    assert.match(robot.read, /^\d{4}-\d{2}-\d{2}$/, robot.name);
    for (const source of robot.sources) {
      assert.match(source.url, /^https:\/\//, robot.name);
    }
  }
  const catalog = await read('src/Catalog/Catalog.php');
  const builder = await fs.readFile(path.join(repositoryRoot, 'scripts', 'build-plugin-zip.py'), 'utf8');
  assert.ok(catalog.includes("'robots/tavor/'      => array('type' => 'concept'"));
  assert.ok(catalog.includes("'/robots/tavor/'"));
  assert.ok(builder.includes('"resources/robots/tavor.json"'));
  assert.ok(!/\u2014/u.test(JSON.stringify(tavor)));
});

test('Concept pages: each robot has its own share picture, packaged and licensed', async () => {
  const catalog = await read('src/Catalog/Catalog.php');
  const builder = await fs.readFile(path.join(repositoryRoot, 'scripts', 'build-plugin-zip.py'), 'utf8');
  const licences = await readJson(path.join(pluginRoot, 'assets', 'ASSET-LICENSES.json'));
  assert.ok(catalog.includes("$concept['og']"));
  for (const slug of ['kaia', 'tavor']) {
    const robot = await readJson(path.join(pluginRoot, 'resources', 'robots', `${slug}.json`));
    const file = `og-${slug}-1200.jpg`;
    assert.equal(robot.og, file);
    const image = await fs.readFile(path.join(pluginRoot, 'assets', 'catalog', 'img', file));
    assert.ok(image.byteLength > 20_000 && image.byteLength < 200_000, file);
    assert.ok(builder.includes(`"assets/catalog/img/${file}"`));
    const entry = licences.assets.find((asset) => asset.path === `assets/catalog/img/${file}`);
    assert.ok(entry, file);
    assert.equal(entry.bytes, image.byteLength);
  }
});
