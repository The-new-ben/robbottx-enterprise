<?php
/**
 * Part page: robbottx.com/parts/<part-number>/
 *
 * The robot is on every part page: Elin's face over her mechanics, with this part lit where it sits.
 * Everything here is readable without JavaScript; part.js adds the slider, the inputs and the map of the head.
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
$rbtxData = Catalog::data();
$rbtxSum = (array) ($rbtxData['summary'] ?? array());
$rbtxChecked = View::date((string) $rbtxPart['checked']);
$rbtxDraw = (array) $rbtxPart['drawing'];
$rbtxServo = ($rbtxDraw['type'] ?? '') === 'servo';
$rbtxBearing = ($rbtxDraw['type'] ?? '') === 'bearing';
$rbtxBore = (float) ($rbtxDraw['bore'] ?? 0);
$rbtxScrew = ($rbtxDraw['type'] ?? '') === 'screw';
$rbtxStd = ! empty($rbtxPart['standard']);
$rbtxMaterial = ($rbtxDraw['type'] ?? '') === 'material';
$rbtxFast = in_array((string) ($rbtxDraw['type'] ?? ''), array('button', 'countersunk', 'washer', 'nut', 'pin', 'shoulder', 'plug'), true);
$rbtxName = (string) ($rbtxPart['name'] ?? $rbtxPart['mpn']);
$rbtxShort = (string) ($rbtxPart['short'] ?? $rbtxName);
$rbtxRobot = Catalog::asset('robot/');
$rbtxLit = array_map('strval', (array) ($rbtxPart['lit'] ?? array()));
$rbtxUses = array_values((array) $rbtxPart['used']);
$rbtxFile = static fn (string $id): string => strtolower(str_replace('.', '-', $id));
$rbtxHeadUrl = static fn (string $id): string => home_url('/robots/elin/head/#' . $rbtxFile($id));

// The lit layer: one transparent picture per line of the parts list, all from the same camera.
$rbtxGlow = static function (array $ids) use ($rbtxRobot, $rbtxFile): string {
    $html = '';
    foreach ($ids as $id) {
        $html .= '<img src="' . esc_url($rbtxRobot . $rbtxFile((string) $id) . '.webp') . '" alt="" width="688" height="800" data-line="' . esc_attr((string) $id) . '" decoding="async">';
    }

    return $html;
};
// A part too small to see gets a ring at its exact place, measured from the same pictures.
$rbtxSpots = static function (array $ids) use ($rbtxPart): string {
    $html = '';
    foreach ((array) ($rbtxPart['spots'] ?? array()) as $spot) {
        if (in_array($spot[0], $ids, true)) {
            $html .= sprintf('<b data-line="%s" style="left:%.1F%%;top:%.1F%%"></b>', esc_attr((string) $spot[0]), (float) $spot[1], (float) $spot[2]);
        }
    }

    return '<div class="rbtx-spots" data-spots aria-hidden="true">' . $html . '</div>';
};
$rbtxStage = static function (string $which, array $ids, bool $face, bool $slider, bool $first) use ($rbtxRobot, $rbtxGlow, $rbtxSpots, $rbtxShort): string {
    $load = $first ? ' fetchpriority="high"' : ' loading="lazy"';
    $html = '<div class="rbtx-stage" data-stage="' . esc_attr($which) . '">'
        . '<div class="rbtx-mech"><img src="' . esc_url($rbtxRobot . 'mech.webp') . '" alt="' . esc_attr($first ? 'Inside Elin\'s head: motors, eyes, jaw and neck, with the ' . $rbtxShort . ' lit' : '') . '" width="1032" height="1200" decoding="async"' . $load . '></div>'
        . '<div class="rbtx-hot" data-lit>' . $rbtxGlow($ids) . '</div>';
    if ($face) {
        $html .= '<div class="rbtx-face"><img src="' . esc_url($rbtxRobot . 'face.webp') . '" alt="' . esc_attr($first ? 'Elin, a humanoid robot character with a human face (illustration)' : '') . '" width="860" height="1000" decoding="async"' . $load . '></div>'
            . '<div class="rbtx-ghost" data-lit>' . $rbtxGlow($ids) . '</div>';
    }
    $html .= $rbtxSpots($ids);
    if ($slider) {
        $html .= '<input data-cut type="range" min="0" max="100" value="46" step="0.5" data-open="46" disabled aria-label="Slide between Elin\'s face and the machine inside"><div class="rbtx-bar" aria-hidden="true"></div>';
    }

    return $html . '</div>';
};
$rbtxThumb = static function (array $part, int $size, string $load = 'lazy'): string {
    if ((string) ($part['pic'] ?? '') !== '') {
        return '<img src="' . esc_url(Catalog::asset('parts/' . $part['pic'])) . '" alt="" width="' . $size . '" height="' . $size . '" loading="' . esc_attr($load) . '" decoding="async">';
    }
    $pins = max(2, min(8, (int) ceil(((int) ($part['drawing']['pins'] ?? 8)) / 2)));
    $legs = '';
    for ($i = 0; $i < $pins; $i++) {
        $y = 30 + ($i + 0.5) * 40 / $pins;
        $legs .= sprintf('<path d="M22 %1$.1fH30M70 %1$.1fH78"/>', $y);
    }

    return '<svg viewBox="0 0 100 100" width="' . $size . '" height="' . $size . '" aria-hidden="true"><g stroke="#4A5257" stroke-width="3">' . $legs . '</g><rect x="30" y="26" width="40" height="48" fill="#22272B"/><circle cx="37" cy="33" r="2.5" fill="#C9CFD2"/></svg>';
};
$rbtxOrigin = array(
    'maker' => array($rbtxStd ? 'Standard table' : "Maker's page", ''),
    'type' => array('True for this kind of part', ' is-quiet'),
    'read' => array('To read in the data sheet', ' is-verify'),
    'design' => array('Our design', ' is-quiet'),
);
$rbtxPicked = (array) ($rbtxPart['groups'] ?? array());
?>
<div data-rbtx-part="<?php echo esc_attr((string) $rbtxPart['slug']); ?>">
<section class="rbtx-wrap rbtx-phero">
  <div class="rbtx-phero-text">
    <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Parts', '/parts/'), array((string) $rbtxPart['mpn'], (string) $rbtxPart['url']))); // phpcs:ignore ?>
    <p class="rbtx-eyebrow"><?php echo View::e($rbtxPart['maker'] . ' · ' . $rbtxPart['kind']); ?></p>
    <h1 class="is-mpn"><?php echo View::e($rbtxName); ?></h1>
    <p class="rbtx-lede"><?php echo View::e($rbtxPart['lede']); ?></p>
    <?php
    $rbtxNumbers = array();
    foreach ((array) $rbtxPart['kpis'] as $rbtxKpi) {
        $rbtxNumbers[] = array((string) $rbtxKpi[0], (string) $rbtxKpi[1]);
    }
    echo View::numbers($rbtxNumbers); // phpcs:ignore
    ?>
    <div class="rbtx-pair">
      <?php echo $rbtxThumb($rbtxPart, 150, 'eager'); // phpcs:ignore -- built from esc_url and integers ?>
      <p><?php echo View::e($rbtxPart['job']); ?></p>
    </div>
    <p class="rbtx-actions">
      <a class="rbtx-btn is-dark" href="#try">Try your own numbers</a>
      <a class="rbtx-btn" href="#specs">Specifications</a>
      <a class="rbtx-btn" href="<?php echo esc_url((string) $rbtxPart['source_url']); ?>" rel="noopener" target="_blank"><?php echo $rbtxStd ? 'Source table' : 'Maker&#8217;s page'; ?> <span aria-hidden="true">↗</span><span class="rbtx-sr"> (opens in a new tab)</span></a>
    </p>
    <p class="rbtx-chips"><?php echo View::chip('maker', $rbtxStd ? 'Standard dimensions' : 'Manufacturer specification'); // phpcs:ignore ?><span class="rbtx-chip is-plain">Checked <?php echo View::e($rbtxChecked); ?></span></p>
  </div>
  <div class="rbtx-phero-robot">
    <?php echo $rbtxStage('main', $rbtxLit, true, true, true); // phpcs:ignore ?>
    <?php if (count($rbtxUses) > 1) : ?>
    <div class="rbtx-jobs" data-jobs role="group" aria-label="Light one job at a time">
      <?php foreach ($rbtxUses as $rbtxUse) : ?>
        <button type="button" value="<?php echo esc_attr((string) $rbtxUse[1]); ?>" aria-pressed="true"><?php echo View::e($rbtxUse[2] . ((int) $rbtxUse[3] > 1 ? ' × ' . (int) $rbtxUse[3] : '')); ?></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="rbtx-where"><?php echo View::e((string) ($rbtxPart['where'] ?? '') . (($rbtxPart['spots'] ?? array()) === array() ? '' : (count((array) $rbtxPart['spots']) === 1 ? ' The ring marks its place.' : (count((array) $rbtxPart['spots']) < (int) $rbtxPart['count'] ? ' Each ring marks one or more of them.' : ' The rings mark their places.')))); ?><span class="rbtx-need-js"> Drag across Elin's face to see the machine inside.</span></p>
  </div>
</section>

<nav class="rbtx-strip" aria-label="Parts in Elin's head">
  <ul class="rbtx-wrap" data-strip>
    <?php foreach ((array) ($rbtxData['parts'] ?? array()) as $rbtxOther) : ?>
      <li><a href="<?php echo esc_url(home_url((string) $rbtxOther['url'])); ?>"<?php echo $rbtxOther['slug'] === $rbtxPart['slug'] ? ' aria-current="page"' : ''; ?>><?php echo $rbtxThumb($rbtxOther, 76); // phpcs:ignore ?><span><?php echo View::e((string) ($rbtxOther['short'] ?? $rbtxOther['mpn'])); ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</nav>

<?php echo View::film((string) $rbtxPart['url']); // phpcs:ignore -- escaped in View::film ?>

<div class="rbtx-wrap rbtx-pbody">
<div class="rbtx-pmain">

<?php if ((array) ($rbtxPart['calc'] ?? array()) !== array()) : ?>
<section id="try" aria-labelledby="rbtx-try">
  <h2 id="rbtx-try">Try the <span class="rbtx-nb"><?php echo View::e($rbtxShort); ?></span> with your own numbers</h2>
  <p class="rbtx-sub"><?php echo View::e($rbtxStd ? 'The maths uses the sizes in the standard table, listed further down.' : "The maths runs on the maker's own numbers, listed further down."); ?></p>
  <?php foreach ((array) $rbtxPart['calc'] as $rbtxCalc) : ?>
  <div class="rbtx-calc" data-calc="<?php echo esc_attr((string) $rbtxCalc['id']); ?>">
    <div>
      <h3><?php echo View::e($rbtxCalc['t']); ?></h3>
      <?php foreach ((array) $rbtxCalc['in'] as $rbtxIn) : ?>
        <?php if (isset($rbtxIn['opts'])) : ?>
        <div class="rbtx-in"><span><?php echo View::e($rbtxIn['l']); ?></span>
          <div class="rbtx-seg" role="group" aria-label="<?php echo esc_attr((string) $rbtxIn['l']); ?>" data-key="<?php echo esc_attr((string) $rbtxIn['k']); ?>">
            <?php foreach ((array) $rbtxIn['opts'] as $rbtxOpt) : ?>
              <button type="button" value="<?php echo esc_attr((string) $rbtxOpt[1]); ?>" aria-pressed="<?php echo (string) $rbtxOpt[1] === (string) $rbtxIn['v'] ? 'true' : 'false'; ?>"><?php echo View::e($rbtxOpt[0]); ?></button>
            <?php endforeach; ?>
          </div>
        </div>
        <?php else : ?>
        <label class="rbtx-in"><span><?php echo View::e($rbtxIn['l']); ?></span><output data-val="<?php echo esc_attr((string) $rbtxIn['k']); ?>"><?php echo View::e(rtrim(rtrim(number_format((float) $rbtxIn['v'], 1), '0'), '.') . ((string) $rbtxIn['u'] !== '' ? ' ' . $rbtxIn['u'] : '')); ?></output>
          <input type="range" disabled data-key="<?php echo esc_attr((string) $rbtxIn['k']); ?>" min="<?php echo esc_attr((string) $rbtxIn['min']); ?>" max="<?php echo esc_attr((string) $rbtxIn['max']); ?>" step="<?php echo esc_attr((string) $rbtxIn['step']); ?>" value="<?php echo esc_attr((string) $rbtxIn['v']); ?>"></label>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <div aria-live="polite">
      <p class="rbtx-big" data-out="big"><?php echo View::e($rbtxCalc['big']); ?></p>
      <p class="rbtx-unit" data-out="unit"><?php echo View::e($rbtxCalc['unit']); ?></p>
      <?php if (isset($rbtxCalc['share'])) : ?>
      <div class="rbtx-meter" aria-hidden="true"><i data-bar<?php echo (float) $rbtxCalc['share'] > 1 ? ' class="is-over"' : ''; ?> style="width:<?php echo esc_attr(number_format(min(100, max(0.6, (float) $rbtxCalc['share'] * 100)), 1, '.', '')); ?>%"></i><?php if ((float) ($rbtxCalc['rule'] ?? 1) < 1) : ?><u style="left:<?php echo esc_attr(number_format((float) $rbtxCalc['rule'] * 100, 1, '.', '')); ?>%"></u><?php endif; ?></div>
      <?php endif; ?>
      <p data-out="say"><?php echo View::e($rbtxCalc['say']); ?></p>
      <dl class="rbtx-rows" data-out="rows">
        <?php foreach ((array) $rbtxCalc['rows'] as $rbtxRow) : ?><div><dt><?php echo View::e($rbtxRow[0]); ?></dt><dd><?php echo View::e($rbtxRow[1]); ?></dd></div><?php endforeach; ?>
      </dl>
    </div>
  </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section id="used" aria-labelledby="rbtx-used">
  <h2 id="rbtx-used">Where the <span class="rbtx-nb"><?php echo View::e($rbtxShort); ?></span> sits, and what is inside</h2>
  <p class="rbtx-sub">From the whole robot down to what this one part is made of.</p>
  <ol class="rbtx-ladder-list2">
    <li><small>Robot</small><b><a href="<?php echo esc_url(home_url('/robots/elin/')); ?>">Elin, home humanoid</a></b><em>1 of 3 robots</em></li>
    <li><small>System</small><b><a href="<?php echo esc_url(home_url('/robots/elin/head/')); ?>">Head</a></b><em><?php echo (int) ($rbtxSum['objects'] ?? 0); ?> parts</em></li>
    <li><small>Group</small><b><?php
      $rbtxOut = array();
    foreach ($rbtxPicked as $rbtxG) {
        $rbtxOut[] = '<a href="' . esc_url(home_url('/robots/elin/head/#' . $rbtxG[2])) . '">' . View::e($rbtxG[1]) . '</a>';
    }
      echo implode(', ', $rbtxOut); // phpcs:ignore -- built from esc_url and View::e
    ?></b><em><?php echo count($rbtxPicked); ?> of <?php echo (int) ($rbtxSum['groups'] ?? 0); ?></em></li>
    <li><small>Line</small><b><?php
      $rbtxOut = array();
    foreach ($rbtxUses as $rbtxUse) {
        $rbtxOut[] = '<a href="' . esc_url($rbtxHeadUrl((string) $rbtxUse[1])) . '">' . View::e($rbtxUse[1]) . '</a> ' . View::e($rbtxUse[2] . ((int) $rbtxUse[3] > 1 ? ' × ' . (int) $rbtxUse[3] : ''));
    }
      echo implode('<br>', $rbtxOut); // phpcs:ignore -- built from esc_url and View::e
    ?></b><em><?php echo count($rbtxUses); ?> of <?php echo (int) ($rbtxSum['tree_lines'] ?? 0); ?></em></li>
    <li class="is-me"><small>Part</small><b><?php echo View::e($rbtxPart['mpn']); ?></b><em><?php echo empty($rbtxPart['modelled']) ? 'not modelled yet' : (int) $rbtxPart['count'] . ' of ' . (int) ($rbtxSum['objects'] ?? 0); ?></em></li>
  </ol>
  <div class="rbtx-inside">
    <?php foreach ((array) ($rbtxPart['inside'] ?? array()) as $rbtxPiece) : ?>
      <?php [$rbtxFrom, $rbtxClass] = $rbtxOrigin[(string) $rbtxPiece[2]] ?? $rbtxOrigin['read']; ?>
      <div><b><?php echo View::e($rbtxPiece[0]); ?></b><span><?php echo View::e($rbtxPiece[1]); ?></span><small class="rbtx-from<?php echo esc_attr($rbtxClass); ?>"><?php echo View::e($rbtxFrom); ?></small></div>
    <?php endforeach; ?>
  </div>
</section>

<?php if (! empty($rbtxPart['rel'])) : ?>
<?php $rbtxRel = (array) $rbtxPart['rel']; ?>
<section aria-labelledby="rbtx-rel">
  <h2 id="rbtx-rel"><?php echo View::e($rbtxRel['title']); ?></h2>
  <p class="rbtx-sub"><?php echo View::e($rbtxRel['sub']); ?></p>
  <ol class="rbtx-relbars">
    <?php foreach ((array) $rbtxRel['rows'] as $rbtxRow) : ?>
      <li<?php echo $rbtxRow[3] === $rbtxPart['slug'] ? ' class="is-me"' : ''; ?>><?php if ($rbtxRow[3] === $rbtxPart['slug']) : ?><span class="rbtx-mono"><?php echo View::e($rbtxRow[0]); ?></span><?php else : ?><a class="rbtx-mono" href="<?php echo esc_url(home_url('/parts/' . $rbtxRow[3] . '/')); ?>"><?php echo View::e($rbtxRow[0]); ?></a><?php endif; ?><i style="width:<?php echo esc_attr((string) $rbtxRow[2]); ?>%"></i><span class="rbtx-mono"><?php echo View::e(number_format((float) $rbtxRow[1])); ?></span></li>
    <?php endforeach; ?>
  </ol>
  <p class="rbtx-small"><?php echo View::e($rbtxRel['unit']); ?></p>
</section>
<?php endif; ?>

<section id="specs" aria-labelledby="rbtx-specs">
  <h2 id="rbtx-specs"><?php echo View::e($rbtxName); ?> specifications</h2>
  <p class="rbtx-sub">Read on <a href="<?php echo esc_url((string) $rbtxPart['source_url']); ?>" rel="noopener" target="_blank"><?php echo View::e((string) $rbtxPart['source_name']); ?><span class="rbtx-sr"> (opens in a new tab)</span></a>, <?php echo View::e($rbtxChecked); ?>. A field we have not read stays amber, never guessed.</p>
  <table class="rbtx-table is-pspecs">
    <thead><tr><th scope="col">Fact</th><th scope="col">Value</th><th scope="col">Truth</th></tr></thead>
    <tbody>
      <?php foreach ((array) $rbtxPart['facts'] as $rbtxFact) : ?>
        <tr>
          <td data-label="Fact"><?php echo View::e($rbtxFact[0]); ?></td>
          <td class="rbtx-mono<?php echo $rbtxFact[2] === 'verify' ? ' is-verify' : ''; ?>" data-label="Value"><?php echo View::e($rbtxFact[1]); ?></td>
          <td data-label="Truth"><?php echo $rbtxFact[2] === 'maker' ? View::chip('maker', $rbtxStd ? 'Standard table' : '') : ($rbtxFact[2] === 'design' ? View::chip('design', 'Our design') : View::chip('verify', 'To read')); // phpcs:ignore ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php if (! empty($rbtxPart['compare'])) : ?>
<?php $rbtxCmp = (array) $rbtxPart['compare']; $rbtxCols = array_map('strval', (array) $rbtxCmp['cols']); ?>
<section id="compare" aria-labelledby="rbtx-compare">
  <h2 id="rbtx-compare"><?php echo View::e((string) $rbtxCmp['title']); ?></h2>
  <p class="rbtx-sub"><?php echo View::e((string) $rbtxCmp['sub']); ?></p>
  <table class="rbtx-table is-specs">
    <thead><tr><?php foreach ($rbtxCols as $rbtxCol) : ?><th scope="col"><?php echo View::e($rbtxCol); ?></th><?php endforeach; ?></tr></thead>
    <tbody>
      <?php foreach ((array) $rbtxCmp['rows'] as $rbtxRow) : ?>
        <tr>
          <?php foreach (array_values((array) $rbtxRow) as $rbtxI => $rbtxCell) : ?>
            <td<?php echo ($rbtxI === 1 || $rbtxI === 2) ? ' class="rbtx-mono"' : ''; ?> data-label="<?php echo esc_attr($rbtxCols[$rbtxI] ?? ''); ?>"><?php echo View::e((string) $rbtxCell); ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="rbtx-small" style="margin-top:12px"><?php
    $rbtxSrc = array();
    foreach ((array) $rbtxCmp['sources'] as $rbtxS2) {
        $rbtxSrc[] = View::e((string) $rbtxS2[0]) . ': <a href="' . esc_url((string) $rbtxS2[1]) . '" rel="noopener" target="_blank">' . View::e((string) $rbtxS2[2]) . '<span class="rbtx-sr"> (opens in a new tab)</span></a>, read ' . View::e(View::date((string) $rbtxS2[3]));
    }
    echo implode(' · ', $rbtxSrc); // phpcs:ignore -- built from View::e and esc_url
  ?></p>
</section>
<?php endif; ?>

<?php $rbtxCodes = (array) $rbtxPart['codes']; ?>
<section class="rbtx-draw2<?php echo $rbtxCodes === array() ? ' is-alone' : ''; ?>" aria-labelledby="rbtx-size">
  <div>
    <h2 id="rbtx-size"><?php echo $rbtxMaterial ? 'How soft, how thick' : View::e($rbtxShort) . ' drawn to scale'; ?></h2>
    <?php require ROBBOTTX_CORE_DIR . 'views/catalog/part-drawing.php'; ?>
  </div>
  <?php if ($rbtxCodes !== array()) : ?>
  <div>
    <h2>Ordering codes and related parts</h2>
    <ul class="rbtx-codes">
      <?php foreach ($rbtxCodes as $rbtxCode) : ?>
        <li><span class="rbtx-mono"><?php echo View::e($rbtxCode[0]); ?></span> <?php echo View::e($rbtxCode[1]); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</section>

<?php if (! empty($rbtxPart['urdf'])) : ?>
<?php $rbtxUrdf = (array) $rbtxPart['urdf']; ?>
<section class="rbtx-sim" id="simulator" aria-labelledby="rbtx-sim">
  <h2 id="rbtx-sim">Drop it into a simulator</h2>
  <p>Mass<?php echo ! empty($rbtxUrdf['limits']) ? ', inertia and joint limits' : ' and inertia'; ?> in the format robot simulators read (URDF, SI units). The mass is the maker's. The inertia is our estimate from a solid <?php echo View::e($rbtxUrdf['shape']); ?> of the stated size.</p>
  <pre tabindex="0"><code data-urdf><?php echo View::e((string) $rbtxUrdf['text']); ?></code></pre>
  <button type="button" data-copy hidden>Copy</button>
</section>
<?php endif; ?>

<section id="questions" aria-labelledby="rbtx-faq">
  <h2 id="rbtx-faq">Questions and answers</h2>
  <?php foreach ((array) ($rbtxPart['faq'] ?? array()) as $rbtxI => $rbtxQa) : ?>
    <details class="rbtx-ask"<?php echo $rbtxI === 0 ? ' open' : ''; ?>><summary><?php echo View::e($rbtxQa['q']); ?></summary><p><?php echo View::e($rbtxQa['a']); ?></p></details>
  <?php endforeach; ?>
</section>

<?php
// The other standard parts in the head, one page each (design board artboard FastenerPage: "the rest of the family").
$rbtxFamily = array();
if ($rbtxStd) {
    foreach ((array) ($rbtxData['parts'] ?? array()) as $rbtxOther) {
        if (! empty($rbtxOther['standard']) && (string) ($rbtxOther['slug'] ?? '') !== (string) ($rbtxPart['slug'] ?? '')) {
            $rbtxFamily[] = $rbtxOther;
        }
    }
}
?>
<?php if ($rbtxFamily !== array()) : ?>
<section aria-labelledby="rbtx-family">
  <h2 id="rbtx-family">Other standard parts in Elin's head</h2>
  <p class="rbtx-sub">Screws, nuts, washers and pins from ISO tables: one page each, with the sizes the head uses.</p>
  <ul class="rbtx-codes">
    <?php foreach ($rbtxFamily as $rbtxOther) : ?>
      <li><a class="rbtx-mono" href="<?php echo esc_url(home_url((string) $rbtxOther['url'])); ?>"><?php echo View::e((string) $rbtxOther['mpn']); ?></a> <?php echo View::e((string) $rbtxOther['kind']); ?></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
</div>
<aside class="rbtx-paside"><div>
  <a href="<?php echo esc_url(home_url('/robots/elin/')); ?>" aria-label="Elin, the robot this part works in"><?php echo $rbtxStage('side', $rbtxLit, true, false, false); // phpcs:ignore ?></a>
  <p><b>Elin</b><br><?php echo View::e(count($rbtxUses) > 3 ? (int) $rbtxPart['count'] . ' of the ' . $rbtxShort . ' in her head' : implode(', ', array_map(static fn (array $use): string => (string) $use[2], $rbtxUses))); ?></p>
</div></aside>
</div>

<section class="rbtx-family" aria-label="Our robots">
  <?php
  foreach ((array) ($rbtxData['robots'] ?? array()) as $rbtxOne) :
      $rbtxFig = View::picture('figure-' . (string) $rbtxOne['slug']);
      if ($rbtxFig === array()) {
          continue;
      }
      $rbtxHer = (string) $rbtxOne['slug'] === 'elin';
        ?>
    <a href="<?php echo esc_url(home_url((string) $rbtxOne['url'])); ?>"<?php echo $rbtxHer ? ' class="is-me"' : ''; ?>>
        <?php echo View::img($rbtxFig, $rbtxOne['name'] . ', full length: an original character (illustration)', '33vw'); // phpcs:ignore ?>
      <b><?php echo View::e($rbtxOne['name']); ?></b><span><?php echo View::e($rbtxOne['purpose']); ?></span>
      <small><?php echo View::e($rbtxHer ? 'The ' . $rbtxShort . ' works in her head' : 'Planned, no parts yet'); ?></small>
    </a>
  <?php endforeach; ?>
</section>

<?php
$rbtxGroupKey = (string) ($rbtxPicked[0][0] ?? 'A');
$rbtxStart = $rbtxLit[0] ?? '';
?>
<section class="rbtx-wrap rbtx-map" id="head-map" data-map data-robot="<?php echo esc_url($rbtxRobot); ?>" data-lines-url="<?php echo esc_url($rbtxRobot . 'lines.json?ver=' . ROBBOTTX_CORE_VERSION); ?>" aria-labelledby="rbtx-map">
  <h2 id="rbtx-map">Everything around it: all <?php echo (int) ($rbtxSum['tree_lines'] ?? 0); ?> lines of Elin's head</h2>
  <p class="rbtx-sub">Touch a line and it lights up in its true place. <?php echo (int) ($rbtxSum['modelled_lines'] ?? 0); ?> lines have a shape in the 3D model; the others are software, adhesives and options.</p>
  <div class="rbtx-map-in">
    <div class="rbtx-map-stage"><?php echo $rbtxStage('map', $rbtxStart !== '' ? array($rbtxStart) : array(), false, false, false); // phpcs:ignore ?></div>
    <div>
      <nav class="rbtx-tabs" data-tabs aria-label="Groups in the head">
        <?php foreach ((array) ($rbtxData['groups'] ?? array()) as $rbtxGroup) : ?>
          <a href="<?php echo esc_url(home_url('/robots/elin/head/#' . $rbtxGroup['anchor'])); ?>" data-group="<?php echo esc_attr((string) $rbtxGroup['key']); ?>"<?php echo $rbtxGroup['key'] === $rbtxGroupKey ? ' aria-current="true"' : ''; ?>><?php echo View::e($rbtxGroup['name']); ?> <span class="rbtx-mono"><?php echo (int) $rbtxGroup['lines']; ?></span></a>
        <?php endforeach; ?>
      </nav>
      <ul class="rbtx-lines" data-lines>
        <?php foreach ((array) ($rbtxData['lines'] ?? array()) as $rbtxL) : ?>
            <?php
            if ((string) $rbtxL['group'] !== $rbtxGroupKey) {
                continue;
            }
            $rbtxOn = ! empty($rbtxL['on']);
            $rbtxHas = (string) $rbtxL['page'] !== '';
            ?>
          <li<?php echo $rbtxOn ? '' : ' class="is-flat"'; ?>>
            <?php echo $rbtxOn ? '<button type="button" class="rbtx-ln" value="' . esc_attr((string) $rbtxL['id']) . '" aria-pressed="' . ($rbtxL['id'] === $rbtxStart ? 'true' : 'false') . '" data-s="' . esc_attr((string) wp_json_encode($rbtxL['s'] ?? array())) . '">' : '<div class="rbtx-ln">'; // phpcs:ignore ?>
              <span class="rbtx-mono"><?php echo View::e(substr((string) $rbtxL['id'], 4)); ?></span><span class="rbtx-ln-n"><?php echo View::e($rbtxL['name']); ?><small><?php echo View::e((string) $rbtxL['pn'] !== '' ? $rbtxL['pn'] : 'Not an object'); ?></small></span><span class="rbtx-mono"><?php echo (int) $rbtxL['qty'] > 0 ? '× ' . (int) $rbtxL['qty'] : ''; ?></span>
            <?php echo $rbtxOn ? '</button>' : '</div>'; // phpcs:ignore ?>
            <a href="<?php echo esc_url($rbtxHas ? home_url('/parts/' . $rbtxL['page'] . '/') : $rbtxHeadUrl((string) $rbtxL['id'])); ?>" aria-label="<?php echo esc_attr(($rbtxHas ? 'Open the page of ' : 'See on the head page: ') . $rbtxL['name']); ?>"><?php echo $rbtxHas ? 'Open its page' : 'On the head page'; ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<section class="rbtx-wrap rbtx-block rbtx-note">
  <p><?php if ($rbtxStd) : ?>The sizes on this page are copied from the dimension table named above, with the date we read it; check the standard itself before you design or buy.<?php else : ?>RobbottX is not the maker of <?php echo View::e($rbtxPart['mpn']); ?>. The numbers on this page are copied from <?php echo View::e($rbtxPart['maker']); ?>'s own page with the date we read them; check the maker's data sheet before you design or buy.<?php endif; ?> Elin, Tavor and Kaia are original characters shown as illustrations, not working robots. The head is drawn from our own 3D model.</p>
</section>
<a class="rbtx-dock" data-dock href="#rbtx-main" aria-label="Back to Elin"><?php echo $rbtxStage('dock', $rbtxLit, true, false, false); // phpcs:ignore ?></a>
</div>
