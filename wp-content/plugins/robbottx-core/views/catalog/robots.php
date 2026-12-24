<?php
/**
 * Robots hub: robbottx.com/robots/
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
<section class="rbtx-wrap rbtx-pagehead">
  <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Robots', '/robots/'))); // phpcs:ignore ?>
  <p class="rbtx-eyebrow">RobbottX humanoid robots</p>
  <h1>Humanoid robots: Elin, Tavor and Kaia</h1>
  <p class="rbtx-lede">Three original adult characters. Elin, RB-01, is our home humanoid and the robot we break down part by part: her head is modelled as <?php echo (int) ($rbtxSum['objects'] ?? 0); ?> parts in 3D. Kaia is our robot for elderly care and Tavor our robot for warehouse and factory work, each planned against four real robots.</p>
</section>

<?php echo View::film('/robots/'); // phpcs:ignore -- escaped in View::film ?>

<section class="rbtx-wrap rbtx-block">
  <ul class="rbtx-robots">
    <?php foreach ((array) ($rbtxData['robots'] ?? array()) as $rbtxRobot) : ?>
      <li class="rbtx-robot<?php echo $rbtxRobot['slug'] === 'elin' ? ' is-lead' : ''; ?>">
        <?php echo View::img(View::picture((string) $rbtxRobot['img']), 'Portrait of ' . $rbtxRobot['name'] . ', an original character (illustration)', '(max-width: 700px) 100vw, 420px', $rbtxRobot['slug'] === 'elin'); // phpcs:ignore ?>
        <div class="rbtx-robot-body">
          <p class="rbtx-mono rbtx-small"><?php echo View::e(trim($rbtxRobot['code'] . ($rbtxRobot['code'] !== '' ? ' · ' : '') . $rbtxRobot['purpose'])); ?></p>
          <h2><?php if ($rbtxRobot['url'] !== '') : ?><a href="<?php echo esc_url(home_url($rbtxRobot['url'])); ?>"><?php echo View::e($rbtxRobot['name']); ?></a><?php else : ?><?php echo View::e($rbtxRobot['name']); ?><?php endif; ?></h2>
          <p><?php echo View::e($rbtxRobot['summary']); ?></p>
          <p class="rbtx-chips"><?php echo View::chip($rbtxRobot['slug'] === 'elin' ? 'maker' : 'none', (string) $rbtxRobot['status']); ?><?php echo View::chip('illustration', 'Portrait: illustration'); ?></p>
          <?php if ($rbtxRobot['slug'] === 'elin') : ?>
            <?php echo View::numbers(array( // phpcs:ignore
                array((string) ($rbtxSum['objects'] ?? 0), 'parts in the head'),
                array(number_format(((float) ($rbtxSum['mass_g'] ?? 0)) / 1000, 2) . ' kg', 'head mass, our estimate'),
                array((string) ($rbtxSum['motors'] ?? 0), 'motors'),
            )); ?>
            <p class="rbtx-actions">
              <a class="rbtx-btn is-dark" href="<?php echo esc_url(home_url('/robots/elin/')); ?>">Elin's page</a>
              <a class="rbtx-btn" href="<?php echo esc_url(home_url('/robots/elin/head/')); ?>">The head in 3D</a>
            </p>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="rbtx-wrap rbtx-block" id="real" aria-labelledby="rbtx-buyable-h">
  <h2 id="rbtx-buyable-h">Robots you can buy today</h2>
  <p class="rbtx-sub">Made by other companies and on sale: the price, the versions, the size and what each one can really do, with the day we read it. The <a href="<?php echo esc_url(home_url('/humanoid-prices/')); ?>">price guide</a> covers <?php echo count((array) (Catalog::market()['robots'] ?? array())); ?> robots.</p>
  <ul class="rbtx-buy">
    <?php foreach (array_merge(Catalog::makers(), Catalog::reals()) as $rbtxReal) : ?>
      <li><a href="<?php echo esc_url(home_url((string) $rbtxReal['path'])); ?>">
        <span class="rbtx-buy-pic"><img src="<?php echo esc_url(Catalog::asset('img/' . $rbtxReal['card_pic'][0])); ?>" width="<?php echo (int) $rbtxReal['card_pic'][1]; ?>" height="<?php echo (int) $rbtxReal['card_pic'][2]; ?>" alt="<?php echo esc_attr((string) $rbtxReal['card_pic'][3]); ?>" loading="lazy" decoding="async"></span>
        <b><?php echo View::e($rbtxReal['name']); ?></b><span><?php echo View::e($rbtxReal['card']); ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="rbtx-wrap rbtx-block rbtx-note">
  <h2>What these robots are</h2>
  <p>Elin, Tavor and Kaia are our own designs and characters. They are not the robots of another company and they do not portray real people. Real parts inside them, such as motors, chips and bearings, belong to their makers, and each one links to a page with the maker's numbers and the day we read them.</p>
  <p>Robots made by other companies have pages of their own, under the name of their maker, and a row in our <a href="<?php echo esc_url(home_url('/humanoid-prices/')); ?>">humanoid robot prices 2026</a>. RobbottX does not sell them and is not connected to their makers.</p>
</section>
