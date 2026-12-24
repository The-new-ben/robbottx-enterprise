<?php
/**
 * A robot that is on sale: robbottx.com/robots/<maker>/<model>/
 *
 * The content comes from resources/robots/real/<id>.json. Everything is readable without JavaScript;
 * real.js moves the figure and works out the reader's own numbers.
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
$rbtxFig = (array) $rbtxR['figure'];
$rbtxShort = (string) $rbtxR['short'];
$rbtxCm = (int) $rbtxR['size']['cm'];
$rbtxUsd = static fn ($sum): string => '$' . number_format((float) $sum);
$rbtxOne4 = static function (array $set, string $label) use ($rbtxE, $rbtxT, $rbtxRow): string {
    $keys = '';
    $cards = '';
    foreach ((array) $set['items'] as $index => $item) {
        $keys .= '<button type="button" data-show="' . (int) $index . '" aria-pressed="' . ($index === 0 ? 'true' : 'false') . '">' . $rbtxE($item[0]) . '</button>';
        $cards .= '<div class="rbtx-card1' . ($index === 0 ? ' is-shown' : '') . '" data-card="' . (int) $index . '"><p class="rbtx-mono">' . $rbtxE($item[0]) . '</p><p class="rbtx-big">' . $rbtxE($item[1]) . '</p><p class="rbtx-unit">' . $rbtxT($item[2]) . '</p>' . $rbtxRow((array) $item[3], 'rbtx-rows') . '</div>';
    }

    return '<div class="rbtx-desk is-light rbtx-gap" data-one id="' . esc_attr((string) $set['id']) . '"><div><h3>' . $rbtxE($set['h']) . '</h3><p>' . $rbtxT($set['p']) . '</p><div class="rbtx-seg is-wrap" role="group" aria-label="' . esc_attr($label) . '">' . $keys . '</div></div><div class="rbtx-desk-out" aria-live="polite">' . $cards . '</div><p class="rbtx-fine">' . $rbtxT($set['src']) . '</p></div>';
};
$rbtxMarket = array();
foreach ((array) (Catalog::market()['robots'] ?? array()) as $rbtxOne) {
    $rbtxPlain = static fn (array $pair): string => (string) $pair[0] . ((string) ($pair[1] ?? '') !== '' ? ', ' . str_replace('conv.', 'converted', (string) $pair[1]) : '');
    $rbtxMarket[] = array(
        'id' => (string) $rbtxOne['id'],
        'name' => (string) $rbtxOne['name'],
        'price' => $rbtxOne['truth'] === 'maker' ? (string) $rbtxOne['price'] : 'The maker gives none',
        'h' => str_replace('n/p', 'not published', $rbtxPlain((array) $rbtxOne['height_cm'])),
        'kg' => str_replace('n/p', 'not published', $rbtxPlain((array) $rbtxOne['weight_kg'])),
        'dof' => str_replace('n/p', 'not published', $rbtxPlain((array) $rbtxOne['dof'])),
        'status' => trim($rbtxOne['status'][0] . ' ' . $rbtxOne['status'][1]),
    );
}
$rbtxJson = wp_json_encode(
    array(
        'rig' => $rbtxR['rig'], 'labels' => $rbtxFig['labels'], 'landed' => $rbtxR['landed'], 'needs' => $rbtxR['choose']['needs'], 'rules' => $rbtxR['choose']['rules'], 'short' => $rbtxShort, 'name' => $rbtxR['name'], 'cm' => $rbtxCm, 'rent' => $rbtxR['rent'] ?? null, 'lift' => $rbtxR['lift']['limits'] ?? null, 'others' => $rbtxR['size']['others'],
        'battery' => array('run' => $rbtxR['battery']['run'], 'charge' => $rbtxR['battery']['charge'], 'pack' => $rbtxR['battery']['pack'], 'wh' => $rbtxR['battery']['wh']),
        'acts' => $rbtxR['remote']['acts'], 'lights' => $rbtxR['lights']['items'], 'gestures' => $rbtxR['gestures']['items'], 'errors' => $rbtxR['errors']['sets'], 'market' => $rbtxMarket, 'me' => $rbtxR['id'],
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div class="rbtx-real" data-rbtx-real>
<section class="rbtx-wrap rbtx-rhero">
  <div class="rbtx-rhero-text">
    <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Robots', '/robots/'), array((string) $rbtxR['maker'], (string) $rbtxR['maker_path']), array((string) $rbtxR['short'], (string) $rbtxR['path']))); // phpcs:ignore ?>
    <h1><?php echo $rbtxE($rbtxR['h1']); // phpcs:ignore ?></h1>
    <p class="rbtx-lede"><?php echo $rbtxT($rbtxR['lede']); // phpcs:ignore ?></p>
  </div>
  <?php echo $rbtxFilm((array) $rbtxR['film'], true); // phpcs:ignore ?>
  <ul class="rbtx-tiers<?php echo count((array) $rbtxR['tiers']) === 4 ? ' is-four' : ''; ?>">
    <?php foreach ((array) $rbtxR['tiers'] as $rbtxTier) : ?>
      <li><b><?php echo $rbtxE($rbtxTier[0]); // phpcs:ignore ?></b><span><?php echo $rbtxE($rbtxTier[1]); // phpcs:ignore ?></span><small><?php echo $rbtxE($rbtxTier[2]); // phpcs:ignore ?></small></li>
    <?php endforeach; ?>
  </ul>
  <?php echo View::numbers((array) $rbtxR['numbers']); // phpcs:ignore ?>
  <p class="rbtx-fine rbtx-rhero-note"><?php echo $rbtxT($rbtxR['tier_note']); // phpcs:ignore ?></p>
</section>

<nav class="rbtx-rnav" aria-label="On this page"><ul class="rbtx-wrap" data-strip>
  <?php foreach (array('price' => 'Price', 'versions' => 'Versions', 'figure' => 'Joints', 'can' => 'What it can do', 'size' => 'Size', 'battery' => 'Battery life', 'start' => 'First hour', 'sdk' => 'SDK', 'review' => 'Review', 'versus' => (string) $rbtxR['versus']['nav'], 'buy' => 'Where to buy') as $rbtxTo => $rbtxLabel) : ?>
    <li><a href="#<?php echo esc_attr($rbtxTo); ?>"><?php echo $rbtxE($rbtxLabel); // phpcs:ignore ?></a></li>
  <?php endforeach; ?>
</ul></nav>

<section class="rbtx-wrap rbtx-block rbtx-three" aria-label="In short">
  <?php foreach ((array) $rbtxR['short_lists'] as $rbtxList) : ?>
    <div class="<?php echo esc_attr((string) $rbtxList[1]); ?>"><h2><?php echo $rbtxE($rbtxList[0]); // phpcs:ignore ?></h2><ul>
      <?php foreach ((array) $rbtxList[2] as $rbtxLine) : ?><li><?php echo $rbtxE($rbtxLine); // phpcs:ignore ?></li><?php endforeach; ?>
    </ul></div>
  <?php endforeach; ?>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxR['short_src']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-wrap rbtx-block" id="price" aria-labelledby="rbtx-price-h">
  <?php $rbtxP = (array) $rbtxR['price']; ?>
  <h2 id="rbtx-price-h"><?php echo $rbtxE($rbtxP['h']); // phpcs:ignore ?></h2>
  <?php foreach ((array) $rbtxP['p'] as $rbtxLine) : ?><p class="rbtx-body"><?php echo $rbtxT($rbtxLine); // phpcs:ignore ?></p><?php endforeach; ?>
  <?php echo $rbtxTable((array) $rbtxP['head'], (array) $rbtxP['rows'], 'is-price'); // phpcs:ignore ?>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxP['src']); // phpcs:ignore ?></p>

  <?php $rbtxL = (array) $rbtxR['landed']; $rbtxAt = (int) ($rbtxL['at'] ?? 1); ?>
  <div class="rbtx-desk" data-landed id="landed">
    <div>
      <h3><?php echo $rbtxE($rbtxL['h']); // phpcs:ignore ?></h3>
      <p><?php echo $rbtxT($rbtxL['p']); // phpcs:ignore ?></p>
      <div class="rbtx-seg" role="group" aria-label="Version">
        <?php foreach ((array) $rbtxL['versions'] as $rbtxIndex => $rbtxV) : ?><button type="button" data-pick="<?php echo esc_attr((string) $rbtxV[0]); ?>" aria-pressed="<?php echo $rbtxIndex === $rbtxAt ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxV[1]); // phpcs:ignore ?></button><?php endforeach; ?>
      </div>
      <?php
      echo $rbtxSlide('ship', 'Shipping', '$0', 0, 2500, 25, 0) // phpcs:ignore
          . $rbtxSlide('duty', 'Customs duty', '0%', 0, 60, 0.5, 0)
          . $rbtxSlide('tax', 'Sales tax or VAT', '0%', 0, 27, 0.5, 0)
          . $rbtxSlide('fees', 'Clearance and other fees', '$0', 0, 1000, 10, 0)
          . $rbtxSlide('packs', 'Spare batteries at ' . $rbtxUsd($rbtxL['pack']), '0', 0, 6, 1, 0);
      ?>
    </div>
    <div class="rbtx-desk-out" aria-live="polite">
      <p class="rbtx-big" data-o="total"><?php echo $rbtxE($rbtxUsd($rbtxL['versions'][$rbtxAt][2])); // phpcs:ignore ?></p><p class="rbtx-unit" data-o="say">at your door</p>
      <div class="rbtx-stack" data-stack aria-hidden="true"></div>
      <dl class="rbtx-rows"><?php echo $rbtxOut('robot', 'Robot', $rbtxUsd($rbtxL['versions'][$rbtxAt][2])) . $rbtxOut('ship2', 'Shipping and fees', '$0') . $rbtxOut('duty2', 'Duty', '$0') . $rbtxOut('tax2', 'Tax', '$0') . $rbtxOut('packs2', 'Batteries', '$0'); // phpcs:ignore ?></dl>
      <p class="rbtx-say" data-o="against"><?php echo $rbtxE($rbtxL['dealer'] . ' asks ' . $rbtxUsd($rbtxL['versions'][$rbtxAt][3]) . ' before tax and freight, ' . $rbtxUsd($rbtxL['versions'][$rbtxAt][3] - $rbtxL['versions'][$rbtxAt][2]) . ' more.'); // phpcs:ignore ?></p>
    </div>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxL['note']); // phpcs:ignore ?></p>
  </div>

  <?php if (isset($rbtxR['rent'])) : $rbtxC = (array) $rbtxR['rent']; $rbtxFirst = (array) $rbtxC['start']; ?>
  <div class="rbtx-desk" data-rent id="rent">
    <div><h3><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h3><p><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
      <div class="rbtx-seg" role="group" aria-label="Robot to compare with"><?php foreach ((array) $rbtxC['versions'] as $rbtxIndex => $rbtxV) : ?><button type="button" data-pick="<?php echo (int) $rbtxIndex; ?>" aria-pressed="<?php echo $rbtxIndex === 0 ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxV[0]); // phpcs:ignore ?></button><?php endforeach; ?></div>
      <?php echo $rbtxSlide('days', 'Days a year you need it', (string) $rbtxFirst['days'], 1, 60, 1, $rbtxFirst['days']) . $rbtxSlide('rate', 'Rent for one day', $rbtxUsd($rbtxFirst['rate']), 100, 10000, 100, $rbtxFirst['rate']) . $rbtxSlide('years', 'Years', (string) $rbtxFirst['years'], 1, 5, 1, $rbtxFirst['years']) . $rbtxSlide('care', 'Repairs and care, a year', $rbtxFirst['care'] . '%', 0, 40, 1, $rbtxFirst['care']); // phpcs:ignore ?></div>
    <div class="rbtx-desk-out" aria-live="polite"><p class="rbtx-big" data-o="verdict"><?php echo $rbtxE($rbtxC['first'][0]); // phpcs:ignore ?></p><p class="rbtx-unit" data-o="why"><?php echo $rbtxE($rbtxC['first'][1]); // phpcs:ignore ?></p>
      <svg class="rbtx-even" viewBox="0 0 480 204" data-chart aria-hidden="true"></svg><p class="rbtx-key" aria-hidden="true"><i class="is-hire"></i>renting <i class="is-own"></i>owning</p>
      <dl class="rbtx-rows"><?php echo $rbtxOut('renting', 'Renting', $rbtxC['first'][2]) . $rbtxOut('owning', 'Owning', $rbtxC['first'][3]) . $rbtxOut('even', 'Both cost the same at', $rbtxC['first'][4]); // phpcs:ignore ?></dl></div>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
  </div>
  <?php endif; ?>

  <div class="rbtx-two rbtx-gap">
    <div><h3><?php echo $rbtxE($rbtxR['box']['h']); // phpcs:ignore ?></h3><?php echo $rbtxRow((array) $rbtxR['box']['rows'], 'rbtx-rows'); // phpcs:ignore ?><p class="rbtx-fine"><?php echo $rbtxT($rbtxR['box']['src']); // phpcs:ignore ?></p></div>
    <div><h3><?php echo $rbtxE($rbtxR['used']['h']); // phpcs:ignore ?></h3><p class="rbtx-body"><?php echo $rbtxT($rbtxR['used']['p']); // phpcs:ignore ?></p></div>
  </div>
  <?php if (isset($rbtxR['machine'])) { echo $rbtxOne4((array) $rbtxR['machine'], 'Machine type'); } // phpcs:ignore ?>
</section>

<section class="rbtx-wrap rbtx-block" id="versions" aria-labelledby="rbtx-ver-h">
  <?php $rbtxV = (array) $rbtxR['versions']; ?>
  <div class="rbtx-desk is-light" data-choose>
    <div>
      <h2><?php echo $rbtxE($rbtxR['choose']['h']); // phpcs:ignore ?></h2>
      <p><?php echo $rbtxT($rbtxR['choose']['p']); // phpcs:ignore ?></p>
      <div class="rbtx-ticks"><?php foreach ((array) $rbtxR['choose']['needs'] as $rbtxNeed) : ?><label><input type="checkbox" value="<?php echo esc_attr((string) $rbtxNeed[0]); ?>"<?php echo $rbtxNeed[2] ? ' checked' : ''; ?>> <?php echo $rbtxE($rbtxNeed[1]); // phpcs:ignore ?></label><?php endforeach; ?></div>
    </div>
    <div class="rbtx-desk-out" aria-live="polite"><?php $rbtxLast = (array) $rbtxR['choose']['rules'][count((array) $rbtxR['choose']['rules']) - 1]; ?><p class="rbtx-big" data-o="pick"><?php echo $rbtxE($rbtxLast[2]); // phpcs:ignore ?></p><p class="rbtx-unit" data-o="cost"><?php echo $rbtxE($rbtxLast[3]); // phpcs:ignore ?></p><p class="rbtx-say" data-o="why"><?php echo $rbtxE($rbtxLast[4]); // phpcs:ignore ?></p>
      <table class="rbtx-duel is-marks" data-marks><thead><tr><?php foreach ((array) $rbtxR['choose']['head'] as $rbtxIndex => $rbtxCol) : ?><?php echo $rbtxCol === '' ? '<td></td>' : '<th scope="col"' . ($rbtxIndex === 1 ? ' class="is-pick"' : '') . '>' . $rbtxE($rbtxCol) . '</th>'; // phpcs:ignore ?><?php endforeach; ?></tr></thead><tbody><?php foreach ((array) $rbtxR['choose']['needs'] as $rbtxNeed) : ?><tr data-need="<?php echo esc_attr((string) $rbtxNeed[0]); ?>"<?php echo $rbtxNeed[2] ? ' class="is-on"' : ''; ?>><th scope="row"><?php echo $rbtxE($rbtxNeed[1]); // phpcs:ignore ?></th><?php foreach ((array) $rbtxR['choose']['marks'][$rbtxNeed[0]] as $rbtxIndex => $rbtxMark) : ?><td class="<?php echo $rbtxMark === 'no' ? 'is-no' : 'is-yes'; ?><?php echo $rbtxIndex === 0 ? ' is-pick' : ''; ?>"><?php echo $rbtxE($rbtxMark); // phpcs:ignore ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
  </div>
  <h2 id="rbtx-ver-h" class="rbtx-gap"><?php echo $rbtxE($rbtxV['h']); // phpcs:ignore ?></h2>
  <?php echo $rbtxTable((array) $rbtxV['head'], (array) $rbtxV['rows'], count((array) $rbtxV['head']) > 4 ? 'is-versions is-five' : 'is-versions'); // phpcs:ignore ?>
  <p class="rbtx-callout is-red"><span class="rbtx-cf">CONFLICT</span> <?php echo $rbtxT($rbtxV['conflict']); // phpcs:ignore ?></p>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxV['src']); // phpcs:ignore ?></p>
  <div class="rbtx-two rbtx-gap">
    <div><h3><?php echo $rbtxE($rbtxV['codes_h']); // phpcs:ignore ?></h3><?php echo $rbtxRow((array) $rbtxV['codes'], 'rbtx-rows'); // phpcs:ignore ?><p class="rbtx-fine"><?php echo $rbtxT($rbtxV['codes_src']); // phpcs:ignore ?></p></div>
    <div><h3><?php echo $rbtxE($rbtxV['legless_h']); // phpcs:ignore ?></h3><p class="rbtx-body"><?php echo $rbtxT($rbtxV['legless']); // phpcs:ignore ?></p></div>
  </div>
  <?php if (isset($rbtxR['hands'])) { echo $rbtxOne4((array) $rbtxR['hands'], 'Hand'); } // phpcs:ignore ?>
</section>

<section class="rbtx-figure" id="figure" aria-labelledby="rbtx-fig-h">
  <div class="rbtx-wrap">
    <div class="rbtx-fig-head"><h2 id="rbtx-fig-h"><?php echo $rbtxE($rbtxFig['h']); // phpcs:ignore ?></h2><p><?php echo $rbtxT($rbtxFig['p']); // phpcs:ignore ?></p></div>
    <div class="rbtx-fig" data-fig>
      <div class="rbtx-fig-stage">
        <img src="<?php echo esc_url(Catalog::asset('img/' . $rbtxR['id'] . '-figure.svg')); ?>" width="600" height="640" alt="The <?php echo esc_attr((string) $rbtxR['name']); ?> drawn to scale from its joint file, <?php echo $rbtxCm; ?> cm tall" loading="lazy" decoding="async">
        <svg viewBox="0 0 600 640" hidden role="img" aria-label="The <?php echo esc_attr((string) $rbtxR['name']); ?>, drawn from its joint file"></svg>
        <div class="rbtx-seg is-poses" role="group" aria-label="Pose"><?php $rbtxFirst = true; foreach (array_keys((array) $rbtxR['rig']['poses']) as $rbtxPose) : ?><button type="button" data-pose="<?php echo esc_attr((string) $rbtxPose); ?>" aria-pressed="<?php echo $rbtxFirst ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxPose); // phpcs:ignore ?></button><?php $rbtxFirst = false; endforeach; ?></div>
      </div>
      <div class="rbtx-fig-panel">
        <div class="rbtx-seg" role="group" aria-label="Version"><button type="button" data-air="0" aria-pressed="true"><?php echo $rbtxE($rbtxFig['versions'][0]); // phpcs:ignore ?></button><button type="button" data-air="1" aria-pressed="false"><?php echo $rbtxE($rbtxFig['versions'][1]); // phpcs:ignore ?></button></div>
        <label class="rbtx-pick"><span>Joint</span><select data-joint></select></label>
        <?php echo $rbtxSlide('angle', 'Angle', '0°', -180, 180, 1, 0) . $rbtxSlide('load', 'Weight in each fist', '0 kg', 0, 5, 0.25, 0) . $rbtxSlide('turn', 'Turn the robot', '28°', -180, 180, 1, 28); // phpcs:ignore ?>
        <p class="rbtx-big" data-o="nm">0 N·m</p><p class="rbtx-unit" data-o="what">to hold this joint still</p>
        <div class="rbtx-meter" aria-hidden="true"><i data-bar></i></div>
        <dl class="rbtx-rows" aria-live="polite"><?php echo $rbtxOut('range', 'Range') . $rbtxOut('limit', 'Limit in the file') . $rbtxOut('speed', 'Top speed') . $rbtxOut('mass', 'Weight it carries') . $rbtxOut('reach', 'Fists above the floor') . $rbtxOut('stands', 'On its feet like this'); // phpcs:ignore ?></dl>
        <button type="button" class="rbtx-btn" data-reset>Stand it straight again</button>
      </div>
    </div>
    <?php echo $rbtxRow((array) $rbtxFig['facts'], 'rbtx-facts is-four'); // phpcs:ignore ?>
    <details class="rbtx-ask"><summary><?php echo $rbtxE($rbtxFig['table_h']); // phpcs:ignore ?></summary><?php echo $rbtxTable((array) $rbtxFig['head'], (array) $rbtxFig['rows'], 'is-joints'); // phpcs:ignore ?></details>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxFig['note']); // phpcs:ignore ?></p>
  </div>
</section>

<section class="rbtx-wrap rbtx-block" id="can" aria-labelledby="rbtx-can-h">
  <?php if (isset($rbtxR['lift'])) : $rbtxC = (array) $rbtxR['lift']; ?>
  <div class="rbtx-desk is-lift" data-lift id="lift">
    <div><h3><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h3><p><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
      <div class="rbtx-seg is-wrap" role="group" aria-label="Thing to hold"><?php foreach ((array) $rbtxC['things'] as $rbtxIndex => $rbtxOne) : ?><button type="button" data-thing="<?php echo esc_attr((string) $rbtxOne[1]); ?>" aria-pressed="<?php echo $rbtxIndex === $rbtxC['at'] ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxOne[0]); // phpcs:ignore ?></button><?php endforeach; ?></div>
      <?php echo $rbtxSlide('kg', 'Weight in one fist', $rbtxC['things'][$rbtxC['at']][1] . ' kg', 0, 8, 0.05, $rbtxC['things'][$rbtxC['at']][1]); // phpcs:ignore ?></div>
    <div class="rbtx-desk-out" aria-live="polite"><p class="rbtx-big" data-o="verdict"><?php echo $rbtxE($rbtxC['first'][0]); // phpcs:ignore ?></p><p class="rbtx-unit" data-o="why"><?php echo $rbtxE($rbtxC['first'][1]); // phpcs:ignore ?></p><ul class="rbtx-arms" data-arms><?php foreach ((array) $rbtxC['first'][2] as $rbtxLine) : ?><li><b><?php echo $rbtxE($rbtxLine[0]); // phpcs:ignore ?></b><span><?php echo $rbtxE($rbtxLine[1]); // phpcs:ignore ?></span></li><?php endforeach; ?></ul></div>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
  </div>
  <?php endif; ?>
  <h2 id="rbtx-can-h"<?php echo isset($rbtxR['lift']) ? ' class="rbtx-gap"' : ''; ?>><?php echo $rbtxE($rbtxR['can']['h']); // phpcs:ignore ?></h2>
  <div class="rbtx-faq rbtx-cans"><?php foreach ((array) $rbtxR['can']['items'] as $rbtxItem) : ?><div class="rbtx-qa"><h3><?php echo $rbtxE($rbtxItem[0]); // phpcs:ignore ?></h3><p><?php echo $rbtxT($rbtxItem[1]); // phpcs:ignore ?></p></div><?php endforeach; ?></div>
</section>

<section class="rbtx-wrap rbtx-block" id="size" aria-labelledby="rbtx-size-h">
  <?php $rbtxS = (array) $rbtxR['size']; ?>
  <h2 id="rbtx-size-h"><?php echo $rbtxE($rbtxS['h']); // phpcs:ignore ?></h2><p class="rbtx-body"><?php echo $rbtxT($rbtxS['p']); // phpcs:ignore ?></p>
  <div class="rbtx-size" data-size>
    <div class="rbtx-size-scene"><svg viewBox="0 0 1160 520" hidden role="img" aria-label="The <?php echo $rbtxE($rbtxShort); // phpcs:ignore ?> beside a person, a door and a worktop, to scale"></svg></div>
    <div class="rbtx-size-keys">
      <?php echo $rbtxSlide('me', 'Your height', '170 cm', 100, 210, 1, 170); // phpcs:ignore ?>
      <div><div class="rbtx-seg" role="group" aria-label="Pose of the <?php echo $rbtxE($rbtxShort); // phpcs:ignore ?>"><button type="button" data-do="Stand" aria-pressed="true">Standing</button><button type="button" data-do="Reach up" aria-pressed="false">Reaching up</button><button type="button" data-do="Hold a box" aria-pressed="false">Holding</button></div></div>
      <div><div class="rbtx-seg" role="group" aria-label="Other robots"><?php foreach ((array) $rbtxS['others'] as $rbtxIndex => $rbtxO) : ?><button type="button" data-other="<?php echo esc_attr((string) $rbtxO[0]); ?>" aria-pressed="<?php echo $rbtxIndex === 0 ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxO[1]); // phpcs:ignore ?></button><?php endforeach; ?></div></div>
    </div>
    <p class="rbtx-say" data-o="size" aria-live="polite"><?php echo $rbtxE($rbtxS['first']); // phpcs:ignore ?></p>
  </div>
  <?php echo $rbtxRow((array) $rbtxS['facts']); // phpcs:ignore ?><p class="rbtx-fine"><?php echo $rbtxT($rbtxS['note']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-wrap rbtx-block" id="battery" aria-labelledby="rbtx-bat-h">
  <?php $rbtxB = (array) $rbtxR['battery']; ?>
  <div class="rbtx-desk" data-batt>
    <div>
      <h2 id="rbtx-bat-h"><?php echo $rbtxE($rbtxB['h']); // phpcs:ignore ?></h2><p><?php echo $rbtxT($rbtxB['p']); // phpcs:ignore ?></p>
      <?php echo $rbtxSlide('hours', 'Hours on its feet', '4 h', 1, 12, 0.5, 4) . $rbtxSlide('run', 'Minutes on one pack', $rbtxB['run'] . ' min', $rbtxB['span'][0], $rbtxB['span'][1], 5, $rbtxB['run']) . $rbtxSlide('swap', 'Minutes for each swap', '5 min', 2, 20, 1, 5) . $rbtxSlide('chargers', 'Chargers', '1', 1, 4, 1, 1); // phpcs:ignore ?>
    </div>
    <div class="rbtx-desk-out"><p class="rbtx-big" data-o="packs"><?php echo $rbtxE($rbtxB['first'][0]); // phpcs:ignore ?></p><p class="rbtx-unit" data-o="spend"><?php echo $rbtxE($rbtxB['first'][1]); // phpcs:ignore ?></p>
      <div class="rbtx-day" data-day aria-hidden="true"></div>
      <dl class="rbtx-rows" aria-live="polite"><?php echo $rbtxOut('swaps', 'Swaps in the day') . $rbtxOut('rest', 'Time lost to swaps') . $rbtxOut('kwh', 'Electricity') . $rbtxOut('less', 'With one more charger'); // phpcs:ignore ?></dl></div>
  </div>
  <?php echo $rbtxRow((array) $rbtxB['facts']); // phpcs:ignore ?><p class="rbtx-fine"><?php echo $rbtxT($rbtxB['src']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-wrap rbtx-block" id="start" aria-labelledby="rbtx-start-h">
  <?php $rbtxQ = (array) $rbtxR['start']; ?>
  <h2 id="rbtx-start-h"><?php echo $rbtxE($rbtxQ['h']); // phpcs:ignore ?></h2><p class="rbtx-body"><?php echo $rbtxT($rbtxQ['p']); // phpcs:ignore ?></p>
  <ol class="rbtx-steps"><?php foreach ((array) $rbtxQ['steps'] as $rbtxStep) : ?><li><b><?php echo $rbtxE($rbtxStep[0]); // phpcs:ignore ?></b><span><?php echo $rbtxE($rbtxStep[1]); // phpcs:ignore ?></span></li><?php endforeach; ?></ol>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxQ['src']); // phpcs:ignore ?></p>

  <?php $rbtxC = (array) $rbtxR['remote']; ?>
  <div class="rbtx-desk is-light rbtx-gap" data-remote id="remote">
    <div><h3><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h3><p><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
      <ul class="rbtx-acts"><?php foreach ((array) $rbtxC['acts'] as $rbtxIndex => $rbtxAct) : ?><li><button type="button" data-act="<?php echo (int) $rbtxIndex; ?>" aria-pressed="<?php echo $rbtxIndex === 1 ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxAct[0]); // phpcs:ignore ?> <kbd><?php echo $rbtxE(implode(' ', (array) $rbtxAct[1]) . ' + ' . $rbtxAct[2]); // phpcs:ignore ?></kbd></button></li><?php endforeach; ?></ul></div>
    <div class="rbtx-desk-out"><div class="rbtx-pad" data-pad></div><p class="rbtx-say" data-o="act" aria-live="polite"><?php echo $rbtxE('Hold ' . implode(' and ', (array) $rbtxC['acts'][1][1]) . ', then press ' . $rbtxC['acts'][1][2] . '. ' . $rbtxC['acts'][1][3]); // phpcs:ignore ?></p><p class="rbtx-callout is-red"><?php echo $rbtxT($rbtxC['stop']); // phpcs:ignore ?></p></div>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
  </div>

  <?php $rbtxC = (array) $rbtxR['lights']; ?>
  <div class="rbtx-lights rbtx-gap" data-lights id="lights">
    <h3><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h3>
    <ul><?php foreach ((array) $rbtxC['items'] as $rbtxOne) : ?><li><i style="--c:<?php echo esc_attr((string) $rbtxOne[1]); ?>"<?php echo $rbtxOne[2] ? ' class="is-breath"' : ''; ?> aria-hidden="true"></i><small><?php echo $rbtxE($rbtxOne[0]); // phpcs:ignore ?></small><b><?php echo $rbtxE($rbtxOne[3]); // phpcs:ignore ?></b><span><?php echo $rbtxE($rbtxOne[4]); // phpcs:ignore ?></span></li><?php endforeach; ?></ul>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
  </div>
</section>

<section class="rbtx-wrap rbtx-block" id="gestures" aria-labelledby="rbtx-ges-h">
  <?php $rbtxC = (array) $rbtxR['gestures']; ?>
  <h2 id="rbtx-ges-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2><p class="rbtx-body"><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
  <div class="rbtx-gest" data-gest>
    <ul class="rbtx-gest-list"><?php foreach ((array) $rbtxC['items'] as $rbtxOne) : ?><li><button type="button" data-g="<?php echo (int) $rbtxOne[0]; ?>"><b><?php echo $rbtxE($rbtxOne[1]); // phpcs:ignore ?></b><small><?php echo $rbtxE('no. ' . $rbtxOne[0] . ($rbtxOne[2] === null ? '' : ' · ' . number_format((float) $rbtxOne[2], 1) . ' s') . ($rbtxOne[3] ? ' · holds' : '')); // phpcs:ignore ?></small></button></li><?php endforeach; ?></ul>
    <div class="rbtx-desk-out"><p class="rbtx-big" data-o="secs"><?php echo $rbtxC['items'][0][2] === null ? 'A row' : '0 s'; // phpcs:ignore ?></p><p class="rbtx-unit" data-o="row">Tap a gesture to begin.</p><ol data-list></ol><pre><code data-o="gcode"></code></pre><p class="rbtx-actions"><button type="button" class="rbtx-btn" data-undo>Take back the last</button><button type="button" class="rbtx-btn is-dark" data-copy="gcode">Copy the code</button></p></div>
  </div>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
</section>

<section class="rbtx-wrap rbtx-block" id="sdk" aria-labelledby="rbtx-sdk-h">
  <?php $rbtxC = (array) $rbtxR['dev']; ?>
  <h2 id="rbtx-sdk-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2>
  <?php foreach ((array) $rbtxC['p'] as $rbtxLine) : ?><p class="rbtx-body"><?php echo $rbtxT($rbtxLine); // phpcs:ignore ?></p><?php endforeach; ?>
  <?php echo $rbtxRow((array) $rbtxC['levels'], 'rbtx-facts is-two') . $rbtxRow((array) $rbtxC['specs'], 'rbtx-rows is-wide is-split'); // phpcs:ignore ?>
  <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>

  <?php $rbtxC = (array) $rbtxR['move']; ?>
  <div class="rbtx-desk is-deep rbtx-gap" data-move>
    <div><h3><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h3><p><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
      <?php echo $rbtxSlide('vx', 'Forward', '0.5 m/s', -0.8, 1.5, 0.1, 0.5) . $rbtxSlide('vy', 'Sideways, left', '0 m/s', -0.5, 0.5, 0.1, 0) . $rbtxSlide('w', 'Turning left', '30°/s', -90, 90, 5, 30) . $rbtxSlide('secs', 'For', '6 s', 1, 20, 1, 6); // phpcs:ignore ?></div>
    <div class="rbtx-desk-out"><svg viewBox="0 0 480 300" data-map role="img" aria-label="The path of the robot from above"></svg><p class="rbtx-say" data-o="path" aria-live="polite"></p>
      <div class="rbtx-seg" role="group" aria-label="Language"><button type="button" data-lang="py" aria-pressed="true">Python</button><button type="button" data-lang="cpp" aria-pressed="false">C++</button></div>
      <pre><code data-o="mcode"></code></pre><p class="rbtx-actions"><button type="button" class="rbtx-btn" data-copy="mcode">Copy the code</button></p></div>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['note']); // phpcs:ignore ?></p>
  </div>

  <?php $rbtxC = (array) $rbtxR['errors']; ?>
  <div class="rbtx-desk is-light rbtx-gap" data-err id="errors">
    <div><h3><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h3><p><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
      <div class="rbtx-seg" role="group" aria-label="Where the code came from"><?php foreach ((array) $rbtxC['sets'] as $rbtxIndex => $rbtxSet) : ?><button type="button" data-set="<?php echo (int) $rbtxIndex; ?>" aria-pressed="<?php echo $rbtxIndex === 0 ? 'true' : 'false'; ?>"><?php echo $rbtxE($rbtxSet[1]); // phpcs:ignore ?></button><?php endforeach; ?></div>
      <label class="rbtx-code"><span>Error code</span><input type="text" data-hex value="<?php echo esc_attr((string) $rbtxC['start']); ?>" autocomplete="off" spellcheck="false" maxlength="20"></label></div>
    <div class="rbtx-desk-out" aria-live="polite"><p class="rbtx-big" data-o="n"><?php echo count((array) $rbtxC['first']); ?> faults</p><ul class="rbtx-faults" data-faults><?php foreach ((array) $rbtxC['first'] as $rbtxBit) : ?><li><code><?php echo $rbtxE($rbtxBit[0]); // phpcs:ignore ?></code> <?php echo $rbtxE($rbtxBit[1]); // phpcs:ignore ?></li><?php endforeach; ?></ul></div>
    <p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
  </div>
  <details class="rbtx-ask"><summary>All <?php echo $rbtxE($rbtxShort); // phpcs:ignore ?> error codes</summary><div class="rbtx-codes3"><?php foreach ((array) $rbtxC['sets'] as $rbtxSet) : ?><div><h3><?php echo $rbtxE($rbtxSet[1]); // phpcs:ignore ?></h3><ul class="rbtx-faults"><?php foreach ((array) $rbtxSet[2] as $rbtxBit) : ?><li><code><?php echo esc_html('0x' . strtoupper(dechex(1 << (int) $rbtxBit[0]))); ?></code> <?php echo $rbtxE($rbtxBit[1]); // phpcs:ignore ?></li><?php endforeach; ?></ul></div><?php endforeach; ?></div></details>
</section>

<section class="rbtx-wrap rbtx-block" id="review" aria-labelledby="rbtx-rev-h">
  <?php $rbtxC = (array) $rbtxR['reports']; ?>
  <h2 id="rbtx-rev-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2><p class="rbtx-body"><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
  <div class="rbtx-reports<?php echo count((array) $rbtxC['items']) === 6 ? ' is-six' : ''; ?>"><?php foreach ((array) $rbtxC['items'] as $rbtxOne) : ?><article><h3><?php echo $rbtxE($rbtxOne[0]); // phpcs:ignore ?></h3><p class="rbtx-mono"><?php echo $rbtxE($rbtxOne[1]); // phpcs:ignore ?></p><p><?php echo $rbtxT($rbtxOne[2]); // phpcs:ignore ?></p><p><a href="<?php echo esc_url((string) $rbtxOne[3]); ?>"><?php echo $rbtxE($rbtxOne[4]); // phpcs:ignore ?></a></p></article><?php endforeach; ?></div>
  <p class="rbtx-body"><?php echo $rbtxT($rbtxC['more']); // phpcs:ignore ?></p>
  <h3 class="rbtx-gap"><?php echo $rbtxE($rbtxC['verdict_h']); // phpcs:ignore ?></h3><?php echo $rbtxRow((array) $rbtxC['verdict'], 'rbtx-facts is-verdict'); // phpcs:ignore ?>
  <?php if (isset($rbtxR['film2'])) : ?><div class="rbtx-gap rbtx-second"><?php echo $rbtxFilm((array) $rbtxR['film2'], false); // phpcs:ignore ?><div><h3><?php echo $rbtxE($rbtxR['warranty']['h']); // phpcs:ignore ?></h3><?php echo $rbtxRow((array) $rbtxR['warranty']['items'], 'rbtx-rows is-wide'); // phpcs:ignore ?><p class="rbtx-fine"><?php echo $rbtxT($rbtxR['warranty']['src']); // phpcs:ignore ?></p></div></div><?php endif; ?>
</section>

<section class="rbtx-wrap rbtx-block" id="security" aria-labelledby="rbtx-sec-h">
  <h2 id="rbtx-sec-h"><?php echo $rbtxE($rbtxR['security']['h']); // phpcs:ignore ?></h2>
  <?php echo $rbtxRow((array) $rbtxR['security']['items'], 'rbtx-facts is-two'); // phpcs:ignore ?>
  <div class="rbtx-callout is-red"><h3>Around the robot</h3><ul><?php foreach ((array) $rbtxR['safety'] as $rbtxLine) : ?><li><?php echo $rbtxE($rbtxLine); // phpcs:ignore ?></li><?php endforeach; ?></ul><p class="rbtx-fine"><?php echo $rbtxT($rbtxR['safety_src']); // phpcs:ignore ?></p></div>
</section>

<section class="rbtx-wrap rbtx-block" id="versus" aria-labelledby="rbtx-vs-h">
  <?php $rbtxC = (array) $rbtxR['versus']; ?>
  <h2 id="rbtx-vs-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2>
  <?php echo $rbtxTable((array) $rbtxC['head'], (array) $rbtxC['rows'], 'is-versions'); // phpcs:ignore ?><p class="rbtx-fine"><?php echo $rbtxT($rbtxC['src']); // phpcs:ignore ?></p>
  <?php echo $rbtxRow((array) $rbtxC['p']); // phpcs:ignore ?>
  <div class="rbtx-desk is-light rbtx-gap" data-cmp>
    <div><h3><?php echo $rbtxE($rbtxR['compare']['h']); // phpcs:ignore ?></h3><p><?php echo $rbtxT($rbtxR['compare']['p']); // phpcs:ignore ?></p><label class="rbtx-pick"><span>The other robot</span><select data-other-robot><?php foreach ($rbtxMarket as $rbtxOne) : if ($rbtxOne['id'] === $rbtxR['id']) { continue; } ?><option value="<?php echo esc_attr($rbtxOne['id']); ?>"<?php echo $rbtxOne['id'] === '1x-neo' ? ' selected' : ''; ?>><?php echo $rbtxE($rbtxOne['name']); // phpcs:ignore ?></option><?php endforeach; ?></select></label>
      <p class="rbtx-fine">Heights, weights and prices from our <a href="<?php echo esc_url(home_url('/humanoid-prices/')); ?>">humanoid robot price guide</a>, where each has its source.</p></div>
    <div class="rbtx-desk-out" aria-live="polite"><table class="rbtx-duel"><thead><tr><td></td><th scope="col"><?php echo $rbtxE($rbtxR['name']); // phpcs:ignore ?></th><th scope="col" data-o="cname">1X NEO</th></tr></thead><tbody data-duel></tbody></table></div>
  </div>
</section>

<section class="rbtx-wrap rbtx-block" id="buy" aria-labelledby="rbtx-buy-h">
  <?php $rbtxC = (array) $rbtxR['buy']; ?>
  <h2 id="rbtx-buy-h"><?php echo $rbtxE($rbtxC['h']); // phpcs:ignore ?></h2><p class="rbtx-body"><?php echo $rbtxT($rbtxC['p']); // phpcs:ignore ?></p>
  <ul class="rbtx-plinks <?php echo count((array) $rbtxC['items']) === 6 ? 'is-six' : 'is-four'; ?>"><?php foreach ((array) $rbtxC['items'] as $rbtxOne) : ?><li><a href="<?php echo esc_url((string) $rbtxOne[3]); ?>" rel="noopener"><span class="rbtx-plu"><?php echo $rbtxE($rbtxOne[1]); // phpcs:ignore ?></span><b><?php echo $rbtxE($rbtxOne[0]); // phpcs:ignore ?></b><span class="rbtx-pld"><?php echo $rbtxE($rbtxOne[2]); // phpcs:ignore ?></span></a></li><?php endforeach; ?></ul>
  <h3 class="rbtx-gap"><?php echo $rbtxE($rbtxC['ask_h']); // phpcs:ignore ?></h3><ol class="rbtx-asks"><?php foreach ((array) $rbtxC['ask'] as $rbtxLine) : ?><li><?php echo $rbtxE($rbtxLine); // phpcs:ignore ?></li><?php endforeach; ?></ol>
</section>

<section class="rbtx-wrap rbtx-block" id="faq" aria-labelledby="rbtx-faq-h">
  <h2 id="rbtx-faq-h"><?php echo $rbtxE($rbtxR['name']); // phpcs:ignore ?>: questions and answers</h2>
  <div class="rbtx-faq"><?php foreach ((array) $rbtxR['faq'] as $rbtxOne) : ?><div class="rbtx-qa"><h3><?php echo $rbtxE($rbtxOne['q']); // phpcs:ignore ?></h3><p><?php echo $rbtxE($rbtxOne['a']); // phpcs:ignore ?></p></div><?php endforeach; ?></div>
</section>

<section class="rbtx-wrap rbtx-block" id="sources" aria-labelledby="rbtx-srcs-h">
  <h2 id="rbtx-srcs-h">Sources</h2><p class="rbtx-sub">Read on <?php echo $rbtxE($rbtxRead); // phpcs:ignore ?>. Prices and rules change; look at the seller's page on the day you order. RobbottX is independent and is not connected to Unitree.</p>
  <ul class="rbtx-sources"><?php foreach ((array) $rbtxR['sources'] as $rbtxOne) : ?><li><a href="<?php echo esc_url((string) $rbtxOne[1]); ?>"><?php echo $rbtxE($rbtxOne[0]); // phpcs:ignore ?></a></li><?php endforeach; ?></ul>
  <ul class="rbtx-plinks rbtx-gap">
    <li><a href="<?php echo esc_url(home_url((string) $rbtxR['maker_path'])); ?>"><span class="rbtx-plu">Unitree</span><b>All Unitree humanoid robots</b><span class="rbtx-pld">Seven walking models from $4,900 to $29,900, side by side.</span></a></li>
    <li><a href="<?php echo esc_url(home_url('/humanoid-prices/')); ?>"><span class="rbtx-plu">Price guide</span><b>Humanoid robot prices 2026</b><span class="rbtx-pld">23 robots by purpose, and which makers publish a price.</span></a></li>
    <li><a href="<?php echo esc_url(home_url('/robots/elin/head/')); ?>"><span class="rbtx-plu">Inside a robot</span><b>A humanoid head in 521 parts</b><span class="rbtx-pld">Our own design, taken apart in 3D: motors, eyes, bearings and screws.</span></a></li>
  </ul>
</section>
<script type="application/json" data-rbtx-real-data><?php echo is_string($rbtxJson) ? $rbtxJson : '{}'; // phpcs:ignore -- encoded with JSON_HEX_TAG and JSON_HEX_AMP ?></script>
</div>
