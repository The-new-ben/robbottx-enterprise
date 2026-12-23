import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import test from 'node:test';
import { readJson, repositoryRoot } from '../../tools/lib/canonical.mjs';

const pluginRoot = path.join(repositoryRoot, 'wp-content', 'plugins', 'robbottx-core');
const read = (relative) => fs.readFile(path.join(pluginRoot, relative), 'utf8');
const exists = (relative) => fs.stat(path.join(pluginRoot, relative)).then((s) => s.size > 0, () => false);
const catalog = await readJson(path.join(pluginRoot, 'resources', 'catalog', 'catalog.json'));
const part = (slug) => catalog.parts.find((item) => item.slug === slug);

test('Part pages: each has the robot, its picture, calculators, a source and three answers', async () => {
  assert.equal(catalog.parts.length, 28);
  for (const item of catalog.parts) {
    assert.ok(item.lit.length > 0, `${item.slug} lights nothing in the head`);
    for (const id of item.lit) {
      assert.ok(await exists(`assets/catalog/robot/${id.toLowerCase().replace('.', '-')}.webp`), `${item.slug} ${id}`);
    }
    for (const [id, x, y] of item.spots) {
      assert.ok(item.lit.includes(id) && x > 0 && x < 100 && y > 0 && y < 100, `${item.slug} ring`);
    }
    assert.ok(item.pic === '' || await exists(`assets/catalog/parts/${item.pic}`), item.slug);
    assert.ok(item.calc.length >= 1, item.slug);
    for (const calc of item.calc) {
      assert.ok(calc.big !== '' && calc.unit !== '' && !/NaN|undefined|Infinity/.test(JSON.stringify(calc)), `${item.slug} ${calc.id}`);
    }
    assert.equal(item.faq.length, 3, item.slug);
    assert.match(item.checked, /^\d{4}-\d{2}-\d{2}$/, item.slug);
    assert.match(item.source_url, /^https:\/\//, item.slug);
    for (const piece of item.inside) {
      assert.ok(['maker', 'type', 'read', 'design'].includes(piece[2]), `${item.slug} ${piece[0]}`);
    }
  }
});

test('Part pages: the map of the head has a picture for every modelled line', async () => {
  const lines = await readJson(path.join(pluginRoot, 'assets', 'catalog', 'robot', 'lines.json'));
  const on = lines.filter((line) => line.o);
  assert.equal(lines.length, catalog.summary.tree_lines);
  assert.equal(on.length, catalog.summary.modelled_lines);
  for (const line of on) {
    assert.ok(await exists(`assets/catalog/robot/${line.id.toLowerCase().replace('.', '-')}.webp`), line.id);
  }
});

test('Part pages: calculator results match the sums worked by hand', () => {
  const first = (slug, index = 0) => Number(String(part(slug).calc[index].big).replace(/,/g, ''));
  // XM430: 0.9 kg x 9.80665 x 0.12 m = 1.0591 N m, over 4.1 N m stall
  assert.equal(first('xm430-w350-t'), Math.round((0.9 * 9.80665 * 0.12 / 4.1) * 100));
  // 60 degrees at 46 rpm = 60 / (46 x 6) s
  assert.equal(first('xm430-w350-t', 1), Math.round((60 / (46 * 6)) * 1000));
  // 12-bit encoder at 120 mm: 2 pi 120 / 4096 mm
  assert.equal(first('xm430-w350-t', 2), Number((2 * Math.PI * 120 / 4096).toFixed(3)));
  // TLV775: (3.3 - 1.8) V x 50 mA; four microphones x 0.31 mA
  assert.equal(first('tlv775'), 75);
  assert.equal(first('tlv775', 1), 1.24);
  // Ecoflex 00-30: 600 cm2 x 0.2 cm x 1.07 g/cc
  assert.equal(first('ecoflex-00-30'), Math.round(600 * 0.2 * 1.07));
  // ISO 4762 M3 class 12.9: 0.2 x 0.75 x 970 MPa x 5.03 mm2 x 3 mm
  assert.equal(first('iso-4762'), Number((0.2 * 0.75 * 970 * 5.03 * 3 / 1000).toFixed(1)));
  // Button head M3: 3 - 1.65 mm lower than a socket head; an M3 x 6 through 2 mm leaves 4 mm, 8 turns of 0.5 mm
  assert.equal(first('button-screw-7380'), 1.35);
  assert.equal(first('button-screw-7380', 1), 8);
  // Countersink for M3, head 0.1 mm under the surface: 6.72 + 2 x 0.1; a DIN 7991 head sits (6.72 - 6) / 2 lower
  assert.equal(first('countersunk-10642'), 6.92);
  assert.equal(first('countersunk-10642', 1), 0.36);
  // Washer M3: 1000 N over a ring of 7 mm with a 3.2 mm hole; twenty at 0.119 g
  assert.equal(first('washer-7089'), Number((1000 / (Math.PI / 4 * (49 - 10.24))).toFixed(1)));
  assert.equal(first('washer-7089', 1), 2.38);
  // Nut M3: 5 + 0.5 + 2.4 + 1 = 8.9 mm, so the next listed length is 10
  assert.equal(first('hex-nut-4032'), 10);
  assert.equal(first('hex-nut-4032', 1), 5.5);
  // Pin: hole +8, pin +4 micrometres; 8 micrometres over 40 mm, 100 mm away
  assert.equal(first('dowel-pin-8734'), 4);
  assert.equal(first('dowel-pin-8734', 1), 20);
  // Shoulder screw: 4 + 1 + 0.1 = 5.1 mm, so the next listed shoulder is 6; 100 N at 5 mm on a 4 mm pin
  assert.equal(first('shoulder-bolt-7379'), 6);
  assert.equal(first('shoulder-bolt-7379', 1), Math.round(32 * 100 * 5 / (Math.PI * 64)));
  // Micro-Fit: 15 A over contacts loaded to 5.6 A is three a side; 2 x 0.5 m x 5 A x 33.2 milliohm
  assert.equal(first('molex-micro-fit'), 6);
  assert.equal(first('molex-micro-fit', 1), 0.17);
  // GH: 0.5 A of 1 A; five contacts are four steps of 1.25 mm
  assert.equal(first('jst-gh'), 50);
  assert.equal(first('jst-gh', 1), 5);
  // X3P: 3 A over 0.735 A is four XL330; the cables lose 0.18 x 2 x 0.042 x 0.5 x (4 + 3 + 2 + 1) V of the 5 V
  assert.equal(first('x3p-cable'), 4);
  assert.equal(first('x3p-cable', 1), Number((5 - 0.18 * 2 * 0.042 * 0.5 * 10).toFixed(2)));
});

test('Part pages: no offer markup, no talk of tools or searching, and light pictures', async () => {
  const view = await read('views/catalog/part.php');
  const script = await read('assets/catalog/part.js');
  const schema = await read('src/Catalog/Schema.php');
  assert.ok(!/Offer|priceCurrency/.test(view + schema));
  const words = JSON.stringify(catalog.parts.map((item) => [item.lede, item.job, item.calc, item.faq, item.inside, item.where]));
  assert.ok(!/\btools?\b|\bcalculators?\b|people search|searched/i.test(words), words.match(/.{30}(\btools?\b|\bcalculators?\b|people search|searched).{30}/i)?.[0]);
  assert.ok(!/\u2014/u.test(view + script + words));
  let bytes = 0;
  for (const file of ['robot/face.webp', 'robot/mech.webp', 'part.js', 'part.css']) {
    bytes += (await fs.stat(path.join(pluginRoot, 'assets', 'catalog', file))).size;
  }
  assert.ok(bytes < 260_000, `first screen files are ${bytes} bytes`);
});

test('Home page and Elin\'s page: the person first, the machine when she is opened, the 3D model kept', async () => {
  const view = await read('src/Catalog/View.php');
  const robot = await read('views/catalog/robot.php');
  const head = await read('views/catalog/system.php');
  for (const page of [await read('views/catalog/gate.php'), robot, head]) {
    assert.ok(page.includes('View::elin()'));
    assert.ok(!page.includes("picture('elin-head')"));
  }
  assert.ok(robot.includes("View::viewer('elin-exploded'"));
  assert.ok(head.includes("View::viewer('elin-exploded'") && !head.includes("picture('elin-xray')"));
  const viewer = view.slice(view.indexOf('function viewer('), view.indexOf('function lineRecords('));
  assert.match(viewer, /rbtx-viewer-poster"><img src="' \. esc_url\(Catalog::asset\('robot\/'\) \. 'face\.webp'\)/);
  assert.match(viewer, /<details class="rbtx-diagram"><summary>/);
  const elin = view.slice(view.indexOf('function elin()'), view.indexOf('function viewer('));
  assert.ok(Number(elin.match(/data-cut type="range" min="0" max="100" value="(\d+)"/)[1]) < 15, 'her face is whole on arrival');
  assert.ok(!elin.includes('data-open'), 'nothing opens her but the reader');
  assert.ok((await read('assets/catalog/catalog.js')).includes('[data-cut]'));
  const catalog = await read('src/Catalog/Catalog.php');
  assert.ok(!catalog.includes('og-elin-head-1200.jpg'), 'no page shares the old render');
  for (const name of ['elin', 'head', 'parts', 'prices']) {
    assert.ok(catalog.includes(`og-${name}-1200.jpg`));
    assert.ok(await exists(`assets/catalog/img/og-${name}-1200.jpg`));
  }
});
