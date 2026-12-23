<?php
/**
 * A film's own page, such as robbottx.com/robots/elin/household-chores/
 *
 * The film opens the page. Under it a short answer with its sources, then the film scene by scene:
 * what happens, and beside it what it takes or what a real robot does today.
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\Catalog;
use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH')) {
    exit;
}

$rbtxRoute = Catalog::route() ?? array('type' => 'watch', 'slug' => '');
$rbtxPath = Catalog::watchPath((string) $rbtxRoute['slug']);
$rbtxPages = (array) (Catalog::watch()['pages'] ?? array());
$rbtxOwn = $rbtxPages[$rbtxPath] ?? null;
$rbtxFilm = Catalog::film((string) $rbtxRoute['slug']);
if (! is_array($rbtxOwn) || $rbtxFilm === null) {
    return;
}
$rbtxSources = array_values((array) $rbtxOwn['sources']);
$rbtxStill = static fn (string $file): string => '<img src="' . esc_url(Catalog::asset('films/' . $file)) . '" alt="" width="640" height="360" loading="lazy" decoding="async">';

echo View::film($rbtxPath); // phpcs:ignore WordPress.Security.EscapeOutput
?>
<section class="rbtx-wrap rbtx-block rbtx-answer" aria-labelledby="rbtx-ask">
  <h2 id="rbtx-ask"><?php echo View::e($rbtxOwn['ask']); ?></h2>
  <div>
<?php foreach ((array) $rbtxOwn['answer'] as $rbtxLine) : ?>
    <p><?php echo View::e($rbtxLine); ?></p>
<?php endforeach; ?>
<?php foreach ((array) ($rbtxOwn['more'] ?? array()) as $rbtxNext) : ?>
    <h3><?php echo View::e($rbtxNext['ask']); ?></h3>
<?php foreach ((array) $rbtxNext['answer'] as $rbtxLine) : ?>
    <p><?php echo View::e($rbtxLine); ?></p>
<?php endforeach; ?>
<?php endforeach; ?>
  </div>
  <aside class="rbtx-answer-src" aria-labelledby="rbtx-src">
    <h3 id="rbtx-src">Sources</h3>
    <ul>
<?php foreach ($rbtxSources as [$rbtxLabel, $rbtxUrl, $rbtxOut, $rbtxRead]) : ?>
      <li><a href="<?php echo esc_url($rbtxUrl); ?>" rel="noopener"><?php echo View::e($rbtxLabel); ?></a><span><?php echo $rbtxOut !== '' ? 'published ' . View::e(View::date($rbtxOut)) . ', ' : ''; ?>read <?php echo View::e(View::date($rbtxRead)); ?></span></li>
<?php endforeach; ?>
    </ul>
  </aside>
</section>
<section class="rbtx-wrap rbtx-block" id="scenes" aria-labelledby="rbtx-scenes">
  <h2 id="rbtx-scenes">Scene by scene</h2>
  <ol class="rbtx-scenes">
<?php
foreach (array_values((array) $rbtxFilm['chapters']) as $rbtxIndex => [$rbtxAt, $rbtxLabel]) :
    $rbtxScene = (array) ($rbtxOwn['scenes'][$rbtxIndex] ?? array());
    $rbtxSecond = (int) ceil((float) $rbtxAt);
    $rbtxClock = sprintf('%d:%02d', intdiv($rbtxSecond, 60), $rbtxSecond % 60);
    ?>
    <li>
      <a href="?t=<?php echo (int) $rbtxSecond; ?>" data-scene="<?php echo esc_attr((string) $rbtxAt); ?>" aria-label="Play from <?php echo View::a($rbtxClock . ', ' . $rbtxLabel); ?>"><?php echo $rbtxStill((string) ($rbtxScene['pic'] ?? '')); // phpcs:ignore WordPress.Security.EscapeOutput ?><span aria-hidden="true"><?php echo View::e($rbtxClock); ?></span></a>
      <div><h3><?php echo View::e($rbtxLabel); ?></h3><p><?php echo View::e($rbtxScene['p'] ?? ''); ?></p></div>
<?php if (isset($rbtxScene['real'])) : ?>
      <div class="rbtx-scene-fact is-real"><b>Real robots today</b><p><?php echo View::e($rbtxScene['real'][0]); ?></p><a href="<?php echo esc_url((string) $rbtxSources[(int) $rbtxScene['real'][1]][1]); ?>" rel="noopener"><?php echo View::e($rbtxSources[(int) $rbtxScene['real'][1]][0]); ?></a></div>
<?php elseif (isset($rbtxScene['part'])) : ?>
      <div class="rbtx-scene-fact"><b>What it takes</b><p><?php echo View::e($rbtxScene['part'][0]); ?></p><a href="<?php echo esc_url(home_url((string) $rbtxScene['part'][2])); ?>"><?php echo View::e($rbtxScene['part'][1]); ?></a></div>
<?php endif; ?>
    </li>
<?php endforeach; ?>
  </ol>
</section>
<section class="rbtx-wrap rbtx-block" aria-labelledby="rbtx-more">
  <h2 id="rbtx-more">More to watch</h2>
  <ul class="rbtx-more">
<?php foreach ($rbtxPages as $rbtxTo => $rbtxOther) : ?>
<?php if ($rbtxTo !== $rbtxPath) : ?>
    <li><a href="<?php echo esc_url(home_url((string) $rbtxTo)); ?>"><?php echo $rbtxStill((string) $rbtxOther['card_pic']); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo View::e($rbtxOther['card']); ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
    <li><a href="<?php echo esc_url(home_url((string) $rbtxOwn['robot_url'])); ?>"><?php echo $rbtxStill((string) $rbtxOwn['robot_pic']); // phpcs:ignore WordPress.Security.EscapeOutput ?>Meet <?php echo View::e($rbtxOwn['name']); ?></a></li>
  </ul>
</section>
