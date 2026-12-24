import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import test from 'node:test';
import vm from 'node:vm';
import { readJson, repositoryRoot } from '../../tools/lib/canonical.mjs';

const pluginRoot = path.join(repositoryRoot, 'wp-content', 'plugins', 'robbottx-core');
const read = (relative) => fs.readFile(path.join(pluginRoot, relative), 'utf8');
const record = (id) => readJson(path.join(pluginRoot, 'resources', 'robots', 'real', `${id}.json`));

async function api() {
  const module = { exports: {} };
  vm.runInNewContext(await read('assets/catalog/real.js'), { module, globalThis: {}, Math, Number, String, Array, Object, parseInt });
  return module.exports;
}
const plain = (value) => JSON.parse(JSON.stringify(value));
const near = (a, b, tolerance, label) => assert.ok(Math.abs(a - b) <= tolerance, `${label}: ${a} is not ${b}`);

test('the page of a robot on sale and the page of its maker agree with the price guide', async () => {
  const r1 = await record('unitree-r1');
  const g1 = await record('unitree-g1');
  const maker = await record('unitree');
  const market = await readJson(path.join(pluginRoot, 'resources', 'market', 'humanoid-prices.json'));
  const line = Object.fromEntries(maker.line.map((row) => [row.k, row]));
  const guide = Object.fromEntries(market.robots.map((row) => [row.id, row]));

  assert.equal(r1.path, '/robots/unitree/r1/');
  assert.equal(maker.path, '/robots/unitree/');
  assert.equal(r1.maker_path, maker.path);
  assert.equal(line.r1air.price, guide['unitree-r1'].maker_prices[0].usd);
  assert.equal(line.r1.price, guide['unitree-r1'].maker_prices[1].usd);
  assert.equal(line.g1.price, guide['unitree-g1'].maker_prices[0].usd);
  assert.equal(line.h2.price, guide['unitree-h2'].maker_prices[0].usd);
  assert.deepEqual(r1.landed.versions.map((row) => row[2]), [4900, 5900, 10500]);
  assert.equal(g1.path, '/robots/unitree/g1/');
  assert.equal(g1.maker_path, maker.path);
  assert.equal(g1.landed.versions[0][2], guide['unitree-g1'].maker_prices[0].usd);
  assert.equal(g1.size.cm, line.g1.h);
  assert.equal(maker.models.rows.length, maker.line.length);
  maker.line.forEach((row, index) => {
    const cells = maker.models.rows[index];
    assert.ok(cells[0].includes(`[${row.name}]`), row.name);
    assert.equal(cells[1], row.price === null ? 'by quote' : `$${row.price.toLocaleString('en-US')}`, row.name);
    assert.equal(cells[2], `${row.h} cm`, row.name);
  });
  for (const page of [r1, g1, maker]) {
    assert.match(page.read, /^\d{4}-\d{2}-\d{2}$/);
    assert.ok(page.title.length <= 62, page.title);
    assert.ok(page.description.length >= 110 && page.description.length <= 165, String(page.description.length));
    assert.ok(page.faq.length >= 8);
    assert.ok(page.sources.length >= 10);
    for (const source of page.sources) {
      assert.match(source[1], /^https:\/\//);
    }
    assert.match(page.film.id, /^[\w-]{11}$/);
    const text = JSON.stringify(page);
    assert.ok(!/\u2014/u.test(text), 'no long dash');
    assert.ok(!/\b(?:our tools?|calculators?)\b/i.test(text), 'the interactive parts are not named');
    assert.ok(!/israel|hebrew/i.test(text));
  }
  const questions = [...r1.faq, ...g1.faq, ...maker.faq].map((row) => row.q);
  assert.equal(new Set(questions).size, questions.length, 'no question stands on two pages');
});

test('the figure is worked out from every joint of the joint file', async () => {
  const lib = await api();
  for (const id of ['unitree-r1', 'unitree-g1']) {
    const { rig, figure } = await record(id);
    assert.ok(Object.keys(rig.poses).length > 3);
    assert.ok(figure.rows.length >= 13, 'each kind of joint has its row');
    const drawn = lib.markup(lib.draw(rig, rig.poses.Stand, { yaw: 28, pitch: 9, x: 300, y: 608, s: 440 }), 'f', '', null);
    assert.ok(drawn.length > 8000 && !/NaN|undefined/.test(drawn), id);
  }
});

test('sums: price at the door, version, faults, gestures and a walk', async () => {
  const lib = await api();
  const r1 = await record('unitree-r1');
  assert.equal(lib.landed({ robot: 4900, ship: 0, duty: 0, tax: 0, fees: 0, packs: 0, pack: 500 }).total, 4900);
  const door = lib.landed({ robot: 5900, ship: 600, duty: 5, tax: 20, fees: 0, packs: 1, pack: 500 });
  near(door.total, 7000 * 1.05 * 1.2, 1, 'landed');
  assert.ok(lib.choose({}, r1.choose.rules)[0].includes('AIR'));
  assert.ok(r1.choose.needs.some((need) => lib.choose({ [need[0]]: true }, r1.choose.rules)[0].includes('EDU')), 'some need asks for the EDU');
  const first = r1.gestures.items[0];
  const run = lib.routine([first[0]], r1.gestures.items);
  near(run.secs, first[2], 0.06, 'one gesture');
  assert.ok(run.code.includes('ExecuteAction'));
  near(lib.walk({ vx: 0.5, vy: 0, w: 0, secs: 6 }).x, 3, 0.01, 'three metres ahead');
  near(lib.walk({ vx: 0.5, vy: 0, w: 60, secs: 6 }).far, 0, 0.02, 'a full circle ends where it began');
  assert.equal(lib.reaches(123, 170), 'level with your chest');
});

test('what a budget buys, and which model leads', async () => {
  const lib = await api();
  const maker = await record('unitree');
  const all = [...maker.line, ...maker.code];
  const ten = plain(lib.spend(all, 10000, 20));
  near(ten.most, 8333.33, 0.01, 'left for the robot');
  assert.deepEqual(
    ten.can.filter((row) => row[1]).map((row) => row[0].name),
    ['R1-A5', 'R1-A7', 'R1 AIR', 'R1', 'R1-A5-D']
  );
  assert.equal(ten.next.name, 'R1 EDU');
  assert.equal(ten.short, 2600);
  assert.equal(lib.spend(all, 45000, 0).next, null);
  assert.ok(ten.can.every((row) => row[0].price !== null), 'a robot without a public price is not in the sum');
  assert.equal(lib.rank(maker.line, 'price')[0].name, 'R1 AIR');
  assert.equal(lib.rank(maker.line, 'h')[0].name, 'H2');
  assert.equal(lib.rank(maker.line, 'kg')[0].name, 'R1 AIR');
  assert.equal(lib.rank(maker.line, 'hours')[0].name, 'H2-X');
  assert.ok(lib.rank(maker.line, 'leg').every((row) => row.leg !== null));
  for (const measure of maker.measures) {
    assert.ok(maker.line.some((row) => Number.isFinite(row[measure[0]])), measure[0]);
  }
});

test('pages of robots on sale are routed, listed, linked and never marked up as an offer', async () => {
  const catalog = await read('src/Catalog/Catalog.php');
  const schema = await read('src/Catalog/Schema.php');
  const builder = await fs.readFile(path.join(repositoryRoot, 'scripts', 'build-plugin-zip.py'), 'utf8');
  assert.match(catalog, /'robots\/unitree\/r1\/'\s*=> 'unitree-r1'/);
  assert.match(catalog, /'robots\/unitree\/'\s*=> 'unitree'/);
  assert.ok(!/Offer|priceCurrency|"price"|'price'/.test(schema));
  assert.ok(schema.includes("case 'maker':") && schema.includes("case 'real':"));
  const files = [
    'assets/catalog/real.css',
    'assets/catalog/real.js',
    'assets/catalog/img/og-unitree-1200.jpg',
    'assets/catalog/img/og-unitree-r1-1200.jpg',
    'assets/catalog/img/unitree-r1-figure.svg',
    'assets/catalog/img/unitree-robots-height.svg',
    'resources/robots/real/LICENSE-unitree_ros.txt',
    'resources/robots/real/unitree-r1.json',
    'resources/robots/real/unitree.json',
    'views/catalog/maker.php',
    'views/catalog/real-kit.php',
    'views/catalog/real.php'
  ];
  for (const file of files) {
    assert.ok(builder.includes(`"${file}"`), file);
    assert.ok((await fs.stat(path.join(pluginRoot, file))).size > 0, file);
  }
  assert.ok((await read('views/catalog/robots.php')).includes('Catalog::reals()'));
  assert.ok((await read('views/catalog/prices.php')).includes('Catalog::realPath('));
  const views = (await read('views/catalog/real.php')) + (await read('views/catalog/maker.php')) + (await read('views/catalog/real-kit.php'));
  assert.ok(!views.includes('<iframe'), 'the film loads only when the reader asks');
  assert.ok((await read('assets/catalog/real.js')).includes('youtube-nocookie.com/embed/'));
  assert.ok(!/\u2014/u.test(views));
});

test('the G1 page: version, rent or buy, lifting and gestures without a length', async () => {
  const lib = await api();
  const g1 = await record('unitree-g1');
  const rules = g1.choose.rules;
  const wide = g1.versions.head.length;
  assert.ok([...g1.versions.rows, ...Object.values(g1.choose.marks).map((row) => ['', ...row])].every((row) => row.length === wide), 'each row has a cell for each version');
  assert.equal(lib.choose({ walk: true }, rules)[0], 'G1');
  assert.equal(lib.choose({ walk: true, head: true }, rules)[0], 'G1+');
  assert.equal(lib.choose({ walk: true, show: true }, rules)[0], 'G1 Pro');
  assert.ok(lib.choose({ code: true, hands: true }, rules)[0].includes('hands'));
  assert.equal(lib.choose({ code: true, stairs: true }, rules)[0], 'No G1');
  const start = g1.rent.start;
  const paid = lib.rent({ robot: g1.rent.versions[0][1], days: start.days, rate: start.rate, years: start.years, care: start.care });
  assert.equal(paid.rent, 10000);
  assert.equal(paid.own, 16200);
  assert.equal(g1.rent.first[2], '$10,000');
  assert.equal(g1.rent.first[3], '$16,200');
  assert.equal(Math.ceil(paid.even), 2);
  const held = plain(lib.lift(g1.rig, 1, g1.rig.joints.filter((joint) => !joint.air).map((joint) => joint.n)));
  assert.equal(held.length, 3);
  near(held[0][2], 10.4, 0.4, 'arm straight ahead with one litre of water');
  assert.ok(held[0][3] > held[1][3] && held[1][3] > held[2][3], 'an arm straight ahead is the hardest');
  const run = lib.routine([27, 25], g1.gestures.items);
  assert.ok(!/NaN/.test(JSON.stringify(plain(run))));
});
