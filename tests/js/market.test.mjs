import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import test from 'node:test';
import { readJson, repositoryRoot } from '../../tools/lib/canonical.mjs';

const pluginRoot = path.join(
  repositoryRoot,
  'wp-content',
  'plugins',
  'robbottx-core'
);
const read = (relative) => fs.readFile(path.join(pluginRoot, relative), 'utf8');

test('price guide record shows only maker prices as prices', async () => {
  const market = await readJson(
    path.join(pluginRoot, 'resources', 'market', 'humanoid-prices.json')
  );
  const robots = market.robots;
  const purposes = new Set(market.purposes.map((purpose) => purpose.id));
  const count = (truth) => robots.filter((robot) => robot.truth === truth).length;

  assert.equal(market.path, '/humanoid-prices/');
  assert.equal(robots.length, 23);
  assert.equal(new Set(robots.map((robot) => robot.id)).size, robots.length);
  assert.deepEqual([count('maker'), count('press'), count('none')], [4, 11, 8]);
  for (const robot of robots) {
    assert.ok(purposes.has(robot.purpose), robot.id);
    assert.match(robot.read, /^\d{4}-\d{2}-\d{2}$/, robot.id);
    assert.ok(robot.sources.length > 0, robot.id);
    for (const source of robot.sources) {
      assert.match(source.url, /^https:\/\//, robot.id);
    }
    if (robot.truth !== 'maker') {
      assert.deepEqual(robot.maker_prices, [], `${robot.id} has no maker price`);
      assert.equal(robot.price, '', `${robot.id} shows no price as fact`);
    }
  }
  const ladder = robots.flatMap((robot) => robot.maker_prices);
  assert.equal(ladder.length, 5);
  for (const price of ladder) {
    assert.match(price.source, /^https:\/\//);
    assert.ok(price.usd > 0 && price.usd <= market.ladder_max);
  }
  assert.equal(market.faq.length, 4);
});

test('price guide is routed, listed and never marked up as an offer', async () => {
  const catalog = await read('src/Catalog/Catalog.php');
  const schema = await read('src/Catalog/Schema.php');
  const view = await read('views/catalog/prices.php');
  const data = await read('resources/market/humanoid-prices.json');
  const builder = await fs.readFile(
    path.join(repositoryRoot, 'scripts', 'build-plugin-zip.py'),
    'utf8'
  );

  assert.ok(catalog.includes("'humanoid-prices/'   => array('type' => 'prices'"));
  assert.ok(catalog.includes("self::market()['path']"));
  assert.ok(catalog.includes('[Humanoid robot prices 2026]'));
  assert.ok(schema.includes("'FAQPage'"));
  assert.ok(schema.includes("'ItemList'"));
  assert.ok(!/Offer|priceCurrency|'price'|"price"/.test(schema));
  assert.ok(builder.includes('"resources/market/humanoid-prices.json"'));
  assert.ok(builder.includes('"views/catalog/prices.php"'));
  assert.ok(!/—/u.test(view + data));
});
