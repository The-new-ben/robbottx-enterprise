<?php
/**
 * Robot page: robbottx.com/robots/elin/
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
$rbtxGroups = (array) ($rbtxData['groups'] ?? array());
$rbtxLines = array();
foreach ((array) ($rbtxData['lines'] ?? array()) as $rbtxLine) {
    $rbtxLines[$rbtxLine['id']] = $rbtxLine;
}
$rbtxPick = array('S01.F1', 'S01.G1', 'S01.G2', 'S01.C1', 'S01.K2', 'S01.J1', 'S01.K4', 'S01.K6', 'S01.H1', 'S01.G3', 'S01.M4', 'S01.B1');
usort($rbtxGroups, static fn (array $a, array $b): int => $b['mass_g'] <=> $a['mass_g']);
$rbtxMax = max(1.0, (float) ($rbtxGroups[0]['mass_g'] ?? 1));
$rbtxAnchors = array();
foreach ((array) ($rbtxData['groups'] ?? array()) as $rbtxGroup) {
    $rbtxAnchors[$rbtxGroup['key']] = $rbtxGroup['anchor'];
}
$rbtxNeck = (array) ($rbtxData['neck'] ?? array());
?>
<section class="rbtx-wrap rbtx-hero">
  <div class="rbtx-hero-text">
    <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Robots', '/robots/'), array('Elin', '/robots/elin/'))); // phpcs:ignore ?>
    <p class="rbtx-eyebrow">RB-01 · Home humanoid · Parts list</p>
    <h1 class="is-name">Elin</h1>
    <p class="rbtx-lede">Elin RB-01 is a humanoid robot head built part by part: <?php echo (int) ($rbtxSum['objects'] ?? 0); ?> parts in the model, each with its part number, its size, its mass and where the number comes from. Below: the parts list, an exploded 3D diagram and the bill of materials by group.</p>
    <?php echo View::truthSummary(); // phpcs:ignore ?>
    <?php echo View::numbers(array( // phpcs:ignore
        array((string) ($rbtxSum['objects'] ?? 0), 'parts in the model'),
        array(number_format(((float) ($rbtxSum['mass_g'] ?? 0)) / 1000, 2) . ' kg', 'head mass, our estimate'),
        array((string) ($rbtxSum['motors'] ?? 0), 'motors'),
        array('0', 'inner parts seen from outside, 1.2 million test rays'),
    )); ?>
    <p class="rbtx-fine" id="clash-check"><b>Clash check, 21 Dec 2026:</b> 21 pairs of face motors overlap in the model (the lip and mouth-corner motors around the jaw motor, each lower-lid motor against its eye-yaw motor), one capacitor sits inside a cheek motor, and the pockets and holes in the plates and shell are not cut yet. The face layout is being redrawn, so every position is our design, not a finished one.</p>
    <p class="rbtx-actions">
      <a class="rbtx-btn is-dark" href="#model">Open the 3D model</a>
      <a class="rbtx-btn" href="#parts-list">Parts list</a>
    </p>
  </div>
  <figure class="rbtx-hero-pic">
    <?php echo View::img(View::picture('elin-head'), 'Elin RB-01 humanoid robot head with skin, hair and a rib-knit neck cover', '(max-width: 900px) 100vw, 560px', true); // phpcs:ignore ?>
    <?php echo View::titleBlock('RB-01-S01', 'Head, 9 Dec 2026', 'Illustration'); // phpcs:ignore ?>
  </figure>
</section>

<section class="rbtx-wrap rbtx-block" id="model" aria-labelledby="rbtx-model">
  <h2 id="rbtx-model">Turn it, open it, click any part</h2>
  <p class="rbtx-sub">The model in the page is the same record as the parts list: the part you click is a row below. Drag to turn, scroll to zoom, use Explode to pull the parts apart.</p>
  <?php echo View::viewer('elin-exploded', 'Exploded diagram of Elin\'s humanoid robot head: frame, motors, eyes, jaw and neck pulled apart', 'Open the 3D model'); // phpcs:ignore ?>
</section>

<section class="rbtx-wrap rbtx-block rbtx-two">
  <div>
    <h2>Where the mass is</h2>
    <p class="rbtx-sub"><?php echo View::e(number_format((float) ($rbtxSum['mass_g'] ?? 0), 0)); ?> g in twelve groups. Our estimate: model volume times material density, and the maker's mass for each motor.</p>
    <ol class="rbtx-bars">
      <?php foreach ($rbtxGroups as $rbtxGroup) : ?>
        <li>
          <span class="rbtx-mono"><?php echo View::e($rbtxGroup['key']); ?></span>
          <a href="<?php echo esc_url(home_url('/robots/elin/head/#' . $rbtxGroup['anchor'])); ?>"><?php echo View::e($rbtxGroup['name']); ?></a>
          <i style="--w:<?php echo esc_attr((string) round(100 * $rbtxGroup['mass_g'] / $rbtxMax, 1)); ?>%" aria-hidden="true"></i>
          <span class="rbtx-mono"><?php echo View::e(View::mass((float) $rbtxGroup['mass_g'])); ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
  <div>
    <h2>Systems</h2>
    <p class="rbtx-sub">Elin is shown as a head unit. The head is system S01.</p>
    <table class="rbtx-table">
      <thead><tr><th scope="col">System</th><th scope="col">Name</th><th scope="col">State</th></tr></thead>
      <tbody>
        <tr>
          <td class="rbtx-mono" data-label="System">S01</td>
          <td data-label="Name"><a href="<?php echo esc_url(home_url('/robots/elin/head/')); ?>"><b>Head</b></a><br><small><?php echo (int) ($rbtxSum['objects'] ?? 0); ?> parts · <?php echo (int) ($rbtxSum['tree_lines'] ?? 0); ?> tree lines</small></td>
          <td data-label="State"><?php echo View::chip('maker', 'Modelled'); ?></td>
        </tr>
      </tbody>
    </table>
    <p class="rbtx-callout">Neck torque check: holding the head needs up to <?php echo View::e($rbtxNeck['needed_nm'] ?? ''); ?> N·m within ±45° (our model). The maker rates each neck motor at <?php echo View::e($rbtxNeck['stall_nm'] ?? ''); ?> N·m stall at 12 V and says continuous output is lower; we count 20% of stall, <?php echo View::e(rtrim(rtrim(number_format((float) ($rbtxNeck['stall_nm'] ?? 0) * (float) ($rbtxNeck['share'] ?? 0), 2), '0'), '.')); ?> N·m each, about <?php echo View::e($rbtxNeck['continuous_nm'] ?? ''); ?> N·m for the two (×<?php echo View::e($rbtxNeck['ratio'] ?? ''); ?>). That is our estimate, not a measurement. <span class="is-verify">Below 1: the tilt pivot moves higher, inside the head.</span></p>
  </div>
</section>

<section class="rbtx-wrap rbtx-block" id="parts-list" aria-labelledby="rbtx-list">
  <h2 id="rbtx-list">Parts list</h2>
  <p class="rbtx-sub"><?php echo count($rbtxPick); ?> of <?php echo (int) ($rbtxSum['tree_lines'] ?? 0); ?> tree lines shown. Each row: part number, truth label and source. The head page lists each line.</p>
  <table class="rbtx-table is-bom">
    <thead><tr><th scope="col">Tree ID</th><th scope="col">Part</th><th scope="col">Part number</th><th scope="col">Qty</th><th scope="col">Mass</th><th scope="col">Truth</th><th scope="col">Source</th></tr></thead>
    <tbody>
      <?php foreach ($rbtxPick as $rbtxId) : ?>
        <?php $rbtxLine = $rbtxLines[$rbtxId] ?? null; if (! is_array($rbtxLine)) { continue; } ?>
        <tr>
          <td class="rbtx-mono" data-label="Tree ID"><a href="<?php echo esc_url(home_url('/robots/elin/head/#' . strtolower(str_replace('.', '-', $rbtxId)))); ?>"><?php echo View::e($rbtxId); ?></a></td>
          <td data-label="Part"><?php echo View::e($rbtxLine['name']); ?></td>
          <td class="rbtx-mono" data-label="Part number"><?php if ($rbtxLine['page'] !== '') : ?><a href="<?php echo esc_url(home_url('/parts/' . $rbtxLine['page'] . '/')); ?>"><?php echo View::e($rbtxLine['pn']); ?></a><?php else : ?><?php echo View::e($rbtxLine['pn']); ?><?php endif; ?></td>
          <td class="rbtx-mono" data-label="Qty"><?php echo (int) $rbtxLine['qty']; ?></td>
          <td class="rbtx-mono" data-label="Mass"><?php echo View::e(View::mass((float) $rbtxLine['mass_g'])); ?></td>
          <td data-label="Truth"><?php echo View::chip((string) $rbtxLine['truth']); // phpcs:ignore ?></td>
          <td class="rbtx-small" data-label="Source"><?php echo View::e($rbtxLine['source']); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p><a class="rbtx-btn" href="<?php echo esc_url(home_url('/robots/elin/head/')); ?>">The head, line by line: <?php echo (int) ($rbtxSum['tree_lines'] ?? 0); ?> tree lines</a></p>
  <p class="rbtx-fine">Three truth labels: manufacturer specification (with the maker's page), our design, illustration. Elin is an original character, not a real person.</p>
</section>
