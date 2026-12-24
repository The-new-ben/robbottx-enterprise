<?php
/**
 * The maker of robots that are on sale: robbottx.com/robots/<maker>/
 *
 * Every model with its price, and the reader's own budget, height and priorities against them.
 * The content comes from resources/robots/real/<maker>.json. Everything is readable without JavaScript.
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\Catalog;
use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH')) {
    exit;
}

$rbtxR = Catalog::real((Catalog::route() ?? array('slug' => ''))['slug']);
if ($rbtxR === null) {
    return;
}
require __DIR__ . '/real-kit.php';
$rbtxRead = View::date((string) $rbtxR['read']);
$rbtxLine = (array) $rbtxR['line'];
$rbtxPriced = array_values(array_filter($rbtxLine, static fn (array $one): bool => $one['price'] !== null));
$rbtxTop = (float) max(array_column($rbtxPriced, 'price'));
$rbtxUsd = static fn (float $sum): string => '$' . number_format($sum);
$rbtxJson = wp_json_encode(
    array('line' => $rbtxLine, 'code' => $rbtxR['code'], 'measures' => $rbtxR['measures']),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div class="rbtx-real is-maker" data-rbtx-real>
<section class="rbtx-wrap rbtx-rhero">
  <div class="rbtx-rhero-text">
    <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Robots', '/robots/'), array((string) $rbtxR['maker'], (string) $rbtxR['path']))); // phpcs:ignore ?>
    <h1><?php echo $rbtxE($rbtxR['h1']); // phpcs:ignore ?></h1>
    <p class="rbtx-lede"><?php echo $rbtxT($rbtxR['lede']); // phpcs:ignore ?></p>
  </div>
  <?php echo $rbtxFilm((array) $rbtxR['film'], true); // phpcs:ignore ?>
  <ul class="rbtx-tiers is-five">
    <?php foreach ((array) $rbtxR['tiers'] as $rbtxTier) : ?>
      <li><b><?php echo $rbtxE($rbtxTier[0]); // phpcs:ignore ?></b><span><?php echo $rbtxE($rbtxTier[1]); // phpcs:ignore ?></span><small><?php echo $rbtxE($rbtxTier[2]); // phpcs:ignore ?></small></li>
    <?php endforeach; ?>
  </ul>
  <p class="rbtx-fine rbtx-rhero-note"><?php echo $rbtxT($rbtxR['tier_note']); // phpcs:ignore ?></p>
</section>

<nav class="rbtx-rnav" aria-label="On this page"><ul class="rbtx-wrap" data-strip>
  <?php foreach ((array) $rbtxR['nav'] as $rbtxTo) : ?>
    <li><a href="#<?php echo esc_attr((string) $rbtxTo[0]); ?>"><?php echo $rbtxE($rbtxTo[1]); // phpcs:ignore ?></a></li>
  <?php endforeach; ?>
</ul></nav>

<section class="rbtx-wrap rbtx-block" id="models" aria-labelledby="rbtx-models-h">
  <?php $rbtxC = (array) $rbtxR['models']; ?>
  <h2 id="rbtx-models-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2>
  <?php foreach ((array) $rbtxC['p'] as $rbtxOne) : ?><p class="rbtx-body"><?php echo $rbtxT($rbtxOne); // phpcs:ignore ?></p><?php endforeach; ?>
  <?php echo $rbtxTable((array) $rbtxC['head'], (array) $rbtxC['rows'], 'is-line is-money'); // phpcs:ignore ?>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
  <?php echo $rbtxRow((array) $rbtxC['notes']); // phpcs:ignore ?>
</section>

<section class="rbtx-wrap rbtx-block" id="budget" aria-label="Your budget">
  <?php
  $rbtxC = (array) $rbtxR['budget'];
  $rbtxMost = (float) $rbtxC['start'] / (1 + (float) $rbtxC['extra'] / 100);
  $rbtxAll = array_merge($rbtxPriced, (array) $rbtxR['code']);
  usort($rbtxAll, static fn (array $a, array $b): int => $a['price'] <=> $b['price']);
  ?>
  <div class="rbtx-desk" data-budget>
    <div>
      <h2><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2><p><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
      <div class="rbtx-seg" role="group" aria-label="Quick sums"><?php foreach ((array) $rbtxC['quick'] as $rbtxOne) : ?><button type="button" data-quick="<?php echo (int) $rbtxOne; ?>" aria-pressed="<?php echo (int) $rbtxOne === (int) $rbtxC['start'] ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxUsd((float) $rbtxOne)); // phpcs:ignore ?></button><?php endforeach; ?></div>
      <?php echo $rbtxSlide('sum', 'All I can spend', $rbtxUsd((float) $rbtxC['start']), 4000, 45000, 250, (float) $rbtxC['start']) . $rbtxSlide('extra', 'Tax, duty and shipping on top of the price', $rbtxC['extra'] . '%', 0, 80, 1, (float) $rbtxC['extra']); // phpcs:ignore ?>
      <p class="rbtx-say" data-o="next" aria-live="polite"></p>
    </div>
    <div class="rbtx-desk-out"><p class="rbtx-big" data-o="most"><?php echo $rbtxE($rbtxUsd(floor($rbtxMost))); // phpcs:ignore ?></p><p class="rbtx-unit">is left for the robot itself</p>
      <ul class="rbtx-can" data-can><?php foreach ($rbtxAll as $rbtxOne) : ?><li<?php echo $rbtxOne['price'] <= $rbtxMost ? ' class="is-in"' : ''; ?>><b><?php echo $rbtxE($rbtxOne['name']); // phpcs:ignore ?></b><span><?php echo $rbtxE($rbtxUsd((float) $rbtxOne['price'])); // phpcs:ignore ?></span><small><?php echo $rbtxE($rbtxOne['adds']); // phpcs:ignore ?></small></li><?php endforeach; ?></ul></div>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['note']); // phpcs:ignore ?></p>
  </div>
</section>

<section class="rbtx-wrap rbtx-block" id="height" aria-labelledby="rbtx-height-h">
  <?php $rbtxC = (array) $rbtxR['height']; ?>
  <h2 id="rbtx-height-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2><p class="rbtx-body"><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
  <div class="rbtx-size" data-tall>
    <div class="rbtx-line" data-strip><div><img src="<?php echo esc_url(Catalog::asset('img/' . $rbtxR['id'] . '-robots-height.svg')); ?>" width="1160" height="530" alt="<?php echo esc_attr((string) $rbtxC['alt']); ?>" loading="lazy" decoding="async"><svg viewBox="0 0 1160 530" aria-hidden="true" hidden><g data-you><path d=""/></g><text class="n" x="130" data-you-n>You</text><text class="s" x="130" data-you-s>170 cm</text><path class="rule" data-you-line d=""/></svg></div></div>
    <div class="rbtx-size-keys"><?php echo $rbtxSlide('you', 'Your height', '170 cm', 100, 210, 1, 170); // phpcs:ignore ?></div>
    <p class="rbtx-say" data-o="tall" aria-live="polite">Beside a person of 170 cm, the R1 is chest high, and the H2 is a little taller.</p>
  </div>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['note']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-wrap rbtx-block" id="rank" aria-labelledby="rbtx-rank-h">
  <?php $rbtxC = (array) $rbtxR['rank']; ?>
  <h2 id="rbtx-rank-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2><p class="rbtx-body"><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
  <div class="rbtx-rank" data-rank>
    <div class="rbtx-seg" role="group" aria-label="Compare by"><?php foreach ((array) $rbtxR['measures'] as $rbtxIndex => $rbtxOne) : ?><button type="button" data-by="<?php echo esc_attr((string) $rbtxOne[0]); ?>" aria-pressed="<?php echo $rbtxIndex === 0 ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxOne[1]); // phpcs:ignore ?></button><?php endforeach; ?></div>
    <ol data-bars><?php foreach ($rbtxPriced as $rbtxOne) : ?><li><b><?php echo $rbtxE($rbtxOne['name']); // phpcs:ignore ?></b><i style="--w:<?php echo esc_attr((string) round($rbtxOne['price'] / $rbtxTop * 100, 1)); ?>%"></i><span><?php echo $rbtxE($rbtxUsd((float) $rbtxOne['price'])); // phpcs:ignore ?></span></li><?php endforeach; ?></ol>
    <p class="rbtx-say" data-o="lead" aria-live="polite">The R1 AIR costs least.</p>
  </div>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['note']); // phpcs:ignore ?></p>

  <?php $rbtxC = (array) $rbtxR['pair']; $rbtxA = $rbtxLine[1]; $rbtxB = $rbtxLine[2]; ?>
  <div class="rbtx-desk is-light rbtx-gap" data-pair>
    <div><h3><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h3><p><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
      <?php foreach (array('a' => 'First', 'b' => 'Second') as $rbtxKey => $rbtxLabel) : ?><label class="rbtx-pick"><span><?php echo $rbtxE($rbtxLabel); // phpcs:ignore ?></span><select data-side="<?php echo esc_attr($rbtxKey); ?>"><?php foreach ($rbtxLine as $rbtxIndex => $rbtxOne) : ?><option value="<?php echo esc_attr((string) $rbtxOne['k']); ?>"<?php echo $rbtxIndex === ($rbtxKey === 'a' ? 1 : 2) ? ' selected' : ''; ?>><?php echo $rbtxE($rbtxOne['name']); // phpcs:ignore ?></option><?php endforeach; ?></select></label><?php endforeach; ?>
      <p class="rbtx-say" data-o="gap" aria-live="polite">The G1 costs $7,600 more than the R1 and is 9 cm taller.</p></div>
    <div class="rbtx-desk-out"><table class="rbtx-duel"><thead><tr><td></td><th scope="col" data-o="an"><?php echo $rbtxE($rbtxA['name']); // phpcs:ignore ?></th><th scope="col" data-o="bn"><?php echo $rbtxE($rbtxB['name']); // phpcs:ignore ?></th></tr></thead><tbody data-duel2>
      <?php foreach (array('Price' => array($rbtxUsd((float) $rbtxA['price']), $rbtxUsd((float) $rbtxB['price'])), 'Height' => array($rbtxA['h'] . ' cm', $rbtxB['h'] . ' cm'), 'Weight' => array($rbtxA['kg'] . ' kg', $rbtxB['kg'] . ' kg'), 'Joints' => array($rbtxA['dof'], $rbtxB['dof']), 'On one battery' => array('about ' . $rbtxA['hours'] . ' h', 'about ' . $rbtxB['hours'] . ' h'), 'Load on an arm' => array($rbtxA['loadt'], $rbtxB['loadt']), 'Eyes' => array($rbtxA['eyes'], $rbtxB['eyes']), 'Warranty' => array($rbtxA['warranty'], $rbtxB['warranty'])) as $rbtxLabel => $rbtxPair) : ?><tr><th scope="row"><?php echo $rbtxE($rbtxLabel); // phpcs:ignore ?></th><td><?php echo $rbtxE($rbtxPair[0]); // phpcs:ignore ?></td><td><?php echo $rbtxE($rbtxPair[1]); // phpcs:ignore ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </div>
</section>

<section class="rbtx-wrap rbtx-block" id="which" aria-labelledby="rbtx-which-h">
  <h2 id="rbtx-which-h"><?php echo $rbtxE($rbtxR['which']['h']); // phpcs:ignore ?></h2>
  <?php echo $rbtxRow((array) $rbtxR['which']['items']); // phpcs:ignore ?>
</section>

<section class="rbtx-wrap rbtx-block" id="letters" aria-labelledby="rbtx-letters-h">
  <h2 id="rbtx-letters-h"><?php echo $rbtxE($rbtxR['letters']['h']); // phpcs:ignore ?></h2>
  <?php echo $rbtxRow((array) $rbtxR['letters']['rows'], 'rbtx-rows is-wide is-split'); // phpcs:ignore ?>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxR['letters']['src']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-figure" id="shows" aria-labelledby="rbtx-shows-h">
  <div class="rbtx-wrap"><h2 id="rbtx-shows-h"><?php echo $rbtxE($rbtxR['shows']['h']); // phpcs:ignore ?></h2>
    <div class="rbtx-second rbtx-gap"><?php echo $rbtxFilm((array) $rbtxR['film2'], false) . $rbtxRow((array) $rbtxR['shows']['items'], 'rbtx-facts is-two'); // phpcs:ignore ?></div></div>
</section>

<section class="rbtx-wrap rbtx-block" id="arms" aria-labelledby="rbtx-arms-h">
  <?php $rbtxC = (array) $rbtxR['arms']; ?>
  <h2 id="rbtx-arms-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2><p class="rbtx-body"><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
  <?php echo $rbtxTable((array) $rbtxC['head'], (array) $rbtxC['rows'], 'is-line'); // phpcs:ignore ?>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-wrap rbtx-block" id="time" aria-labelledby="rbtx-time-h">
  <h2 id="rbtx-time-h"><?php echo $rbtxE($rbtxR['time']['h']); // phpcs:ignore ?></h2>
  <ol class="rbtx-time"><?php foreach ((array) $rbtxR['time']['items'] as $rbtxOne) : ?><li><small><?php echo $rbtxE($rbtxOne[0]); // phpcs:ignore ?></small><b><?php echo $rbtxE($rbtxOne[1]); // phpcs:ignore ?></b><span><?php echo $rbtxE($rbtxOne[2]); // phpcs:ignore ?></span><a href="<?php echo esc_url((string) $rbtxOne[3]); ?>" aria-label="<?php echo esc_attr('Unitree\'s film of the ' . $rbtxOne[1]); ?>">Unitree's film</a></li><?php endforeach; ?></ol>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxR['time']['src']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-wrap rbtx-block" id="buy" aria-labelledby="rbtx-buy-h">
  <h2 id="rbtx-buy-h"><?php echo $rbtxE($rbtxR['buy']['h']); // phpcs:ignore ?></h2>
  <?php echo $rbtxRow((array) $rbtxR['buy']['items']); // phpcs:ignore ?>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxR['buy']['src']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-wrap rbtx-block" id="faq" aria-labelledby="rbtx-faq-h">
  <h2 id="rbtx-faq-h">Unitree robots: questions and answers</h2>
  <div class="rbtx-faq"><?php foreach ((array) $rbtxR['faq'] as $rbtxOne) : ?><div class="rbtx-qa"><h3><?php echo $rbtxE($rbtxOne['q']); // phpcs:ignore ?></h3><p><?php echo $rbtxE($rbtxOne['a']); // phpcs:ignore ?></p></div><?php endforeach; ?></div>
</section>

<section class="rbtx-wrap rbtx-block" id="sources" aria-labelledby="rbtx-srcs-h">
  <h2 id="rbtx-srcs-h">Sources</h2><p class="rbtx-sub">Read on <?php echo $rbtxE($rbtxRead); // phpcs:ignore ?>. Prices and rules change; look at the seller's page on the day you order. RobbottX is independent and is not connected to Unitree.</p>
  <ul class="rbtx-sources"><?php foreach ((array) $rbtxR['sources'] as $rbtxOne) : ?><li><a href="<?php echo esc_url((string) $rbtxOne[1]); ?>"><?php echo $rbtxE($rbtxOne[0]); // phpcs:ignore ?></a></li><?php endforeach; ?></ul>
  <ul class="rbtx-plinks rbtx-gap">
    <?php foreach (Catalog::reals() as $rbtxOne) : if ($rbtxOne['maker'] !== $rbtxR['maker']) { continue; } ?><li><a href="<?php echo esc_url(home_url((string) $rbtxOne['path'])); ?>"><span class="rbtx-plu"><?php echo $rbtxE($rbtxOne['maker']); // phpcs:ignore ?></span><b><?php echo $rbtxE($rbtxOne['name']); // phpcs:ignore ?></b><span class="rbtx-pld">Price, versions, every joint, battery, remote and SDK.</span></a></li><?php endforeach; ?>
    <li><a href="<?php echo esc_url(home_url('/humanoid-prices/')); ?>"><span class="rbtx-plu">Price guide</span><b>Humanoid robot prices 2026</b><span class="rbtx-pld">23 robots by purpose, and which makers publish a price.</span></a></li>
    <li><a href="<?php echo esc_url(home_url('/robots/')); ?>"><span class="rbtx-plu">RobbottX</span><b>Humanoid robots, part by part</b><span class="rbtx-pld">Our own designs, taken apart down to the bearings and screws.</span></a></li>
  </ul>
</section>
<script type="application/json" data-rbtx-real-data><?php echo is_string($rbtxJson) ? $rbtxJson : '{}'; // phpcs:ignore -- encoded with JSON_HEX_TAG and JSON_HEX_AMP ?></script>
</div>
