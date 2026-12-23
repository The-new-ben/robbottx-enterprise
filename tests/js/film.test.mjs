import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import test from 'node:test';
import { readJson, repositoryRoot } from '../../tools/lib/canonical.mjs';

const pluginRoot = path.join(repositoryRoot, 'wp-content', 'plugins', 'robbottx-core');
const read = (relative) => fs.readFile(path.join(pluginRoot, relative), 'utf8');
const data = await readJson(path.join(pluginRoot, 'resources', 'catalog', 'films.json'));
const catalog = await readJson(path.join(pluginRoot, 'resources', 'catalog', 'catalog.json'));

test('Films: every catalogue page has one, and every film is used', () => {
  const paths = ['/', '/robots/', '/robots/elin/', '/robots/elin/head/', '/robots/kaia/', '/robots/tavor/', '/parts/', '/humanoid-prices/', ...catalog.parts.map((item) => item.url)];
  assert.deepEqual(Object.keys(data.pages).sort(), [...paths].sort());
  const used = new Set();
  for (const [at, page] of Object.entries(data.pages)) {
    for (const key of page.mode === 'row' ? page.items.map((item) => item.film) : [page.film]) {
      assert.ok(data.films[key], `${at} ${key}`);
      used.add(key);
    }
    assert.match(page.note, /llustration made with AI video/, at);
  }
  assert.deepEqual([...used].sort(), Object.keys(data.films).sort());
});

test('Films: each has a poster, a length, a date and moments in order', async () => {
  for (const [key, film] of Object.entries(data.films)) {
    for (const picture of [film.poster, film.tile].filter(Boolean)) {
      const { size } = await fs.stat(path.join(pluginRoot, 'assets', 'catalog', 'films', picture));
      assert.ok(size > 5000 && size < 80_000, `${picture} ${size}`);
    }
    assert.match(film.file, /^robbottx-[a-z-]+\.mp4$/, key);
    assert.ok(film.seconds > 3 && film.seconds < 90 && film.bytes < 10_000_000, key);
    assert.match(film.uploaded, /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+0[23]:00$/, key);
    assert.match(film.description, /llustration made with AI video/, key);
    film.chapters.forEach(([from, label], index) => {
      assert.ok(label !== '' && from < film.seconds && (index === 0 ? from === 0 : from > film.chapters[index - 1][0]), `${key} ${label}`);
    });
  }
});

test('Films: the words on the pages match the parts list', () => {
  const count = (id) => catalog.lines.find((line) => line.id === id).qty;
  const words = (at) => `${data.pages[at].h} ${data.pages[at].p}`;
  assert.equal(count('S01.E1') + count('S01.E2'), 4);
  assert.equal(count('S01.D4') + count('S01.D5'), 3);
  assert.equal(count('S01.C1'), 4);
  assert.match(words('/robots/elin/head/'), /Four motors move the eyelids, three turn the eyes and four move the brows. All eleven/);
  assert.equal(count('S01.C2') + count('S01.C3') + count('S01.C4'), 9);
  assert.match(words('/parts/'), /Nine motors/);
  assert.match(words('/parts/xl330-m288-t/'), /sixteen/i);
  assert.match(words('/parts/iso-4762/'), /holds 88/);
  // a fall of 0.75 m: the square root of 2h/g, and 170 million clock cycles a second
  const fall = Math.sqrt(2 * 0.75 / 9.80665);
  assert.match(words('/parts/stm32g474ret6/'), new RegExp(`${fall.toFixed(2)} seconds.*${Math.round(fall * 170)} million`));
  const all = JSON.stringify(data);
  assert.ok(!/\btools?\b|\bcalculators?\b|people search|searched|\u2014/iu.test(all));
});

test('Films: silent until asked, honest in the structured data, and never an offer', async () => {
  const view = await read('src/Catalog/View.php');
  const schema = await read('src/Catalog/Schema.php');
  const script = await read('assets/catalog/catalog.js');
  assert.match(view, /<video controls muted playsinline preload="none"/);
  assert.match(script, /prefers-reduced-motion/);
  assert.match(script, /saveData/);
  assert.match(schema, /'@type' => 'VideoObject'/);
  assert.match(schema, /TrainedAlgorithmicMediaDigitalSource/);
  assert.ok(!/Offer|priceCurrency/.test(schema));
});
