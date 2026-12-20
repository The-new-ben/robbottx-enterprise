<?php
/**
 * System page: robbottx.com/robots/elin/head/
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
$rbtxNeck = (array) ($rbtxData['neck'] ?? array());
$rbtxByGroup = array();
foreach ((array) ($rbtxData['lines'] ?? array()) as $rbtxLine) {
    $rbtxByGroup[$rbtxLine['group']][] = $rbtxLine;
}
?>
<section class="rbtx-wrap rbtx-hero">
  <div class="rbtx-hero-text">
    <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Robots', '/robots/'), array('Elin', '/robots/elin/'), array('Head', '/robots/elin/head/'))); // phpcs:ignore ?>
    <p class="rbtx-eyebrow">Elin · RB-01 · System S01</p>
    <h1 class="is-name">Head</h1>
    <p class="rbtx-lede">A humanoid robot head, part by part: the face, the eyes, the jaw and the neck of Elin, <?php echo (int) ($rbtxSum['objects'] ?? 0); ?> objects in <?php echo (int) ($rbtxSum['groups'] ?? 0); ?> groups, <?php echo View::e(number_format(((float) ($rbtxSum['mass_g'] ?? 0)) / 1000, 2)); ?> kg. Each group is a section of this page, and each line carries its part number, size, mass and source.</p>
    <?php echo View::numbers(array( // phpcs:ignore
        array((string) ($rbtxSum['objects'] ?? 0), 'objects'),
        array((string) ($rbtxSum['tree_lines'] ?? 0), 'tree lines'),
        array((string) ($rbtxSum['motors'] ?? 0), 'motors'),
        array(number_format(((float) ($rbtxSum['mass_g'] ?? 0)) / 1000, 2) . ' kg', 'mass, our estimate'),
    )); ?>
    <p class="rbtx-actions">
      <a class="rbtx-btn is-dark" href="#model">Open the head in 3D</a>
      <a class="rbtx-btn" href="<?php echo esc_url(home_url('/robots/elin/')); ?>">Elin</a>
    </p>
  </div>
  <figure class="rbtx-hero-pic is-dark">
    <?php echo View::img(View::picture('elin-xray'), 'X-ray view of Elin\'s humanoid robot head: the motors, eyes, jaw and neck inside a see-through skin', '(max-width: 900px) 100vw, 560px', true); // phpcs:ignore ?>
    <?php echo View::titleBlock('RB-01-S01', 'X-ray view', 'Our design'); // phpcs:ignore ?>
  </figure>
</section>

<section class="rbtx-wrap rbtx-block" id="model" aria-labelledby="rbtx-model">
  <h2 id="rbtx-model">The head in 3D</h2>
  <p class="rbtx-sub">Turn it, cut it open, switch the skin off, colour each part by its truth label, and click any part to see its line.</p>
  <?php echo View::viewer('elin-exploded', 'Exploded diagram of Elin\'s head, the parts pulled apart along their axes', 'Open the head in 3D'); // phpcs:ignore ?>
</section>

<section class="rbtx-wrap rbtx-block rbtx-inside">
  <div class="rbtx-inside-index">
    <h2>Inside the head</h2>
    <p class="rbtx-sub">Twelve groups. A group is a section here, with its own address.</p>
    <table class="rbtx-table is-groups">
      <thead><tr><th scope="col"></th><th scope="col">Group</th><th scope="col">Objects</th><th scope="col">Mass</th></tr></thead>
      <tbody>
        <?php foreach ($rbtxGroups as $rbtxGroup) : ?>
          <tr>
            <td class="rbtx-mono" data-label="Key"><?php echo View::e($rbtxGroup['key']); ?></td>
            <td data-label="Group"><a href="#<?php echo esc_attr($rbtxGroup['anchor']); ?>"><?php echo View::e($rbtxGroup['name']); ?></a></td>
            <td class="rbtx-mono" data-label="Objects"><?php echo (int) $rbtxGroup['objects']; ?></td>
            <td class="rbtx-mono" data-label="Mass"><?php echo View::e(View::mass((float) $rbtxGroup['mass_g'])); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="rbtx-inside-groups">
    <?php foreach ($rbtxGroups as $rbtxGroup) : ?>
      <section class="rbtx-group" id="<?php echo esc_attr($rbtxGroup['anchor']); ?>" aria-labelledby="g-<?php echo esc_attr($rbtxGroup['anchor']); ?>">
        <p class="rbtx-eyebrow">Section · #<?php echo View::e($rbtxGroup['anchor']); ?></p>
        <h2 id="g-<?php echo esc_attr($rbtxGroup['anchor']); ?>"><?php echo View::e($rbtxGroup['key'] . ' · ' . $rbtxGroup['name']); ?></h2>
        <p class="rbtx-sub"><?php echo (int) $rbtxGroup['objects']; ?> objects, <?php echo View::e(View::mass((float) $rbtxGroup['mass_g'])); ?>, <?php echo (int) $rbtxGroup['lines']; ?> tree lines.<?php echo $rbtxGroup['note'] !== '' ? ' ' . View::e($rbtxGroup['note']) : ''; ?></p>
        <table class="rbtx-table is-bom">
          <thead><tr><th scope="col">Tree ID</th><th scope="col">Part</th><th scope="col">Part number</th><th scope="col">Qty</th><th scope="col">Mass</th><th scope="col">Size, mm</th><th scope="col">Truth</th></tr></thead>
          <tbody>
            <?php foreach ((array) ($rbtxByGroup[$rbtxGroup['key']] ?? array()) as $rbtxLine) : ?>
              <tr id="<?php echo esc_attr(strtolower(str_replace('.', '-', $rbtxLine['id']))); ?>">
                <td class="rbtx-mono" data-label="Tree ID"><?php echo View::e($rbtxLine['id']); ?></td>
                <td data-label="Part"><?php echo View::e($rbtxLine['name']); ?><?php if ($rbtxLine['source'] !== '') : ?><br><small><?php echo View::e($rbtxLine['source']); ?></small><?php endif; ?></td>
                <td class="rbtx-mono" data-label="Part number"><?php if ($rbtxLine['page'] !== '') : ?><a href="<?php echo esc_url(home_url('/parts/' . $rbtxLine['page'] . '/')); ?>"><?php echo View::e($rbtxLine['pn']); ?></a><?php else : ?><?php echo View::e($rbtxLine['pn']); ?><?php endif; ?></td>
                <td class="rbtx-mono" data-label="Qty"><?php echo (int) $rbtxLine['qty']; ?></td>
                <td class="rbtx-mono" data-label="Mass"><?php echo View::e(View::mass((float) $rbtxLine['mass_g'])); ?></td>
                <td class="rbtx-mono" data-label="Size, mm"><?php echo View::e($rbtxLine['dims']); ?></td>
                <td data-label="Truth"><?php echo View::chip((string) $rbtxLine['truth']); // phpcs:ignore ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php if ($rbtxGroup['key'] === 'G') : ?>
          <p class="rbtx-callout"><b>Torque check.</b> Holding the head needs up to <?php echo View::e($rbtxNeck['needed_nm'] ?? ''); ?> N·m within ±45° (our model). The maker rates each motor at <?php echo View::e($rbtxNeck['stall_nm'] ?? ''); ?> N·m stall at 12 V and says continuous output is lower; at 20% of stall, <?php echo View::e(rtrim(rtrim(number_format((float) ($rbtxNeck['stall_nm'] ?? 0) * (float) ($rbtxNeck['share'] ?? 0), 2), '0'), '.')); ?> N·m each, the two give about <?php echo View::e($rbtxNeck['continuous_nm'] ?? ''); ?> N·m (×<?php echo View::e($rbtxNeck['ratio'] ?? ''); ?>), our estimate, not a measurement. <span class="is-verify">Below 1: the tilt pivot moves higher, inside the head, which shortens the lever.</span></p>
        <?php endif; ?>
        <?php if ($rbtxGroup['key'] === 'B') : ?>
          <figure class="rbtx-knit">
            <?php echo View::img(View::picture('knit'), 'Close-up of the rib-knit neck cover: V stitches on the ribs and purl loops in the valleys', '(max-width: 900px) 100vw, 760px'); // phpcs:ignore ?>
            <figcaption>B10 neck cover: rib knit, 1.3 mm a course (illustration).</figcaption>
          </figure>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
</section>

<section class="rbtx-wrap rbtx-block rbtx-note">
  <h2>How the numbers were made</h2>
  <p>Part numbers, sizes and masses of bought parts come from the makers' pages, with the date we read them. Masses of our own parts are worked out from the model's volume and the material's density. Screw positions follow a design rule, not a production drawing. The face shape and skin colour are an illustration made from pictures of Elin. Lines marked "Not a separate object" stay in the tree so the job is not forgotten: a consumable, a tool, or a part that sits inside another part.</p>
</section>
