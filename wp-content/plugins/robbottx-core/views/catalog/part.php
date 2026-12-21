<?php
/**
 * Part page: robbottx.com/parts/<part-number>/
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\Catalog;
use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH')) {
    exit;
}

$rbtxRoute = Catalog::route() ?? array('type' => 'part', 'slug' => '');
$rbtxPart = Catalog::part($rbtxRoute['slug']) ?? array();
if ($rbtxPart === array()) {
    return;
}
$rbtxChecked = View::date((string) $rbtxPart['checked']);
$rbtxDraw = (array) $rbtxPart['drawing'];
$rbtxServo = ($rbtxDraw['type'] ?? '') === 'servo';
$rbtxBearing = ($rbtxDraw['type'] ?? '') === 'bearing';
$rbtxBore = (float) ($rbtxDraw['bore'] ?? 0);
$rbtxScrew = ($rbtxDraw['type'] ?? '') === 'screw';
$rbtxStd = ! empty($rbtxPart['standard']);
$rbtxMaterial = ($rbtxDraw['type'] ?? '') === 'material';

// Drawing to scale: chips in top view (body size), servos in front view (case W x H; depth in the title block).
$rbtxW = (float) $rbtxDraw['w'];
$rbtxD = (float) $rbtxDraw['d'];
$rbtxScale = 300 / max($rbtxW, $rbtxD);
$rbtxPw = $rbtxW * $rbtxScale;
$rbtxPh = $rbtxD * $rbtxScale;
$rbtxX0 = 60 + (300 - $rbtxPw) / 2;
$rbtxY0 = 40 + (300 - $rbtxPh) / 2;
$rbtxPins = (int) $rbtxDraw['pins'];
$rbtxTicks = '';
if (str_starts_with((string) $rbtxDraw['label'], 'LQFP')) {
    $rbtxPerSide = intdiv($rbtxPins, 4);
    for ($rbtxI = 0; $rbtxI < $rbtxPerSide; $rbtxI++) {
        $rbtxT = ($rbtxI + 0.5) / $rbtxPerSide;
        $rbtxXs = $rbtxX0 + 12 + $rbtxT * ($rbtxPw - 24);
        $rbtxYs = $rbtxY0 + 12 + $rbtxT * ($rbtxPh - 24);
        $rbtxTicks .= sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $rbtxXs, $rbtxY0, $rbtxXs, $rbtxY0 - 14);
        $rbtxTicks .= sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $rbtxXs, $rbtxY0 + $rbtxPh, $rbtxXs, $rbtxY0 + $rbtxPh + 14);
        $rbtxTicks .= sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $rbtxX0, $rbtxYs, $rbtxX0 - 14, $rbtxYs);
        $rbtxTicks .= sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $rbtxX0 + $rbtxPw, $rbtxYs, $rbtxX0 + $rbtxPw + 14, $rbtxYs);
    }
}
$rbtxFmt = static fn (float $value): string => rtrim(rtrim(number_format($value, 2), '0'), '.');
?>
<section class="rbtx-wrap rbtx-hero is-part">
  <div class="rbtx-hero-text">
    <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Parts', '/parts/'), array((string) $rbtxPart['mpn'], (string) $rbtxPart['url']))); // phpcs:ignore ?>
    <p class="rbtx-eyebrow"><?php echo View::e($rbtxPart['maker'] . ' · ' . $rbtxPart['kind']); ?></p>
    <h1 class="is-mpn"><?php echo View::e((string) ($rbtxPart['name'] ?? $rbtxPart['mpn'])); ?></h1>
    <p class="rbtx-lede"><?php echo View::e($rbtxPart['lede']); ?></p>
    <p class="rbtx-chips"><?php echo View::chip('maker', $rbtxStd ? 'Standard dimensions' : 'Manufacturer specification'); ?><span class="rbtx-chip is-plain">Checked <?php echo View::e($rbtxChecked); ?></span></p>
    <p class="rbtx-actions">
      <a class="rbtx-btn is-dark" href="<?php echo esc_url((string) $rbtxPart['source_url']); ?>" rel="noopener" target="_blank"><?php echo $rbtxStd ? 'Source table' : 'Maker&#8217;s page'; ?> <span aria-hidden="true">↗</span><span class="rbtx-sr"> (opens in a new tab)</span></a>
      <a class="rbtx-btn" href="#used">Where it is used</a>
      <a class="rbtx-btn" href="#specs">Specifications</a>
    </p>
    <?php
    $rbtxNumbers = array();
    foreach ((array) $rbtxPart['kpis'] as $rbtxKpi) {
        $rbtxNumbers[] = array((string) $rbtxKpi[0], (string) $rbtxKpi[1]);
    }
    echo View::numbers($rbtxNumbers); // phpcs:ignore
    ?>
  </div>
  <figure class="rbtx-drawing">
    <?php if ($rbtxMaterial) : ?>
    <?php
    // Material drawing (design board artboard MaterialPart, 21 Dec 2026): view A puts the maker's hardness on the Shore 00
    // scale, view B cuts through the wall of our design. The scale carries no comparison objects: we have no source for them.
    $rbtxShore = max(0.0, min(100.0, (float) ($rbtxDraw['shore'] ?? 0)));
    $rbtxSx = 40 + 3.4 * $rbtxShore;
    $rbtxWall = (float) ($rbtxDraw['wall'] ?? 0);
    $rbtxTickSvg = '';
    for ($rbtxV = 0; $rbtxV <= 100; $rbtxV += 10) {
        $rbtxTx = 40 + 3.4 * $rbtxV;
        $rbtxTickSvg .= sprintf('<line x1="%.1f" y1="98" x2="%.1f" y2="106" stroke="#22272B" stroke-width="1"/><text x="%.1f" y="120" text-anchor="middle" class="rbtx-svg-dim">%d</text>', $rbtxTx, $rbtxTx, $rbtxTx, $rbtxV);
    }
    $rbtxShoreLabel = sprintf('00-%02d', (int) round($rbtxShore));
    $rbtxWallLabel = number_format($rbtxWall, 1);
    ?>
    <svg viewBox="0 0 420 420" role="img" aria-labelledby="rbtx-draw-t">
      <title id="rbtx-draw-t"><?php echo View::e('Drawing. View A: Shore 00 hardness scale from 0 to 100 with the maker\'s value marked at ' . $rbtxShoreLabel . '. View B: section of the skin wall, a ' . $rbtxWallLabel . ' mm silicone layer over a hard face carrier, our design.'); ?></title>
      <defs>
        <pattern id="rbtx-grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M20 0H0V20" fill="none" stroke="#DCE1E3" stroke-width="1"/></pattern>
        <pattern id="rbtx-hatch" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><line x1="0" y1="0" x2="0" y2="6" stroke="#22272B" stroke-width="1.1"/></pattern>
        <marker id="rbtx-arrow" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 1L10 5L0 9z" fill="#22272B"/></marker>
      </defs>
      <rect width="420" height="420" fill="url(#rbtx-grid)"/>
      <text x="30" y="30" class="rbtx-svg-label">A · SHORE 00 HARDNESS, MAKER'S VALUE</text>
      <rect x="40" y="84" width="340" height="14" fill="#F3F4F1" stroke="#22272B" stroke-width="1.4"/>
      <rect x="40" y="84" width="<?php echo esc_attr($rbtxFmt($rbtxSx - 40)); ?>" height="14" fill="#0B7A6E" fill-opacity="0.22"/>
      <?php echo $rbtxTickSvg; // phpcs:ignore ?>
      <line x1="<?php echo esc_attr($rbtxFmt($rbtxSx)); ?>" y1="74" x2="<?php echo esc_attr($rbtxFmt($rbtxSx)); ?>" y2="106" stroke="#0B7A6E" stroke-width="2"/>
      <path d="M<?php echo esc_attr($rbtxFmt($rbtxSx - 7)); ?> 64L<?php echo esc_attr($rbtxFmt($rbtxSx + 7)); ?> 64L<?php echo esc_attr($rbtxFmt($rbtxSx)); ?> 74z" fill="#0B7A6E"/>
      <text x="<?php echo esc_attr($rbtxFmt($rbtxSx)); ?>" y="56" text-anchor="middle" class="rbtx-svg-mark" style="fill:#0B7A6E;font-size:15px;font-weight:600;letter-spacing:0"><?php echo View::e($rbtxShoreLabel); ?></text>
      <text x="40" y="142" class="rbtx-svg-label">softer</text><text x="210" y="142" text-anchor="middle" class="rbtx-svg-label">SHORE 00 SCALE</text><text x="380" y="142" text-anchor="end" class="rbtx-svg-label">harder</text>
      <line x1="20" y1="166" x2="400" y2="166" stroke="#9AA3A8" stroke-width="0.8" stroke-dasharray="6 4"/>
      <text x="30" y="192" class="rbtx-svg-label">B · SKIN WALL, SECTION, OUR DESIGN</text>
      <rect x="30" y="300" width="240" height="40" fill="#F3F4F1"/>
      <rect x="30" y="300" width="240" height="40" fill="url(#rbtx-hatch)" stroke="#22272B" stroke-width="1.6"/>
      <rect x="30" y="250" width="240" height="50" fill="#B2C4CE" fill-opacity="0.55" stroke="#22272B" stroke-width="1.2"/>
      <text x="40" y="226" class="rbtx-svg-label" style="font-size:10.5px;fill:#22272B"><?php echo View::e('SILICONE · ' . strtoupper((string) $rbtxPart['mpn'])); ?></text>
      <line x1="96" y1="231" x2="116" y2="268" stroke="#22272B" stroke-width="0.8"/><circle cx="116" cy="268" r="2" fill="#22272B"/>
      <text x="40" y="370" class="rbtx-svg-label" style="font-size:10.5px;fill:#22272B">FACE CARRIER · HARD</text>
      <line x1="96" y1="359" x2="116" y2="326" stroke="#22272B" stroke-width="0.8"/><circle cx="116" cy="326" r="2" fill="#F3F4F1" stroke="#22272B" stroke-width="1"/>
      <line x1="274" y1="250" x2="300" y2="250" stroke="#4A5257" stroke-width="0.8"/><line x1="274" y1="300" x2="300" y2="300" stroke="#4A5257" stroke-width="0.8"/>
      <line x1="292" y1="250" x2="292" y2="300" stroke="#22272B" stroke-width="1" marker-start="url(#rbtx-arrow)" marker-end="url(#rbtx-arrow)"/>
      <text x="304" y="272" class="rbtx-svg-dim"><?php echo View::e($rbtxWallLabel); ?> mm</text>
      <text x="304" y="288" class="rbtx-svg-label" style="font-size:10.5px;letter-spacing:0">wall, our design</text>
    </svg>
    <?php else : ?>
    <svg viewBox="0 0 420 420" role="img" aria-labelledby="rbtx-draw-t">
      <title id="rbtx-draw-t"><?php echo View::e($rbtxScrew ? $rbtxDraw['label'] . ' screw, front view to scale: head ' . $rbtxFmt($rbtxW) . ' mm, length ' . $rbtxFmt((float) $rbtxDraw['len']) . ' mm' : ($rbtxBearing ? $rbtxPart['mpn'] . ' bearing, front view to scale: outside diameter ' . $rbtxFmt($rbtxW) . ' mm, bore ' . $rbtxFmt($rbtxBore) . ' mm' : $rbtxPart['mpn'] . ($rbtxServo ? ' case, front view to scale: ' : ' package, top view to scale: ') . $rbtxFmt($rbtxW) . ' by ' . $rbtxFmt($rbtxD) . ' mm')); ?></title>
      <defs>
        <pattern id="rbtx-grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M20 0H0V20" fill="none" stroke="#DCE1E3" stroke-width="1"/></pattern>
        <marker id="rbtx-arrow" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 1L10 5L0 9z" fill="#22272B"/></marker>
      </defs>
      <rect width="420" height="420" fill="url(#rbtx-grid)"/>
      <text x="16" y="24" class="rbtx-svg-label"><?php echo ($rbtxServo || $rbtxBearing || $rbtxScrew) ? 'FRONT' : 'TOP'; ?></text>
      <g stroke="#4A5257" stroke-width="2"><?php echo $rbtxTicks; // phpcs:ignore ?></g>
      <?php if ($rbtxBearing) : ?>
      <?php $rbtxCx = $rbtxX0 + $rbtxPw / 2; $rbtxCy = $rbtxY0 + $rbtxPh / 2; $rbtxRo = $rbtxPw / 2; $rbtxRi = $rbtxRo * ($rbtxBore / max($rbtxW, 0.001)); ?>
      <circle cx="<?php echo esc_attr($rbtxFmt($rbtxCx)); ?>" cy="<?php echo esc_attr($rbtxFmt($rbtxCy)); ?>" r="<?php echo esc_attr($rbtxFmt($rbtxRo)); ?>" fill="#22272B"/>
      <circle cx="<?php echo esc_attr($rbtxFmt($rbtxCx)); ?>" cy="<?php echo esc_attr($rbtxFmt($rbtxCy)); ?>" r="<?php echo esc_attr($rbtxFmt(($rbtxRo + $rbtxRi) / 2)); ?>" fill="none" stroke="#C9D0D3" stroke-width="<?php echo esc_attr($rbtxFmt(($rbtxRo - $rbtxRi) * 0.45)); ?>"/>
      <circle cx="<?php echo esc_attr($rbtxFmt($rbtxCx)); ?>" cy="<?php echo esc_attr($rbtxFmt($rbtxCy)); ?>" r="<?php echo esc_attr($rbtxFmt($rbtxRi)); ?>" fill="#F2F3F3" stroke="#22272B" stroke-width="2"/>
      <?php elseif ($rbtxScrew) : ?>
      <?php $rbtxKh = (float) $rbtxDraw['h'] * $rbtxScale; $rbtxSd = (float) $rbtxDraw['dia'] * $rbtxScale; $rbtxSx = $rbtxX0 + ($rbtxPw - $rbtxSd) / 2; $rbtxPitch = max((float) $rbtxDraw['pitch'] * $rbtxScale, 4); $rbtxSock = (float) $rbtxDraw['socket'] * $rbtxScale; ?>
      <rect x="<?php echo esc_attr($rbtxFmt($rbtxX0)); ?>" y="<?php echo esc_attr($rbtxFmt($rbtxY0)); ?>" width="<?php echo esc_attr($rbtxFmt($rbtxPw)); ?>" height="<?php echo esc_attr($rbtxFmt($rbtxKh)); ?>" fill="#22272B"/>
      <rect x="<?php echo esc_attr($rbtxFmt($rbtxX0 + ($rbtxPw - $rbtxSock) / 2)); ?>" y="<?php echo esc_attr($rbtxFmt($rbtxY0)); ?>" width="<?php echo esc_attr($rbtxFmt($rbtxSock)); ?>" height="<?php echo esc_attr($rbtxFmt($rbtxKh * 0.55)); ?>" fill="none" stroke="#C9D0D3" stroke-width="2" stroke-dasharray="6 4"/>
      <rect x="<?php echo esc_attr($rbtxFmt($rbtxSx)); ?>" y="<?php echo esc_attr($rbtxFmt($rbtxY0 + $rbtxKh)); ?>" width="<?php echo esc_attr($rbtxFmt($rbtxSd)); ?>" height="<?php echo esc_attr($rbtxFmt($rbtxPh - $rbtxKh)); ?>" fill="#4A5257"/>
      <g stroke="#C9D0D3" stroke-width="1.5"><?php for ($rbtxTy = $rbtxY0 + $rbtxKh + $rbtxPitch; $rbtxTy < $rbtxY0 + $rbtxPh - 2; $rbtxTy += $rbtxPitch) { printf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f"/>', $rbtxSx, $rbtxTy, $rbtxSx + $rbtxSd, $rbtxTy - $rbtxPitch * 0.4); } ?></g>
      <?php else : ?>
      <rect x="<?php echo esc_attr($rbtxFmt($rbtxX0)); ?>" y="<?php echo esc_attr($rbtxFmt($rbtxY0)); ?>" width="<?php echo esc_attr($rbtxFmt($rbtxPw)); ?>" height="<?php echo esc_attr($rbtxFmt($rbtxPh)); ?>" fill="#22272B" stroke="#22272B" stroke-width="2"/>
      <?php endif; ?>
      <?php if ($rbtxBearing || $rbtxScrew) : ?>
      <?php elseif ($rbtxServo) : ?>
      <circle cx="<?php echo esc_attr($rbtxFmt($rbtxX0 + $rbtxPw / 2)); ?>" cy="<?php echo esc_attr($rbtxFmt($rbtxY0 + $rbtxPw * 0.5)); ?>" r="<?php echo esc_attr($rbtxFmt($rbtxPw * 0.32)); ?>" fill="none" stroke="#C9D0D3" stroke-width="2"/>
      <circle cx="<?php echo esc_attr($rbtxFmt($rbtxX0 + $rbtxPw / 2)); ?>" cy="<?php echo esc_attr($rbtxFmt($rbtxY0 + $rbtxPw * 0.5)); ?>" r="<?php echo esc_attr($rbtxFmt($rbtxPw * 0.08)); ?>" fill="#C9D0D3"/>
      <text x="<?php echo esc_attr($rbtxFmt($rbtxX0 + $rbtxPw / 2)); ?>" y="<?php echo esc_attr($rbtxFmt($rbtxY0 + $rbtxPh * 0.82)); ?>" text-anchor="middle" class="rbtx-svg-mark"><?php echo View::e($rbtxPart['mpn']); ?></text>
      <?php else : ?>
      <circle cx="<?php echo esc_attr($rbtxFmt($rbtxX0 + 22)); ?>" cy="<?php echo esc_attr($rbtxFmt($rbtxY0 + 22)); ?>" r="6" fill="#4A5257"/>
      <text x="<?php echo esc_attr($rbtxFmt($rbtxX0 + $rbtxPw / 2)); ?>" y="<?php echo esc_attr($rbtxFmt($rbtxY0 + $rbtxPh / 2 + 6)); ?>" text-anchor="middle" class="rbtx-svg-mark"><?php echo View::e($rbtxPart['mpn']); ?></text>
      <?php endif; ?>
      <line x1="<?php echo esc_attr($rbtxFmt($rbtxX0)); ?>" y1="378" x2="<?php echo esc_attr($rbtxFmt($rbtxX0 + $rbtxPw)); ?>" y2="378" stroke="#22272B" marker-start="url(#rbtx-arrow)" marker-end="url(#rbtx-arrow)"/>
      <text x="<?php echo esc_attr($rbtxFmt($rbtxX0 + $rbtxPw / 2)); ?>" y="400" text-anchor="middle" class="rbtx-svg-dim"><?php echo View::e(($rbtxScrew ? 'head ø' : ($rbtxBearing ? 'ø' : '')) . $rbtxFmt($rbtxW)); ?> mm</text>
      <?php $rbtxVy1 = $rbtxBearing ? $rbtxCy - $rbtxRi : ($rbtxScrew ? $rbtxY0 + $rbtxKh : $rbtxY0); $rbtxVy2 = $rbtxBearing ? $rbtxCy + $rbtxRi : $rbtxY0 + $rbtxPh; $rbtxVlabel = $rbtxBearing ? 'bore ø' . $rbtxFmt($rbtxBore) . ' mm' : ($rbtxScrew ? 'length ' . $rbtxFmt((float) $rbtxDraw['len']) . ' mm' : $rbtxFmt($rbtxD) . ' mm'); ?>
      <line x1="392" y1="<?php echo esc_attr($rbtxFmt($rbtxVy1)); ?>" x2="392" y2="<?php echo esc_attr($rbtxFmt($rbtxVy2)); ?>" stroke="#22272B" marker-start="url(#rbtx-arrow)" marker-end="url(#rbtx-arrow)"/>
      <text x="404" y="<?php echo esc_attr($rbtxFmt(($rbtxVy1 + $rbtxVy2) / 2)); ?>" text-anchor="middle" class="rbtx-svg-dim" transform="rotate(-90 404 <?php echo esc_attr($rbtxFmt(($rbtxVy1 + $rbtxVy2) / 2)); ?>)"><?php echo View::e($rbtxVlabel); ?></text>
    </svg>
    <?php endif; ?>
    <table class="rbtx-titleblock" aria-label="Drawing title block"><tbody>
      <tr><th scope="row">Part</th><td><?php echo View::e($rbtxPart['mpn']); ?></td></tr>
      <tr><th scope="row"><?php echo $rbtxMaterial ? 'Material' : ($rbtxScrew ? 'Screw' : ($rbtxBearing ? 'Bearing' : ($rbtxServo ? 'Case' : 'Package'))); ?></th><td><?php echo View::e($rbtxDraw['label']); ?><?php echo $rbtxDraw['h'] !== null ? ', ' . View::e($rbtxFmt((float) $rbtxDraw['h'])) . ($rbtxScrew ? ' mm head height' : ($rbtxBearing ? ' mm wide' : ($rbtxServo ? ' mm deep' : ' mm high'))) : ''; ?></td></tr>
      <tr><th scope="row">Source</th><td><?php echo $rbtxStd ? 'Standard table' : 'Maker&#8217;s page'; ?> · <?php echo View::e($rbtxChecked); ?></td></tr>
    </tbody></table>
    <figcaption class="rbtx-fine"><?php echo $rbtxMaterial ? 'Our drawing: the maker\'s hardness on the Shore 00 scale, and the skin wall of our design. Not to scale across the two views.' : ($rbtxScrew ? 'Our drawing of one size from the standard table, to scale. Thread and socket are indicative.' : ($rbtxBearing ? 'Our drawing of the bearing size stated by the maker, to scale. Seal and balls are indicative.' : ($rbtxServo ? 'Our drawing of the case size stated by the maker, to scale. The horn is indicative.' : 'Our drawing of the body size stated by the maker, to scale. Leads and pads are indicative.'))); ?></figcaption>
  </figure>
</section>

<section class="rbtx-wrap rbtx-block" id="specs" aria-labelledby="rbtx-specs">
  <h2 id="rbtx-specs"><?php echo View::e((string) ($rbtxPart['name'] ?? $rbtxPart['mpn'])); ?> specifications</h2>
  <p class="rbtx-sub">Each value with its source and the day it was read. A field we have not read stays amber, never guessed.</p>
  <table class="rbtx-table is-specs">
    <thead><tr><th scope="col">Fact</th><th scope="col">Value</th><th scope="col">Source</th><th scope="col">Checked</th><th scope="col">Truth</th></tr></thead>
    <tbody>
      <?php foreach ((array) $rbtxPart['facts'] as $rbtxFact) : ?>
        <tr>
          <td data-label="Fact"><?php echo View::e($rbtxFact[0]); ?></td>
          <td class="rbtx-mono<?php echo $rbtxFact[2] === 'verify' ? ' is-verify' : ''; ?>" data-label="Value"><?php echo View::e($rbtxFact[1]); ?></td>
          <td class="rbtx-small" data-label="Source"><?php echo View::e($rbtxPart['source_name']); ?></td>
          <td class="rbtx-mono" data-label="Checked"><?php echo $rbtxFact[2] === 'maker' ? View::e($rbtxChecked) : ''; ?></td>
          <td data-label="Truth"><?php echo $rbtxFact[2] === 'maker' ? View::chip('maker') : View::chip('verify', 'To read'); // phpcs:ignore ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<section class="rbtx-wrap rbtx-block rbtx-two" id="used">
  <div>
    <h2>Where <?php echo View::e((string) ($rbtxPart['name'] ?? $rbtxPart['mpn'])); ?> is used</h2>
    <p class="rbtx-sub">One page for the part; each robot that uses it points here.</p>
    <table class="rbtx-table">
      <thead><tr><th scope="col">Robot</th><th scope="col">Tree ID</th><th scope="col">Job</th><th scope="col">Qty</th></tr></thead>
      <tbody>
        <?php foreach ((array) $rbtxPart['used'] as $rbtxUse) : ?>
          <tr>
            <td data-label="Robot"><a href="<?php echo esc_url(home_url('/robots/elin/')); ?>"><?php echo View::e($rbtxUse[0]); ?></a></td>
            <td class="rbtx-mono" data-label="Tree ID"><a href="<?php echo esc_url(home_url('/robots/elin/head/#' . strtolower(str_replace('.', '-', (string) $rbtxUse[1])))); ?>"><?php echo View::e($rbtxUse[1]); ?></a></td>
            <td data-label="Job"><?php echo View::e($rbtxUse[2]); ?></td>
            <td class="rbtx-mono" data-label="Qty"><?php echo (int) $rbtxUse[3]; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <h3>Its job in the head</h3>
    <p><?php echo View::e($rbtxPart['job']); ?></p>
    <p class="rbtx-chips"><?php echo View::chip('design', 'The job is our design'); ?></p>
  </div>
  <figure class="rbtx-panel-pic is-dark">
    <a href="<?php echo esc_url(home_url('/robots/elin/head/#' . strtolower(str_replace('.', '-', (string) ($rbtxPart['used'][0][1] ?? ''))))); ?>">
      <?php echo View::img(View::picture('elin-xray'), 'X-ray view of Elin\'s head: motors, eyes, jaw and neck inside a see-through skin', '(max-width: 900px) 100vw, 520px'); // phpcs:ignore ?>
    </a>
    <figcaption>In the 3D model: Elin's head, see-through. The picture links to this part's line on the head page.</figcaption>
  </figure>
</section>

<?php if ((array) $rbtxPart['codes'] !== array()) : ?>
<section class="rbtx-wrap rbtx-block" aria-labelledby="rbtx-codes">
  <h2 id="rbtx-codes">Ordering codes and related parts</h2>
  <p class="rbtx-sub">A different part number gets its own page; a packing suffix stays on this page.</p>
  <ul class="rbtx-codes">
    <?php foreach ((array) $rbtxPart['codes'] as $rbtxCode) : ?>
      <li><span class="rbtx-mono"><?php echo View::e($rbtxCode[0]); ?></span> <?php echo View::e($rbtxCode[1]); ?></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="rbtx-wrap rbtx-block rbtx-note">
  <p>RobbottX is not the maker of <?php echo View::e($rbtxPart['mpn']); ?>. The numbers on this page are copied from <?php echo View::e($rbtxPart['maker']); ?>'s own page with the date we read them; check the maker's data sheet before you design or buy.</p>
</section>
