<?php
/**
 * The gate: robbottx.com/
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\Catalog;
use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH')) {
    exit;
}

$rbtxData = Catalog::data();
$rbtxSum = (array) ($rbtxData['summary'] ?? array());
?>
<section class="rbtx-wrap rbtx-hero">
  <div class="rbtx-hero-text">
    <p class="rbtx-eyebrow">Humanoid robot parts · part by part</p>
    <h1>Humanoid robots, broken down to the last screw.</h1>
    <p class="rbtx-lede">RobbottX maps humanoid robot parts one by one. Every robot here is a tree of parts, and every part has its maker's number, its size, its mass and where the number comes from.</p>
    <p class="rbtx-actions">
      <a class="rbtx-btn is-dark" href="<?php echo esc_url(home_url('/robots/elin/')); ?>">Meet Elin, RB-01</a>
      <a class="rbtx-btn" href="<?php echo esc_url(home_url('/parts/')); ?>">Browse parts</a>
    </p>
    <?php echo View::truthSummary(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
  <figure class="rbtx-hero-pic">
    <?php echo View::img(View::picture('elin-head'), 'Elin, the RB-01 humanoid robot head, with skin, hair and a rib-knit neck cover', '(max-width: 900px) 100vw, 560px', true); // phpcs:ignore ?>
    <?php echo View::titleBlock('RB-01-S01', 'Elin, head', 'Illustration'); // phpcs:ignore ?>
  </figure>
</section>

<section class="rbtx-wrap rbtx-block" aria-labelledby="rbtx-robots">
  <h2 id="rbtx-robots">The robots</h2>
  <p class="rbtx-sub">Original adult characters. Elin comes first and is modelled part by part.</p>
  <ul class="rbtx-cards is-three">
    <?php foreach ((array) ($rbtxData['robots'] ?? array()) as $rbtxRobot) : ?>
      <li class="rbtx-card">
        <?php echo View::img(View::picture((string) $rbtxRobot['img']), 'Portrait of ' . $rbtxRobot['name'] . ', an original character (illustration)', '(max-width: 700px) 100vw, 380px'); // phpcs:ignore ?>
        <div class="rbtx-card-body">
          <h3><?php if ($rbtxRobot['url'] !== '') : ?><a href="<?php echo esc_url(home_url($rbtxRobot['url'])); ?>"><?php echo View::e($rbtxRobot['name']); ?></a><?php else : ?><?php echo View::e($rbtxRobot['name']); ?><?php endif; ?></h3>
          <p class="rbtx-mono rbtx-small"><?php echo View::e(trim($rbtxRobot['code'] . ($rbtxRobot['code'] !== '' ? ' · ' : '') . $rbtxRobot['purpose'])); ?></p>
          <p class="rbtx-chips"><?php echo View::chip($rbtxRobot['slug'] === 'elin' ? 'maker' : 'none', (string) $rbtxRobot['status']); ?><?php echo View::chip('illustration', 'Portrait: illustration'); ?></p>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="rbtx-wrap rbtx-block rbtx-two" id="method">
  <div>
    <h2>Five levels, one tree</h2>
    <p class="rbtx-sub">From the robot down to each object. Counts are Elin's today.</p>
    <ol class="rbtx-levels">
      <li><span class="rbtx-mono">1</span><b>Robot</b><small>Elin, RB-01</small><em>1</em></li>
      <li><span class="rbtx-mono">2</span><b>System</b><small>Head, S01</small><em>1</em></li>
      <li><span class="rbtx-mono">3</span><b>Group</b><small>Structure, skin, eyes, jaw, neck and more</small><em><?php echo (int) ($rbtxSum['groups'] ?? 0); ?></em></li>
      <li><span class="rbtx-mono">4</span><b>Tree line</b><small>One job in the robot, with its part number</small><em><?php echo (int) ($rbtxSum['tree_lines'] ?? 0); ?></em></li>
      <li><span class="rbtx-mono">5</span><b>Object</b><small>Each screw, chip, bearing and cable in 3D</small><em><?php echo (int) ($rbtxSum['objects'] ?? 0); ?></em></li>
    </ol>
  </div>
  <div>
    <h2>How to read a number</h2>
    <p class="rbtx-sub">One of three labels on each value, so you know what you can build on.</p>
    <dl class="rbtx-legend">
      <div class="is-maker"><dt>Manufacturer specification</dt><dd>A real part you can buy. The number is copied from the maker's own page or data sheet, with the day we read it.</dd></div>
      <div class="is-design"><dt>Our design</dt><dd>Our engineering choice or estimate, such as a bracket, a wall thickness or a mass worked out from volume.</dd></div>
      <div class="is-verify"><dt>Illustration, or size to verify</dt><dd>A generated picture, or a size we have not read from the maker yet. Never presented as fact.</dd></div>
    </dl>
  </div>
</section>

<section class="rbtx-wrap rbtx-block" aria-labelledby="rbtx-parts">
  <h2 id="rbtx-parts">Parts with their own page</h2>
  <p class="rbtx-sub">One page per part number. Each robot that uses a part links to the same page.</p>
  <ul class="rbtx-cards is-parts">
    <?php foreach ((array) ($rbtxData['parts'] ?? array()) as $rbtxPart) : ?>
      <li class="rbtx-card is-part">
        <p class="rbtx-mono rbtx-small"><?php echo View::e($rbtxPart['maker']); ?></p>
        <h3 class="rbtx-mono"><a href="<?php echo esc_url(home_url($rbtxPart['url'])); ?>"><?php echo View::e($rbtxPart['mpn']); ?></a></h3>
        <p class="rbtx-small"><?php echo View::e($rbtxPart['kind']); ?></p>
        <p class="rbtx-chips"><?php echo View::chip('maker', (! empty($rbtxPart['standard']) ? 'Standard table read ' : 'Maker page read ') . View::date((string) $rbtxPart['checked'])); ?></p>
      </li>
    <?php endforeach; ?>
  </ul>
  <p><a class="rbtx-btn" href="<?php echo esc_url(home_url('/parts/')); ?>">All <?php echo count((array) (Catalog::data()['hub'] ?? array())); ?> part numbers in Elin's head</a></p>
</section>
