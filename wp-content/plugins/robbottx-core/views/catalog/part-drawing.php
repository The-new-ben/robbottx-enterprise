<?php
/**
 * Drawing of one part to scale, used on its page: chip, servo, bearing, screw, material or fastener.
 *
 * Expects $rbtxPart, $rbtxDraw, $rbtxChecked and the $rbtx type flags from part.php.
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH') || ! isset($rbtxPart, $rbtxDraw)) {
    exit;
}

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
  <?php elseif ($rbtxFast) : ?>
  <?php
  // Standard fastener drawings (design board artboard FastenerPage, 21 Dec 2026): one size from the standard table, to scale.
  // Screws from the front, washer and nut from the top with a section or side view, the dowel pin from the side. A countersunk
  // part with 'alt_w' also outlines the older DIN head, dashed: quiet grey, because amber on this site means "not read yet".
  $rbtxT = (string) $rbtxDraw['type'];
  $rbtxN = static fn (float $value): string => sprintf('%.1f', $value);
  $rbtxLine = static fn (float $x1, float $y1, float $x2, float $y2, string $stroke = '#22272B', string $more = ''): string => '<line x1="' . $rbtxN($x1) . '" y1="' . $rbtxN($y1) . '" x2="' . $rbtxN($x2) . '" y2="' . $rbtxN($y2) . '" stroke="' . $stroke . '"' . $more . '/>';
  $rbtxArrows = ' marker-start="url(#rbtx-arrow)" marker-end="url(#rbtx-arrow)"';
  $rbtxText = static fn (float $x, float $y, string $text, string $class = 'rbtx-svg-dim', string $more = ''): string => '<text x="' . $rbtxN($x) . '" y="' . $rbtxN($y) . '" class="' . $class . '"' . $more . '>' . View::e($text) . '</text>';
  $rbtxQuiet = ' style="letter-spacing:0"';
  $rbtxHd = static fn (float $x1, float $x2, float $y, string $text, bool $quiet = false): string => $rbtxLine($x1, $y, $x2, $y, $quiet ? '#4A5257' : '#22272B', $rbtxArrows) . $rbtxText(($x1 + $x2) / 2, $y - 8, $text, $quiet ? 'rbtx-svg-label' : 'rbtx-svg-dim', ' text-anchor="middle"' . ($quiet ? $rbtxQuiet : ''));
  $rbtxVd = static fn (float $x, float $y1, float $y2, string $text, string $sub = ''): string => $rbtxLine($x, $y1, $x, $y2, '#22272B', $rbtxArrows) . $rbtxText($x + 10, ($y1 + $y2) / 2 + ($sub !== '' ? -2 : 5), $text) . ($sub !== '' ? $rbtxText($x + 10, ($y1 + $y2) / 2 + 15, $sub, 'rbtx-svg-label', $rbtxQuiet) : '');
  $rbtxVr = static fn (float $y1, float $y2, string $text): string => $rbtxLine(392, $y1, 392, $y2, '#22272B', $rbtxArrows) . $rbtxText(404, ($y1 + $y2) / 2, $text, 'rbtx-svg-dim', ' text-anchor="middle" transform="rotate(-90 404 ' . $rbtxN(($y1 + $y2) / 2) . ')"');
  $rbtxThread = static function (float $x, float $w, float $y1, float $y2, float $pitch) use ($rbtxN): string {
      $out = '<rect x="' . $rbtxN($x) . '" y="' . $rbtxN($y1) . '" width="' . $rbtxN($w) . '" height="' . $rbtxN($y2 - $y1) . '" fill="#4A5257"/><g stroke="#C9D0D3" stroke-width="1.5">';
      for ($y = $y1 + $pitch; $y < $y2 - 2; $y += $pitch) {
          $out .= '<line x1="' . $rbtxN($x) . '" y1="' . $rbtxN($y) . '" x2="' . $rbtxN($x + $w) . '" y2="' . $rbtxN($y - $pitch * 0.4) . '"/>';
      }
      return $out . '</g>';
  };
  $rbtxH = $rbtxDraw['h'] !== null ? (float) $rbtxDraw['h'] : 0.0;
  $rbtxSvg = '';
  $rbtxView = 'FRONT';
  if ($rbtxT === 'button' || $rbtxT === 'countersunk') {
      $rbtxCs = $rbtxT === 'countersunk';
      $rbtxLen = (float) $rbtxDraw['len'];
      $rbtxTotal = $rbtxCs ? $rbtxLen : $rbtxH + $rbtxLen;
      $rbtxS = min(250 / $rbtxTotal, 200 / $rbtxW);
      $rbtxCx = $rbtxCs ? 160 : 165;
      $rbtxTop = $rbtxCs ? 104 : 84;
      $rbtxXa = $rbtxCx - $rbtxW * $rbtxS / 2;
      $rbtxXb = $rbtxCx + $rbtxW * $rbtxS / 2;
      $rbtxYk = $rbtxTop + $rbtxH * $rbtxS;
      $rbtxYb = $rbtxTop + $rbtxTotal * $rbtxS;
      $rbtxSw = (float) $rbtxDraw['dia'] * $rbtxS;
      $rbtxSx = $rbtxCx - $rbtxSw / 2;
      $rbtxSvg .= $rbtxThread($rbtxSx, $rbtxSw, $rbtxYk, $rbtxYb, max((float) $rbtxDraw['pitch'] * $rbtxS, 4));
      if ($rbtxCs) {
          $rbtxSvg .= '<polygon points="' . $rbtxN($rbtxXa) . ',' . $rbtxN($rbtxTop) . ' ' . $rbtxN($rbtxXb) . ',' . $rbtxN($rbtxTop) . ' ' . $rbtxN($rbtxSx + $rbtxSw) . ',' . $rbtxN($rbtxYk) . ' ' . $rbtxN($rbtxSx) . ',' . $rbtxN($rbtxYk) . '" fill="#22272B"/>';
      } else {
          $rbtxSvg .= '<path d="M' . $rbtxN($rbtxXa) . ' ' . $rbtxN($rbtxYk) . 'A' . $rbtxN($rbtxW * $rbtxS / 2) . ' ' . $rbtxN($rbtxH * $rbtxS) . ' 0 0 1 ' . $rbtxN($rbtxXb) . ' ' . $rbtxN($rbtxYk) . 'Z" fill="#22272B"/>';
      }
      $rbtxSock = (float) $rbtxDraw['socket'] * $rbtxS;
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxCx - $rbtxSock / 2) . '" y="' . $rbtxN($rbtxTop + 3) . '" width="' . $rbtxN($rbtxSock) . '" height="' . $rbtxN((float) $rbtxDraw['socket_t'] * $rbtxS - 3) . '" fill="none" stroke="#C9D0D3" stroke-width="2" stroke-dasharray="6 4"/>';
      $rbtxSub = '';
      if ($rbtxCs && isset($rbtxDraw['alt_w'])) {
          $rbtxAw = (float) $rbtxDraw['alt_w'] * $rbtxS;
          $rbtxAk = $rbtxTop + (float) $rbtxDraw['alt_h'] * $rbtxS;
          $rbtxSvg .= '<polygon points="' . $rbtxN($rbtxCx - $rbtxAw / 2) . ',' . $rbtxN($rbtxTop) . ' ' . $rbtxN($rbtxCx + $rbtxAw / 2) . ',' . $rbtxN($rbtxTop) . ' ' . $rbtxN($rbtxSx + $rbtxSw) . ',' . $rbtxN($rbtxAk) . ' ' . $rbtxN($rbtxSx) . ',' . $rbtxN($rbtxAk) . '" fill="none" stroke="#F3F4F1" stroke-width="1.5" stroke-dasharray="5 4"/>';
          $rbtxSvg .= $rbtxHd($rbtxCx - $rbtxAw / 2, $rbtxCx + $rbtxAw / 2, $rbtxTop - 50, (string) $rbtxDraw['alt_label'], true);
          $rbtxSub = (string) $rbtxDraw['alt_h_label'];
      }
      $rbtxSvg .= $rbtxHd($rbtxXa, $rbtxXb, $rbtxTop - 20, (string) ($rbtxDraw['w_label'] ?? 'dk ' . $rbtxFmt($rbtxW)));
      $rbtxSvg .= $rbtxVd($rbtxXb + 16, $rbtxTop, $rbtxYk, 'k ' . $rbtxFmt($rbtxH), $rbtxSub);
      $rbtxSvg .= $rbtxVr($rbtxCs ? $rbtxTop : $rbtxYk, $rbtxYb, 'length ' . $rbtxFmt($rbtxLen) . ' mm' . ($rbtxCs ? ', head included' : ''));
  } elseif ($rbtxT === 'washer') {
      $rbtxView = 'TOP AND SECTION';
      $rbtxS = min(190 / $rbtxW, 30);
      $rbtxCx = 175;
      $rbtxCy = 166;
      $rbtxRo = $rbtxW * $rbtxS / 2;
      $rbtxRi = $rbtxBore * $rbtxS / 2;
      $rbtxSvg .= '<circle cx="' . $rbtxN($rbtxCx) . '" cy="' . $rbtxN($rbtxCy) . '" r="' . $rbtxN($rbtxRo) . '" fill="#22272B"/>';
      $rbtxSvg .= '<circle cx="' . $rbtxN($rbtxCx) . '" cy="' . $rbtxN($rbtxCy) . '" r="' . $rbtxN($rbtxRi) . '" fill="#F2F3F3" stroke="#22272B" stroke-width="2"/>';
      $rbtxSvg .= $rbtxHd($rbtxCx - $rbtxRo, $rbtxCx + $rbtxRo, $rbtxCy - $rbtxRo - 20, 'd2 ' . $rbtxFmt($rbtxW));
      $rbtxSvg .= $rbtxHd($rbtxCx - $rbtxRi, $rbtxCx + $rbtxRi, $rbtxCy + 6, 'd1 ' . $rbtxFmt($rbtxBore));
      $rbtxYs = $rbtxCy + $rbtxRo + 54;
      $rbtxHh = max($rbtxH * $rbtxS, 4);
      $rbtxSvg .= $rbtxText($rbtxCx - $rbtxRo, $rbtxYs - 14, 'SECTION', 'rbtx-svg-label');
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxCx - $rbtxRo) . '" y="' . $rbtxN($rbtxYs) . '" width="' . $rbtxN($rbtxRo - $rbtxRi) . '" height="' . $rbtxN($rbtxHh) . '" fill="#22272B"/>';
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxCx + $rbtxRi) . '" y="' . $rbtxN($rbtxYs) . '" width="' . $rbtxN($rbtxRo - $rbtxRi) . '" height="' . $rbtxN($rbtxHh) . '" fill="#22272B"/>';
      $rbtxSvg .= $rbtxLine($rbtxCx, $rbtxYs - 10, $rbtxCx, $rbtxYs + $rbtxHh + 10, '#4A5257', ' stroke-dasharray="8 3 2 3"');
      $rbtxSvg .= $rbtxLine($rbtxCx + $rbtxRo + 4, $rbtxYs, $rbtxCx + $rbtxRo + 30, $rbtxYs, '#4A5257') . $rbtxLine($rbtxCx + $rbtxRo + 4, $rbtxYs + $rbtxHh, $rbtxCx + $rbtxRo + 30, $rbtxYs + $rbtxHh, '#4A5257');
      $rbtxSvg .= $rbtxText($rbtxCx + $rbtxRo + 36, $rbtxYs + $rbtxHh / 2 + 5, 'h ' . $rbtxFmt($rbtxH));
  } elseif ($rbtxT === 'nut') {
      $rbtxView = 'TOP AND SIDE';
      $rbtxSf = $rbtxD;
      $rbtxS = min(170 / ($rbtxSf * 2 / sqrt(3)), 28);
      $rbtxR = $rbtxSf / sqrt(3) * $rbtxS;
      $rbtxCx = 175;
      $rbtxCy = 58 + $rbtxSf * $rbtxS / 2;
      $rbtxPts = array();
      for ($rbtxI = 0; $rbtxI < 6; $rbtxI++) {
          $rbtxPts[] = $rbtxN($rbtxCx + $rbtxR * cos(deg2rad(60 * $rbtxI))) . ',' . $rbtxN($rbtxCy + $rbtxR * sin(deg2rad(60 * $rbtxI)));
      }
      $rbtxSvg .= '<polygon points="' . implode(' ', $rbtxPts) . '" fill="#22272B"/>';
      $rbtxSvg .= '<circle cx="' . $rbtxN($rbtxCx) . '" cy="' . $rbtxN($rbtxCy) . '" r="' . $rbtxN((float) $rbtxDraw['dia'] * $rbtxS / 2) . '" fill="#F2F3F3" stroke="#22272B" stroke-width="2"/>';
      $rbtxSvg .= $rbtxVd($rbtxCx + $rbtxR + 16, $rbtxCy - $rbtxSf * $rbtxS / 2, $rbtxCy + $rbtxSf * $rbtxS / 2, 's ' . $rbtxFmt($rbtxSf), 'across flats');
      $rbtxYs = $rbtxCy + $rbtxSf * $rbtxS / 2 + 46;
      $rbtxMh = $rbtxH * $rbtxS;
      $rbtxSvg .= $rbtxText($rbtxCx - $rbtxR, $rbtxYs - 12, 'SIDE', 'rbtx-svg-label');
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxCx - $rbtxR) . '" y="' . $rbtxN($rbtxYs) . '" width="' . $rbtxN(2 * $rbtxR) . '" height="' . $rbtxN($rbtxMh) . '" fill="#22272B"/>';
      $rbtxSvg .= $rbtxLine($rbtxCx - $rbtxR / 2, $rbtxYs, $rbtxCx - $rbtxR / 2, $rbtxYs + $rbtxMh, '#C9D0D3', ' stroke-width="1.5"') . $rbtxLine($rbtxCx + $rbtxR / 2, $rbtxYs, $rbtxCx + $rbtxR / 2, $rbtxYs + $rbtxMh, '#C9D0D3', ' stroke-width="1.5"');
      $rbtxSvg .= $rbtxVd($rbtxCx + $rbtxR + 16, $rbtxYs, $rbtxYs + $rbtxMh, 'm ' . $rbtxFmt($rbtxH));
  } elseif ($rbtxT === 'shoulder') {
      // Shoulder screw from the maker's table: head, ground shoulder, a short groove, then the thinner thread.
      $rbtxLen = (float) $rbtxDraw['len'];
      $rbtxTl = (float) $rbtxDraw['tlen'];
      $rbtxS = min(290 / ($rbtxH + $rbtxLen + $rbtxTl), 26);
      $rbtxCx = 170;
      $rbtxTop = 76;
      $rbtxXa = $rbtxCx - $rbtxW * $rbtxS / 2;
      $rbtxXb = $rbtxCx + $rbtxW * $rbtxS / 2;
      $rbtxYk = $rbtxTop + $rbtxH * $rbtxS;
      $rbtxYl = $rbtxYk + $rbtxLen * $rbtxS;
      $rbtxYb = $rbtxYl + $rbtxTl * $rbtxS;
      $rbtxDw = (float) $rbtxDraw['dia'] * $rbtxS;
      $rbtxTw = (float) $rbtxDraw['thread'] * $rbtxS;
      $rbtxGr = 0.6 * $rbtxS;
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxXa) . '" y="' . $rbtxN($rbtxTop) . '" width="' . $rbtxN($rbtxW * $rbtxS) . '" height="' . $rbtxN($rbtxH * $rbtxS) . '" rx="2" fill="#22272B"/>';
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxCx - $rbtxDw / 2) . '" y="' . $rbtxN($rbtxYk) . '" width="' . $rbtxN($rbtxDw) . '" height="' . $rbtxN($rbtxLen * $rbtxS) . '" fill="#0B7A6E"/>';
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxCx - $rbtxTw * 0.4) . '" y="' . $rbtxN($rbtxYl) . '" width="' . $rbtxN($rbtxTw * 0.8) . '" height="' . $rbtxN($rbtxGr) . '" fill="#22272B"/>';
      $rbtxSvg .= $rbtxThread($rbtxCx - $rbtxTw / 2, $rbtxTw, $rbtxYl + $rbtxGr, $rbtxYb, max((float) $rbtxDraw['pitch'] * $rbtxS, 4));
      $rbtxSock = (float) $rbtxDraw['socket'] * $rbtxS;
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxCx - $rbtxSock / 2) . '" y="' . $rbtxN($rbtxTop + 3) . '" width="' . $rbtxN($rbtxSock) . '" height="' . $rbtxN((float) $rbtxDraw['socket_t'] * $rbtxS - 3) . '" fill="none" stroke="#C9D0D3" stroke-width="2" stroke-dasharray="6 4"/>';
      $rbtxSvg .= $rbtxHd($rbtxXa, $rbtxXb, $rbtxTop - 20, 'd3 ' . $rbtxFmt($rbtxW));
      $rbtxSvg .= $rbtxVd($rbtxXb + 16, $rbtxTop, $rbtxYk, 'l3 ' . $rbtxFmt($rbtxH));
      $rbtxSvg .= $rbtxVd($rbtxXb + 16, $rbtxYk, $rbtxYl, 'l1 ' . $rbtxFmt($rbtxLen), 'shoulder length');
      $rbtxSvg .= $rbtxVd($rbtxXb + 16, $rbtxYl, $rbtxYb, 'l2 ' . $rbtxFmt($rbtxTl), 'thread length');
      $rbtxYm = ($rbtxYk + $rbtxYl) / 2;
      $rbtxYt = ($rbtxYl + $rbtxGr + $rbtxYb) / 2;
      $rbtxSvg .= $rbtxLine($rbtxCx - $rbtxDw / 2, $rbtxYm, $rbtxXa - 14, $rbtxYm, '#22272B', ' stroke-width="0.8"') . $rbtxText($rbtxXa - 20, $rbtxYm + 5, 'd1 ' . $rbtxFmt((float) $rbtxDraw['dia']), 'rbtx-svg-dim', ' text-anchor="end"');
      $rbtxSvg .= $rbtxLine($rbtxCx - $rbtxTw / 2, $rbtxYt, $rbtxXa - 14, $rbtxYt, '#22272B', ' stroke-width="0.8"') . $rbtxText($rbtxXa - 20, $rbtxYt + 5, 'M' . $rbtxFmt((float) $rbtxDraw['thread']), 'rbtx-svg-dim', ' text-anchor="end"');
  } elseif ($rbtxT === 'plug') {
      // The contact side of a plug: contacts at the maker's pitch, numbered, inside an outline we simplified.
      $rbtxView = 'CONTACT SIDE';
      $rbtxCount = (int) $rbtxDraw['circuits'];
      $rbtxPt = (float) $rbtxDraw['pitch'];
      $rbtxNames = array_values((array) ($rbtxDraw['names'] ?? array()));
      $rbtxS = min(300 / $rbtxW, 180 / $rbtxD);
      $rbtxCx = 210;
      $rbtxCy = 210;
      $rbtxXa = $rbtxCx - $rbtxW * $rbtxS / 2;
      $rbtxYa = $rbtxCy - $rbtxD * $rbtxS / 2;
      $rbtxYb = $rbtxCy + $rbtxD * $rbtxS / 2;
      $rbtxHs = (float) $rbtxDraw['hole'] * $rbtxS;
      $rbtxAt = static fn (int $i): float => $rbtxCx + ($i - ($rbtxCount - 1) / 2) * $rbtxPt * $rbtxS;
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxCx - 0.17 * $rbtxW * $rbtxS) . '" y="' . $rbtxN($rbtxYa - 14) . '" width="' . $rbtxN(0.34 * $rbtxW * $rbtxS) . '" height="20" rx="3" fill="#4A5257"/>';
      $rbtxSvg .= '<rect x="' . $rbtxN($rbtxXa) . '" y="' . $rbtxN($rbtxYa) . '" width="' . $rbtxN($rbtxW * $rbtxS) . '" height="' . $rbtxN($rbtxD * $rbtxS) . '" rx="8" fill="#22272B"/>';
      for ($rbtxI = 0; $rbtxI < $rbtxCount; $rbtxI++) {
          $rbtxSvg .= '<rect x="' . $rbtxN($rbtxAt($rbtxI) - $rbtxHs / 2) . '" y="' . $rbtxN($rbtxCy - $rbtxHs / 2) . '" width="' . $rbtxN($rbtxHs) . '" height="' . $rbtxN($rbtxHs) . '" rx="2" fill="#F3F4F1"/>';
          $rbtxSvg .= '<rect x="' . $rbtxN($rbtxAt($rbtxI) - $rbtxHs * 0.24) . '" y="' . $rbtxN($rbtxCy - $rbtxHs * 0.24) . '" width="' . $rbtxN($rbtxHs * 0.48) . '" height="' . $rbtxN($rbtxHs * 0.48) . '" fill="#0B7A6E"/>';
          $rbtxSvg .= $rbtxText($rbtxAt($rbtxI), $rbtxYb + 26, (string) ($rbtxI + 1), 'rbtx-svg-dim', ' text-anchor="middle"');
          if (isset($rbtxNames[$rbtxI])) {
              $rbtxSvg .= $rbtxText($rbtxAt($rbtxI), $rbtxYb + 46, (string) $rbtxNames[$rbtxI], 'rbtx-svg-dim', ' text-anchor="middle"');
          }
      }
      $rbtxYd = $rbtxYa - 44;
      $rbtxSvg .= $rbtxLine($rbtxAt(0), $rbtxYd - 6, $rbtxAt(0), $rbtxCy - $rbtxHs / 2, '#4A5257', ' stroke-width="0.8" stroke-dasharray="4 3"') . $rbtxLine($rbtxAt(1), $rbtxYd - 6, $rbtxAt(1), $rbtxCy - $rbtxHs / 2, '#4A5257', ' stroke-width="0.8" stroke-dasharray="4 3"');
      $rbtxSvg .= $rbtxHd($rbtxAt(0), $rbtxAt(1), $rbtxYd, $rbtxFmt($rbtxPt) . ' mm');
      if ($rbtxCount > 2) {
          $rbtxSvg .= $rbtxHd($rbtxAt(0), $rbtxAt($rbtxCount - 1), $rbtxYb + ($rbtxNames === array() ? 62 : 82), $rbtxFmt($rbtxPt * ($rbtxCount - 1)) . ' mm, first to last');
      }
  } else {
      $rbtxView = 'SIDE';
      $rbtxLen = (float) $rbtxDraw['len'];
      $rbtxS = min(270 / $rbtxLen, 30);
      $rbtxCx = 170;
      $rbtxTop = 76;
      $rbtxDw = $rbtxW * $rbtxS;
      $rbtxC = (float) $rbtxDraw['chamfer'] * $rbtxS;
      $rbtxXa = $rbtxCx - $rbtxDw / 2;
      $rbtxXb = $rbtxCx + $rbtxDw / 2;
      $rbtxYb = $rbtxTop + $rbtxLen * $rbtxS;
      $rbtxPts = array(array($rbtxXa + $rbtxC, $rbtxTop), array($rbtxXb - $rbtxC, $rbtxTop), array($rbtxXb, $rbtxTop + $rbtxC), array($rbtxXb, $rbtxYb - $rbtxC), array($rbtxXb - $rbtxC, $rbtxYb), array($rbtxXa + $rbtxC, $rbtxYb), array($rbtxXa, $rbtxYb - $rbtxC), array($rbtxXa, $rbtxTop + $rbtxC));
      $rbtxSvg .= '<polygon points="' . implode(' ', array_map(static fn (array $p): string => $rbtxN($p[0]) . ',' . $rbtxN($p[1]), $rbtxPts)) . '" fill="#22272B"/>';
      $rbtxSvg .= $rbtxHd($rbtxXa, $rbtxXb, $rbtxTop - 20, 'd ' . (string) ($rbtxDraw['w_label'] ?? $rbtxFmt($rbtxW)));
      $rbtxSvg .= $rbtxLine($rbtxXa + 3, $rbtxTop + 3, $rbtxXa - 34, $rbtxTop + 30, '#22272B', ' stroke-width="0.8"') . $rbtxText($rbtxXa - 38, $rbtxTop + 46, 'c ' . $rbtxFmt((float) $rbtxDraw['chamfer']), 'rbtx-svg-dim', ' text-anchor="end"');
      $rbtxSvg .= $rbtxVr($rbtxTop, $rbtxYb, 'length ' . $rbtxFmt($rbtxLen) . ' mm');
  }
  $rbtxKind = array('button' => 'button head screw, front view', 'countersunk' => 'countersunk screw, front view', 'washer' => 'washer, top view and section', 'nut' => 'hex nut, top and side view', 'pin' => 'dowel pin, side view', 'shoulder' => 'shoulder screw, front view', 'plug' => 'plug, contact side')[$rbtxT];
  $rbtxSizes = array(
      'button' => 'head ' . $rbtxFmt($rbtxW) . ' mm across, ' . $rbtxFmt($rbtxH) . ' mm high, length ' . $rbtxFmt((float) ($rbtxDraw['len'] ?? 0)) . ' mm',
      'countersunk' => 'head ' . $rbtxFmt($rbtxW) . ' mm across, ' . $rbtxFmt($rbtxH) . ' mm high, length ' . $rbtxFmt((float) ($rbtxDraw['len'] ?? 0)) . ' mm with the head',
      'washer' => 'outside ' . $rbtxFmt($rbtxW) . ' mm, hole ' . $rbtxFmt($rbtxBore) . ' mm, ' . $rbtxFmt($rbtxH) . ' mm thick',
      'nut' => $rbtxFmt($rbtxD) . ' mm across flats, ' . $rbtxFmt($rbtxH) . ' mm high',
      'shoulder' => 'shoulder ' . $rbtxFmt((float) ($rbtxDraw['dia'] ?? 0)) . ' mm across and ' . $rbtxFmt((float) ($rbtxDraw['len'] ?? 0)) . ' mm long, head ' . $rbtxFmt($rbtxW) . ' mm across',
      'plug' => (int) ($rbtxDraw['circuits'] ?? 0) . ' contacts, ' . $rbtxFmt((float) ($rbtxDraw['pitch'] ?? 0)) . ' mm apart',
      'pin' => $rbtxFmt($rbtxW) . ' mm across, ' . $rbtxFmt((float) ($rbtxDraw['len'] ?? 0)) . ' mm long',
  )[$rbtxT];
  ?>
  <svg viewBox="0 0 420 420" role="img" aria-labelledby="rbtx-draw-t">
    <title id="rbtx-draw-t"><?php echo View::e($rbtxPart['mpn'] . ' ' . $rbtxDraw['label'] . ' ' . $rbtxKind . ', to scale: ' . $rbtxSizes); ?></title>
    <defs>
      <pattern id="rbtx-grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M20 0H0V20" fill="none" stroke="#DCE1E3" stroke-width="1"/></pattern>
      <marker id="rbtx-arrow" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 1L10 5L0 9z" fill="#22272B"/></marker>
    </defs>
    <rect width="420" height="420" fill="url(#rbtx-grid)"/>
    <text x="16" y="24" class="rbtx-svg-label"><?php echo View::e($rbtxView); ?></text>
    <?php echo $rbtxSvg; // phpcs:ignore -- numbers from sprintf, words through View::e ?>
    <?php if (isset($rbtxDraw['alt_key'])) : ?>
    <text x="16" y="404" class="rbtx-svg-label" style="letter-spacing:0"><?php echo View::e((string) $rbtxDraw['alt_key']); ?></text>
    <?php endif; ?>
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
    <tr><th scope="row"><?php echo $rbtxMaterial ? 'Material' : ($rbtxFast ? array('button' => 'Screw', 'countersunk' => 'Screw', 'washer' => 'Washer', 'nut' => 'Nut', 'pin' => 'Pin', 'shoulder' => 'Screw', 'plug' => 'Plug')[$rbtxDraw['type']] : ($rbtxScrew ? 'Screw' : ($rbtxBearing ? 'Bearing' : ($rbtxServo ? 'Case' : 'Package')))); ?></th><td><?php echo View::e($rbtxDraw['label']); ?><?php echo $rbtxDraw['h'] !== null ? ', ' . View::e($rbtxFmt((float) $rbtxDraw['h'])) . ($rbtxFast ? array('button' => ' mm head height', 'countersunk' => ' mm head height', 'washer' => ' mm thick', 'nut' => ' mm high', 'pin' => ' mm', 'shoulder' => ' mm head height', 'plug' => ' mm')[$rbtxDraw['type']] : ($rbtxScrew ? ' mm head height' : ($rbtxBearing ? ' mm wide' : ($rbtxServo ? ' mm deep' : ' mm high')))) : ''; ?></td></tr>
    <tr><th scope="row">Source</th><td><?php echo $rbtxStd ? 'Standard table' : 'Maker&#8217;s page'; ?> · <?php echo View::e($rbtxChecked); ?></td></tr>
  </tbody></table>
  <figcaption class="rbtx-fine"><?php echo $rbtxMaterial ? 'Our drawing: the maker\'s hardness on the Shore 00 scale, and the skin wall of our design. Not to scale across the two views.' : ($rbtxFast ? View::e(isset($rbtxDraw['caption']) ? (string) $rbtxDraw['caption'] : 'Our drawing of one size from the standard table, to scale. ' . (string) ($rbtxDraw['note'] ?? '')) : ($rbtxScrew ? 'Our drawing of one size from the standard table, to scale. Thread and socket are indicative.' : ($rbtxBearing ? 'Our drawing of the bearing size stated by the maker, to scale. Seal and balls are indicative.' : ($rbtxServo ? 'Our drawing of the case size stated by the maker, to scale. The horn is indicative.' : 'Our drawing of the body size stated by the maker, to scale. Leads and pads are indicative.')))); ?></figcaption>
</figure>
