<?php
/**
 * Price guide: robbottx.com/humanoid-prices/
 *
 * Only a price read on the maker's own page is shown as a price. Every other number is
 * labelled as a press figure, and a robot with neither says Not published.
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\Catalog;
use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH')) {
    exit;
}

$rbtxMarket = Catalog::market();
$rbtxRobots = array_values(array_filter((array) ($rbtxMarket['robots'] ?? array()), 'is_array'));
if ($rbtxRobots === array()) {
    return;
}
$rbtxRead = View::date((string) ($rbtxMarket['read'] ?? ''));
$rbtxCount = count($rbtxRobots);
$rbtxPurposes = array_values(array_filter((array) ($rbtxMarket['purposes'] ?? array()), 'is_array'));
$rbtxStates = array('maker' => 0, 'press' => 0, 'none' => 0);
$rbtxByPurpose = array();
$rbtxLadder = array();
foreach ($rbtxRobots as $rbtxRobot) {
    $rbtxTruth = (string) $rbtxRobot['truth'];
    $rbtxStates[$rbtxTruth] = ($rbtxStates[$rbtxTruth] ?? 0) + 1;
    $rbtxByPurpose[(string) $rbtxRobot['purpose']][] = $rbtxRobot;
    if ($rbtxTruth === 'maker') {
        foreach ((array) $rbtxRobot['maker_prices'] as $rbtxPrice) {
            $rbtxLadder[] = $rbtxPrice;
        }
    }
}
usort($rbtxLadder, static fn (array $a, array $b): int => (int) $a['usd'] <=> (int) $b['usd']);
$rbtxLow = $rbtxLadder[0];
$rbtxHigh = $rbtxLadder[count($rbtxLadder) - 1];

// Ladder drawing: linear USD scale from 0 to ladder_max, in viewBox units.
$rbtxMax = max(1, (int) ($rbtxMarket['ladder_max'] ?? 32000));
$rbtxAxis = 150;
$rbtxX = static fn (int $usd): float => 40 + $usd / $rbtxMax * 1100;
$rbtxN = static fn (float $value): string => rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
$rbtxPct = static fn (int $usd): string => rtrim(rtrim(number_format($usd / $rbtxMax * 100, 2, '.', ''), '0'), '.');

$rbtxCell = static function (array $pair, bool $conflict): string {
    $html = $conflict ? '<span class="rbtx-cf">CONFLICT</span>' : '';
    $html .= View::e($pair[0] ?? '');
    if ((string) ($pair[1] ?? '') !== '') {
        $html .= ' <small>' . View::e($pair[1]) . '</small>';
    }

    return $html;
};
$rbtxTag = array(
    'M' => array('M', 'is-m', 'Maker\'s own page'),
    'P' => array('P', 'is-p', 'Press, reseller or database'),
    'W' => array('P', 'is-w', 'Press or database, weak source'),
);
?>
<section class="rbtx-wrap rbtx-pagehead rbtx-prices-head">
  <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Humanoid robot prices 2026', (string) $rbtxMarket['path']))); // phpcs:ignore ?>
  <p class="rbtx-eyebrow">Price guide · <?php echo (int) $rbtxCount; ?> humanoid robots · <?php echo count($rbtxPurposes); ?> purposes · read <?php echo View::e($rbtxRead); ?></p>
  <h1><?php echo View::e($rbtxMarket['title']); ?></h1>
  <div class="rbtx-prices-hero">
    <div>
      <p class="rbtx-lede"><?php echo View::e($rbtxMarket['lede']); ?></p>
      <?php echo View::numbers(array( // phpcs:ignore
          array($rbtxStates['maker'] . ' of ' . $rbtxCount, 'robots with a price on the maker\'s own page'),
          array(View::usd((int) $rbtxLow['usd']), 'lowest maker price: ' . $rbtxLow['label']),
          array(View::usd((int) $rbtxHigh['usd']), 'highest maker price: ' . $rbtxHigh['label']),
          array((string) ($rbtxCount - $rbtxStates['maker']), 'robots with no maker price'),
      )); ?>
      <p class="rbtx-actions">
        <a class="rbtx-btn is-dark" href="#ladder">Price ladder <span aria-hidden="true">↓</span></a>
        <a class="rbtx-btn" href="#faq">Can I buy one? <span aria-hidden="true">↓</span></a>
      </p>
    </div>
    <aside class="rbtx-pkey" aria-labelledby="rbtx-pkey-h">
      <p class="rbtx-pkey-h" id="rbtx-pkey-h">How to read a price</p>
      <dl>
        <div><dt><?php echo View::priceChip('maker'); // phpcs:ignore ?> <span class="rbtx-mono rbtx-pkey-n"><?php echo (int) $rbtxStates['maker']; ?> robots</span></dt><dd>Read on the maker's own page, with the date. The only prices on the ladder.</dd></div>
        <div><dt><?php echo View::priceChip('press'); // phpcs:ignore ?> <span class="rbtx-mono rbtx-pkey-n"><?php echo (int) $rbtxStates['press']; ?> robots</span></dt><dd>From a reseller, the press or a database, named. A pointer, not a fact.</dd></div>
        <div><dt><?php echo View::priceChip('none'); // phpcs:ignore ?> <span class="rbtx-mono rbtx-pkey-n"><?php echo (int) $rbtxStates['none']; ?> robots</span></dt><dd>The maker gives no price, and we found no listing to point to.</dd></div>
        <div class="is-conflict-row"><dt><?php echo View::priceChip('conflict'); // phpcs:ignore ?></dt><dd>Two sources disagree; both values are shown.</dd></div>
      </dl>
    </aside>
  </div>
</section>

<div class="rbtx-prices-flow">
<nav class="rbtx-wrap rbtx-jump" aria-labelledby="rbtx-jump-h">
  <p class="rbtx-jump-h" id="rbtx-jump-h">Jump to a purpose</p>
  <ul>
    <?php foreach ($rbtxPurposes as $rbtxPurpose) : ?>
      <li><a href="#<?php echo esc_attr((string) $rbtxPurpose['id']); ?>"><span class="rbtx-jl"><?php echo View::e($rbtxPurpose['name']); ?></span><span class="rbtx-js"><?php echo View::e($rbtxPurpose['short']); ?></span> <span class="rbtx-jn"><?php echo count($rbtxByPurpose[$rbtxPurpose['id']] ?? array()); ?></span></a></li>
    <?php endforeach; ?>
  </ul>
  <p class="rbtx-fine"><?php echo View::e($rbtxMarket['purpose_note']); ?></p>
</nav>

<section class="rbtx-wrap rbtx-block" id="ladder" aria-labelledby="rbtx-ladder-h">
  <h2 id="rbtx-ladder-h">Price ladder: maker prices only</h2>
  <p class="rbtx-sub"><?php echo View::e($rbtxMarket['ladder_sub']); ?></p>
  <div class="rbtx-ladder">
    <div class="rbtx-ladder-svg">
      <svg viewBox="0 0 1180 300" aria-labelledby="rbtx-ladder-t">
        <title id="rbtx-ladder-t">Maker prices on a linear scale from USD 0 to <?php echo View::e(number_format($rbtxMax)); ?>, read <?php echo View::e($rbtxRead); ?></title>
        <line class="rbtx-lad-axis" x1="40" y1="<?php echo (int) $rbtxAxis; ?>" x2="1140" y2="<?php echo (int) $rbtxAxis; ?>"/>
        <?php for ($rbtxTick = 0; $rbtxTick <= $rbtxMax - 2000; $rbtxTick += 5000) : ?>
          <?php $rbtxTx = $rbtxN($rbtxX($rbtxTick)); ?>
          <line class="rbtx-lad-tick" x1="<?php echo esc_attr($rbtxTx); ?>" y1="<?php echo (int) $rbtxAxis; ?>" x2="<?php echo esc_attr($rbtxTx); ?>" y2="<?php echo (int) $rbtxAxis + 7; ?>"/>
          <text class="rbtx-lad-tl" x="<?php echo esc_attr($rbtxTx); ?>" y="<?php echo (int) $rbtxAxis + 22; ?>" text-anchor="middle"><?php echo View::e(number_format($rbtxTick)); ?></text>
        <?php endfor; ?>
        <text class="rbtx-lad-tl" x="1146" y="<?php echo (int) $rbtxAxis + 4; ?>">USD</text>
        <?php foreach ($rbtxLadder as $rbtxPrice) : ?>
          <?php
          $rbtxPx = $rbtxX((int) $rbtxPrice['usd']);
          $rbtxUp = ($rbtxPrice['side'] ?? 'up') === 'up';
          $rbtxEnd = ($rbtxPrice['align'] ?? 'start') === 'end';
          $rbtxTextX = $rbtxN($rbtxEnd ? $rbtxPx - 10 : $rbtxPx + 10);
          $rbtxAnchor = $rbtxEnd ? 'end' : 'start';
          $rbtxY = $rbtxUp ? 20 : 200;
          $rbtxMonthly = (int) ($rbtxPrice['monthly_usd'] ?? 0);
          $rbtxBase = $rbtxY + ($rbtxMonthly > 0 ? 66 : 48);
          ?>
          <g class="rbtx-lad-mark">
            <line class="rbtx-lad-lead" x1="<?php echo esc_attr($rbtxN($rbtxPx)); ?>" y1="<?php echo $rbtxUp ? 6 : (int) $rbtxAxis; ?>" x2="<?php echo esc_attr($rbtxN($rbtxPx)); ?>" y2="<?php echo $rbtxUp ? (int) $rbtxAxis : 290; ?>"/>
            <circle class="rbtx-lad-ring" cx="<?php echo esc_attr($rbtxN($rbtxPx)); ?>" cy="<?php echo (int) $rbtxAxis; ?>" r="8"/>
            <circle class="rbtx-lad-dot" cx="<?php echo esc_attr($rbtxN($rbtxPx)); ?>" cy="<?php echo (int) $rbtxAxis; ?>" r="6"/>
            <text class="rbtx-lad-name" x="<?php echo esc_attr($rbtxTextX); ?>" y="<?php echo (int) $rbtxY; ?>" text-anchor="<?php echo esc_attr($rbtxAnchor); ?>"><?php echo View::e($rbtxPrice['label']); ?></text>
            <text class="rbtx-lad-price" x="<?php echo esc_attr($rbtxTextX); ?>" y="<?php echo (int) $rbtxY + 26; ?>" text-anchor="<?php echo esc_attr($rbtxAnchor); ?>"><?php echo View::e(View::usd((int) $rbtxPrice['usd'])); ?></text>
            <?php if ($rbtxMonthly > 0) : ?>
              <text class="rbtx-lad-price2" x="<?php echo esc_attr($rbtxTextX); ?>" y="<?php echo (int) $rbtxY + 46; ?>" text-anchor="<?php echo esc_attr($rbtxAnchor); ?>">or <?php echo View::e(View::usd($rbtxMonthly)); ?> / month</text>
            <?php endif; ?>
            <text class="rbtx-lad-note" x="<?php echo esc_attr($rbtxTextX); ?>" y="<?php echo (int) $rbtxBase; ?>" text-anchor="<?php echo esc_attr($rbtxAnchor); ?>"><?php echo View::e($rbtxPrice['note']); ?></text>
            <a href="<?php echo esc_url((string) $rbtxPrice['source']); ?>"><text class="rbtx-lad-note is-link" x="<?php echo esc_attr($rbtxTextX); ?>" y="<?php echo (int) $rbtxBase + 16; ?>" text-anchor="<?php echo esc_attr($rbtxAnchor); ?>"><?php echo View::e($rbtxPrice['source_label']); ?></text></a>
            <text class="rbtx-lad-note" x="<?php echo esc_attr($rbtxTextX); ?>" y="<?php echo (int) $rbtxBase + 32; ?>" text-anchor="<?php echo esc_attr($rbtxAnchor); ?>">read <?php echo View::e(View::date((string) $rbtxPrice['read'])); ?></text>
          </g>
        <?php endforeach; ?>
      </svg>
      <table class="rbtx-titleblock" aria-label="Scale and source"><tbody>
        <tr><th scope="row">Scale</th><td>USD · linear · 0 to <?php echo View::e(number_format($rbtxMax)); ?></td></tr>
        <tr><th scope="row">Source</th><td>Maker pages only</td></tr>
        <tr><th scope="row">Read</th><td><?php echo View::e($rbtxRead); ?></td></tr>
      </tbody></table>
    </div>
    <div class="rbtx-ladder-list">
      <p class="rbtx-ladder-cap">Maker prices · USD · read <?php echo View::e($rbtxRead); ?></p>
      <ol>
        <?php foreach ($rbtxLadder as $rbtxPrice) : ?>
          <li>
            <span class="rbtx-ll-n"><?php echo View::e($rbtxPrice['label']); ?></span>
            <span class="rbtx-ll-b"><i style="width:<?php echo esc_attr($rbtxPct((int) $rbtxPrice['usd'])); ?>%"></i></span>
            <span class="rbtx-ll-v"><?php echo View::e(number_format((int) $rbtxPrice['usd'])); ?><?php if ((int) ($rbtxPrice['monthly_usd'] ?? 0) > 0) : ?><small>or <?php echo View::e(number_format((int) $rbtxPrice['monthly_usd'])); ?>/mo</small><?php endif; ?></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <p class="rbtx-ladder-foot"><?php echo View::e($rbtxMarket['ladder_foot']); ?> Read on
        <?php
        $rbtxSeen = array();
        foreach ($rbtxLadder as $rbtxPrice) {
            $rbtxSeen[(string) $rbtxPrice['source']] = (string) $rbtxPrice['source_label'];
        }
        $rbtxLinks = array();
        foreach ($rbtxSeen as $rbtxUrl => $rbtxLabel) {
            $rbtxLinks[] = '<a href="' . esc_url($rbtxUrl) . '">' . View::e($rbtxLabel) . '</a>';
        }
        echo implode(', ', $rbtxLinks) . '.'; // phpcs:ignore
        ?>
      </p>
    </div>
  </div>
  <p class="rbtx-fine"><?php echo View::e($rbtxMarket['ladder_note']); ?></p>
</section>
</div>

<?php foreach ($rbtxPurposes as $rbtxIndex => $rbtxPurpose) : ?>
  <?php
  $rbtxRows = $rbtxByPurpose[$rbtxPurpose['id']] ?? array();
  $rbtxHeadId = 'rbtx-p-' . $rbtxPurpose['id'];
  ?>
<section class="rbtx-wrap rbtx-block rbtx-purpose" id="<?php echo esc_attr((string) $rbtxPurpose['id']); ?>" aria-labelledby="<?php echo esc_attr($rbtxHeadId); ?>">
  <div class="rbtx-phead"><span class="rbtx-pno"><?php echo View::e(sprintf('%02d', $rbtxIndex + 1)); ?></span><h2 id="<?php echo esc_attr($rbtxHeadId); ?>"><?php echo View::e($rbtxPurpose['name']); ?></h2><span class="rbtx-pcnt"><?php echo count($rbtxRows) . (count($rbtxRows) === 1 ? ' robot' : ' robots'); ?></span></div>
  <p class="rbtx-sub"><?php echo View::e($rbtxPurpose['sub']); ?></p>
  <div class="rbtx-mscroll" role="region" aria-labelledby="<?php echo esc_attr($rbtxHeadId); ?>" tabindex="0">
    <table class="rbtx-mtable">
      <thead><tr><th scope="col">Robot</th><th scope="col">Maker</th><th scope="col">Ctry</th><th scope="col">Height cm</th><th scope="col">Weight kg</th><th scope="col">DoF</th><th scope="col">Price</th><th scope="col">Status</th><th scope="col">Source</th><th scope="col">Truth</th></tr></thead>
      <tbody>
        <?php foreach ($rbtxRows as $rbtxRobot) : ?>
          <?php $rbtxConflict = (array) $rbtxRobot['conflict']; ?>
          <tr id="<?php echo esc_attr((string) $rbtxRobot['id']); ?>">
            <th scope="row"><?php $rbtxOwn = Catalog::realPath((string) $rbtxRobot['id']); if ($rbtxOwn !== '') : ?><a href="<?php echo esc_url(home_url($rbtxOwn)); ?>"><?php echo View::e($rbtxRobot['model']); ?></a><?php else : ?><?php echo View::e($rbtxRobot['model']); ?><?php endif; ?><?php if ((string) $rbtxRobot['model_note'] !== '') : ?> <small><?php echo View::e($rbtxRobot['model_note']); ?></small><?php endif; ?></th>
            <td><?php $rbtxOwn = Catalog::makerPath((string) $rbtxRobot['maker']); if ($rbtxOwn !== '') : ?><a href="<?php echo esc_url(home_url($rbtxOwn)); ?>"><?php echo View::e($rbtxRobot['maker']); ?></a><?php else : ?><?php echo View::e($rbtxRobot['maker']); ?><?php endif; ?></td>
            <td class="rbtx-mono"><?php echo View::e($rbtxRobot['country']); ?></td>
            <td class="rbtx-mono"><?php echo $rbtxCell((array) $rbtxRobot['height_cm'], in_array('height_cm', $rbtxConflict, true)); // phpcs:ignore ?></td>
            <td class="rbtx-mono"><?php echo $rbtxCell((array) $rbtxRobot['weight_kg'], in_array('weight_kg', $rbtxConflict, true)); // phpcs:ignore ?></td>
            <td class="rbtx-mono"><?php echo $rbtxCell((array) $rbtxRobot['dof'], in_array('dof', $rbtxConflict, true)); // phpcs:ignore ?></td>
            <td>
              <div class="rbtx-pl"><?php echo ! empty($rbtxRobot['price_conflict']) ? View::priceChip('conflict') : ''; // phpcs:ignore ?><?php echo View::priceChip((string) $rbtxRobot['truth']); // phpcs:ignore ?><?php if ($rbtxRobot['truth'] === 'maker') : ?><span class="rbtx-pv"><?php echo View::e($rbtxRobot['price']); ?></span><?php endif; ?></div>
              <?php if ($rbtxRobot['truth'] === 'maker' && (string) $rbtxRobot['price_2'] !== '') : ?>
                <div class="rbtx-pl"><span class="rbtx-pv"><?php echo View::e($rbtxRobot['price_2']); ?></span></div>
              <?php endif; ?>
              <?php if ($rbtxRobot['truth'] === 'maker') : ?>
                <p class="rbtx-ps"><?php echo View::e(((string) $rbtxRobot['price_detail'] !== '' ? $rbtxRobot['price_detail'] . ' · ' : '') . 'read ' . View::date((string) $rbtxRobot['read'])); ?></p>
              <?php endif; ?>
              <?php if ((string) $rbtxRobot['press'] !== '') : ?>
                <p class="rbtx-pp"><?php echo View::e($rbtxRobot['press']); ?></p>
              <?php endif; ?>
            </td>
            <td class="rbtx-st"><b><?php echo View::e($rbtxRobot['status'][0]); ?></b><?php if ((string) $rbtxRobot['status'][1] !== '') : ?> <span><?php echo View::e($rbtxRobot['status'][1]); ?></span><?php endif; ?></td>
            <td class="rbtx-src">
              <?php foreach ((array) $rbtxRobot['sources'] as $rbtxSource) : ?>
                <a href="<?php echo esc_url((string) $rbtxSource['url']); ?>"><?php echo View::e($rbtxSource['label']); ?></a>
              <?php endforeach; ?>
              <?php if ((string) $rbtxRobot['source_note'] !== '') : ?><span><?php echo View::e($rbtxRobot['source_note']); ?></span><?php endif; ?>
            </td>
            <td>
              <?php foreach ((array) $rbtxRobot['tags'] as $rbtxLine) : ?>
                <?php [$rbtxLetter, $rbtxClass, $rbtxTitle] = $rbtxTag[$rbtxLine[0]] ?? $rbtxTag['P']; ?>
                <div class="rbtx-tl"><span class="rbtx-tt <?php echo esc_attr($rbtxClass); ?>"><abbr title="<?php echo esc_attr($rbtxTitle); ?>"><?php echo View::e($rbtxLetter); ?></abbr></span><?php echo View::e($rbtxLine[1]); ?></div>
              <?php endforeach; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endforeach; ?>

<section class="rbtx-wrap rbtx-block" id="faq" aria-labelledby="rbtx-faq-h">
  <h2 id="rbtx-faq-h">Questions people ask</h2>
  <p class="rbtx-sub"><?php echo View::e($rbtxMarket['faq_sub']); ?></p>
  <div class="rbtx-faq">
    <?php foreach ((array) $rbtxMarket['faq'] as $rbtxEntry) : ?>
      <div class="rbtx-qa">
        <h3><?php echo View::e($rbtxEntry['q']); ?></h3>
        <p><?php echo View::e($rbtxEntry['a']); ?></p>
        <p class="rbtx-qs"><?php echo View::e($rbtxEntry['sources']); ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php echo View::film('/humanoid-prices/'); // phpcs:ignore -- escaped in View::film ?>

<section class="rbtx-wrap rbtx-block" aria-labelledby="rbtx-own-h">
  <h2 id="rbtx-own-h">On robbottx</h2>
  <p class="rbtx-sub">Our own pages. We document robots part by part; we do not sell robots.</p>
  <ul class="rbtx-plinks">
    <li><a href="<?php echo esc_url(home_url('/robots/')); ?>"><span class="rbtx-plu">/robots/</span><b>Our robot trees</b><span class="rbtx-pld">Each robot broken into systems and parts, with a source on every line.</span></a></li>
    <li><a href="<?php echo esc_url(home_url('/parts/')); ?>"><span class="rbtx-plu">/parts/</span><b>Humanoid robot parts list</b><span class="rbtx-pld">The parts catalogue: one page per part number.</span></a></li>
    <li><a href="<?php echo esc_url(home_url('/robots/elin/head/')); ?>"><span class="rbtx-plu">/robots/elin/head/</span><b>Elin's head</b><span class="rbtx-pld">Our flagship's head system, part by part.</span></a></li>
  </ul>
  <p class="rbtx-prices-foot">Every price links to the page it was read from, with the date. Prices change; check the maker before buying. robbottx.com is not a seller.</p>
</section>
