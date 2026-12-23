<?php
/**
 * Parts hub: robbottx.com/parts/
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
$rbtxHub = (array) ($rbtxData['hub'] ?? array());
$rbtxQuery = isset($_GET['q']) ? trim(sanitize_text_field(wp_unslash((string) $_GET['q']))) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$rbtxNeedle = strtolower(preg_replace('/[^a-z0-9]/i', '', $rbtxQuery) ?? '');
$rbtxRows = array();
foreach ($rbtxHub as $rbtxRow) {
    $rbtxHay = strtolower(preg_replace('/[^a-z0-9]/i', '', $rbtxRow['pn'] . $rbtxRow['what'] . implode('', $rbtxRow['lines'])) ?? '');
    if ($rbtxNeedle === '' || str_contains($rbtxHay, $rbtxNeedle)) {
        $rbtxRows[] = $rbtxRow;
    }
}
$rbtxPages = (array) ($rbtxData['parts'] ?? array());
?>
<section class="rbtx-wrap rbtx-pagehead">
  <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Parts', '/parts/'))); // phpcs:ignore ?>
  <p class="rbtx-eyebrow">Humanoid robot parts list</p>
  <h1>Humanoid robot parts list</h1>
  <p class="rbtx-lede">The <?php echo count($rbtxHub); ?> part numbers inside Elin's humanoid robot head: what each part does, who makes it, how many are used and where. A part used in several places has one row, and each robot that uses it points to the same page.</p>
  <form class="rbtx-filter" role="search" action="<?php echo esc_url(home_url('/parts/')); ?>" method="get">
    <label for="rbtx-filter-q">Find a part number or a part</label>
    <input id="rbtx-filter-q" name="q" type="search" value="<?php echo esc_attr($rbtxQuery); ?>" placeholder="XM430, bearing, STM32…" data-rbtx-filter>
    <button class="rbtx-btn is-dark" type="submit">Find</button>
  </form>
</section>

<section class="rbtx-wrap rbtx-block" aria-labelledby="rbtx-pages">
  <h2 id="rbtx-pages">Parts with a spec page</h2>
  <ul class="rbtx-cards is-parts">
    <?php foreach ($rbtxPages as $rbtxPart) : ?>
      <li class="rbtx-card is-part">
        <p class="rbtx-mono rbtx-small"><?php echo View::e($rbtxPart['maker']); ?></p>
        <h3 class="rbtx-mono"><a href="<?php echo esc_url(home_url($rbtxPart['url'])); ?>"><?php echo View::e((string) ($rbtxPart['name'] ?? $rbtxPart['mpn'])); ?></a></h3>
        <p class="rbtx-small"><?php echo View::e($rbtxPart['kind'] . ': ' . $rbtxPart['kpis'][0][0] . ' ' . $rbtxPart['kpis'][0][1]); ?></p>
        <p class="rbtx-chips"><?php echo View::chip('maker', (! empty($rbtxPart['standard']) ? 'Standard table read ' : 'Maker page read ') . View::date((string) $rbtxPart['checked'])); ?></p>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<?php echo View::film('/parts/'); // phpcs:ignore -- escaped in View::film ?>

<section class="rbtx-wrap rbtx-block" aria-labelledby="rbtx-all">
  <h2 id="rbtx-all"><?php echo $rbtxQuery !== '' ? 'Parts matching “' . View::e($rbtxQuery) . '”' : 'Part numbers in Elin\'s head'; ?></h2>
  <p class="rbtx-sub" data-rbtx-count><?php echo count($rbtxRows); ?> of <?php echo count($rbtxHub); ?> part numbers. Tree IDs link to the line on the head page.</p>
  <table class="rbtx-table is-hub" data-rbtx-rows>
    <thead><tr><th scope="col">Part number</th><th scope="col">What it is</th><th scope="col">Used in Elin's head</th><th scope="col">Qty</th><th scope="col">Truth</th></tr></thead>
    <tbody>
      <?php foreach ($rbtxRows as $rbtxRow) : ?>
        <tr data-hay="<?php echo esc_attr(strtolower($rbtxRow['pn'] . ' ' . $rbtxRow['what'] . ' ' . implode(' ', $rbtxRow['lines']))); ?>">
          <td class="rbtx-mono" data-label="Part number"><?php if ($rbtxRow['page'] !== '') : ?><a href="<?php echo esc_url(home_url('/parts/' . $rbtxRow['page'] . '/')); ?>"><b><?php echo View::e($rbtxRow['pn']); ?></b></a><?php else : ?><?php echo View::e($rbtxRow['pn']); ?><?php endif; ?></td>
          <td data-label="What it is"><?php echo View::e($rbtxRow['what']); ?></td>
          <td class="rbtx-mono" data-label="Used in">
            <?php foreach ($rbtxRow['lines'] as $rbtxIndex => $rbtxId) : ?><?php echo $rbtxIndex > 0 ? ', ' : ''; ?><a href="<?php echo esc_url(home_url('/robots/elin/head/#' . strtolower(str_replace('.', '-', $rbtxId)))); ?>"><?php echo View::e($rbtxId); ?></a><?php endforeach; ?>
          </td>
          <td class="rbtx-mono" data-label="Qty"><?php echo (int) $rbtxRow['qty']; ?></td>
          <td data-label="Truth"><?php echo View::chip((string) $rbtxRow['truth']); // phpcs:ignore ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($rbtxRows === array()) : ?>
    <p class="rbtx-callout">No part in Elin's head matches “<?php echo View::e($rbtxQuery); ?>”. Try the maker's part number without spaces, such as XM430 or 61804.</p>
  <?php endif; ?>
  <p class="rbtx-fine">Rows without a link are listed on the head page with their size and source. Parts made to our own design and parts whose maker is not chosen are on the head page only.</p>
  <p class="rbtx-fine">Looking for whole robots rather than parts? <a href="<?php echo esc_url(home_url('/humanoid-prices/')); ?>">Humanoid robot prices 2026</a> lists <?php echo count((array) (Catalog::market()['robots'] ?? array())); ?> robots by purpose, with maker prices only.</p>
</section>
