import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import test from 'node:test';
import { readJson, repositoryRoot } from '../../tools/lib/canonical.mjs';

const pluginRoot = path.join(repositoryRoot, 'wp-content', 'plugins', 'robbottx-core');
const { films } = await readJson(path.join(pluginRoot, 'resources', 'catalog', 'films.json'));
const watch = await readJson(path.join(pluginRoot, 'resources', 'catalog', 'watch.json'));
const catalog = await readJson(path.join(pluginRoot, 'resources', 'catalog', 'catalog.json'));

test('Watch pages: one page for each film, under its robot, three path parts at most', () => {
  const seen = new Set();
  for (const [at, page] of Object.entries(watch.pages)) {
    assert.match(at, /^\/robots\/[a-z]+\/[a-z-]+\/$/, at);
    assert.ok(at.startsWith(page.robot_url), at);
    const words = at.split(/[/-]/).filter(Boolean);
    assert.equal(new Set(words).size, words.length, `a word twice in ${at}`);
    assert.ok(films[page.film] && !seen.has(page.film), at);
    seen.add(page.film);
    assert.ok(page.title.length <= 65 && page.description.length <= 170, `${at} ${page.title.length} ${page.description.length}`);
    assert.ok(!/^humanoid robot/i.test(page.title), at);
    assert.match(page.note, /illustration made with AI video.*not built yet/i, at);
  }
});

test('Watch pages: every scene has a picture, a line, and a part we list or a source we read', async () => {
  const own = new Set(['/robots/elin/head/', '/robots/tavor/#jobs', ...catalog.parts.map((part) => part.url)]);
  for (const [at, page] of Object.entries(watch.pages)) {
    assert.equal(page.scenes.length, films[page.film].chapters.length, at);
    for (const [label, url, published, read] of page.sources) {
      assert.ok(label && url.startsWith('https://') && /^\d{4}-\d{2}-\d{2}$/.test(read) && (published === '' || published <= read), `${at} ${label}`);
    }
    for (const scene of page.scenes) {
      const { size } = await fs.stat(path.join(pluginRoot, 'assets', 'catalog', 'films', scene.pic));
      assert.ok(size > 4000 && size < 40_000, scene.pic);
      assert.ok(scene.p && Boolean(scene.real) !== Boolean(scene.part), `${at} ${scene.p}`);
      assert.ok(scene.real ? page.sources[scene.real[1]] : own.has(scene.part[2]), `${at} ${scene.p}`);
    }
  }
  assert.ok(!/\btools?\b|\bcalculators?\b|people search|searched|\u2014/iu.test(JSON.stringify(watch)));
});

test('Watch pages: the film is recorded once, on its own page', async () => {
  const schema = await fs.readFile(path.join(pluginRoot, 'src', 'Catalog', 'Schema.php'), 'utf8');
  assert.match(schema, /if \(\$home !== '' && \$home !== \$path\)/);
  assert.match(schema, /\$page\['mainEntity'\] = array\('@id' => \$canonical \. '#film-' \. \$route\['slug'\]\)/);
});
