<?php
/**
 * Robot concept page: a robot we plan but have not built, such as robbottx.com/robots/kaia/
 *
 * The robot has no parts yet. Every number on the page belongs to a real robot and
 * carries its source and the date we read it.
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\Catalog;
use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH')) {
    exit;
}

$rbtxRoute = Catalog::route() ?? array('type' => 'concept', 'slug' => '');
$rbtxConcept = Catalog::concept((string) $rbtxRoute['slug']);
if ($rbtxConcept === null) {
    return;
}
$rbtxName = (string) $rbtxConcept['name'];
$rbtxJobs = array_values(array_filter((array) ($rbtxConcept['jobs'] ?? array()), 'is_array'));
$rbtxRefs = array_values(array_filter((array) ($rbtxConcept['robots'] ?? array()), 'is_array'));
$rbtxSystems = array_values(array_filter((array) ($rbtxConcept['systems'] ?? array()), 'is_array'));
$rbtxRead = count(array_filter($rbtxRefs, static fn (array $robot): bool => (string) ($robot['read'] ?? '') !== ''));
$rbtxLink = static function (array $item): string {
    if ((string) ($item['link_url'] ?? '') === '') {
        return '';
    }

    return '<a href="' . esc_url(home_url((string) $item['link_url'])) . '">' . View::e($item['link_label'] ?? '') . '</a>';
};
$rbtxOur = array();
foreach ((array) (Catalog::data()['robots'] ?? array()) as $rbtxRobot) {
    if (! is_array($rbtxRobot)) {
        continue;
    }
    $rbtxSelf = (string) ($rbtxRobot['slug'] ?? '') === (string) $rbtxConcept['slug'];
    $rbtxOur[] = array(
        (string) ($rbtxRobot['name'] ?? ''),
        $rbtxSelf ? '' : (string) ($rbtxRobot['url'] ?? ''),
        (string) ($rbtxRobot['purpose'] ?? '') . ($rbtxSelf ? ' · this page' : ''),
    );
}
?>
<section class="rbtx-wrap rbtx-hero">
  <div class="rbtx-hero-text">
    <?php echo View::breadcrumbs(array(array('robbottx', '/'), array('Robots', '/robots/'), array($rbtxName, (string) $rbtxConcept['path']))); // phpcs:ignore ?>
    <p class="rbtx-eyebrow"><?php echo View::e($rbtxConcept['eyebrow']); ?></p>
    <h1 class="is-name"><?php echo View::e($rbtxName); ?></h1>
    <p class="rbtx-lede"><?php echo View::e($rbtxConcept['lede']); ?></p>
    <p class="rbtx-sub"><?php echo View::e($rbtxConcept['lede_2']); ?></p>
    <p class="rbtx-chips"><?php echo View::chip('none', 'Concept, no parts yet') . View::chip('none', 'Not for sale') . View::chip('maker', $rbtxRead . ' sources read, with dates'); // phpcs:ignore ?></p>
    <?php echo View::numbers(array( // phpcs:ignore
        array((string) count($rbtxJobs), 'jobs to do'),
        array((string) count($rbtxRefs), (string) ($rbtxConcept['compared_label'] ?? 'real robots compared')),
        array('0', 'parts designed so far'),
    )); ?>
    <p class="rbtx-actions">
      <a class="rbtx-btn is-dark" href="#jobs">What <?php echo View::e($rbtxName); ?> must do</a>
      <a class="rbtx-btn" href="#compared"><?php echo View::e($rbtxConcept['compare_button'] ?? 'Compare the robots'); ?></a>
    </p>
  </div>
  <figure class="rbtx-hero-pic">
    <?php echo View::img(View::picture((string) $rbtxConcept['img']), 'Portrait of ' . $rbtxName . ', an original character (illustration)', '(max-width: 900px) 100vw, 560px', true); // phpcs:ignore ?>
    <?php echo View::titleBlock('Character study', 'v0, ' . View::date((string) $rbtxConcept['read']), 'Illustration'); // phpcs:ignore ?>
  </figure>
</section>

<?php echo View::film((string) ($rbtxConcept['path'] ?? '')); // phpcs:ignore -- escaped in View::film ?>

<section class="rbtx-wrap rbtx-block" id="jobs" aria-labelledby="rbtx-jobs">
  <h2 id="rbtx-jobs"><?php echo View::e($rbtxConcept['jobs_heading']); ?></h2>
  <p class="rbtx-sub">Each job is measured against a real robot, with its source and date.</p>
  <table class="rbtx-table">
    <thead><tr><th scope="col">#</th><th scope="col">Job</th><th scope="col">Measured against</th><th scope="col"><?php echo View::e($rbtxName); ?></th></tr></thead>
    <tbody>
      <?php foreach ($rbtxJobs as $rbtxIndex => $rbtxJob) : ?>
        <tr>
          <td data-label="#" class="rbtx-mono"><?php echo (int) $rbtxIndex + 1; ?></td>
          <td data-label="Job"><b><?php echo View::e($rbtxJob['job']); ?></b></td>
          <td data-label="Against"><?php echo View::e($rbtxJob['against']); ?></td>
          <td data-label="<?php echo View::a($rbtxName); ?>"><?php if ((string) ($rbtxJob['ours'] ?? '') !== '') : ?><?php echo View::e($rbtxJob['ours']); ?> <?php echo $rbtxLink($rbtxJob); // phpcs:ignore ?><?php else : ?><?php echo View::chip('design', 'Our design, open'); // phpcs:ignore ?><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<section class="rbtx-wrap rbtx-block" id="compared" aria-labelledby="rbtx-compared">
  <h2 id="rbtx-compared"><?php echo View::e($rbtxConcept['robots_heading']); ?></h2>
  <p class="rbtx-sub"><?php echo View::e($rbtxConcept['robots_sub'] ?? ''); ?></p>
  <table class="rbtx-table">
    <thead><tr><th scope="col">Robot</th><th scope="col">Made by</th><th scope="col">Kind</th><th scope="col">Numbers on the source page</th><th scope="col">Source</th><th scope="col">Truth</th></tr></thead>
    <tbody>
      <?php foreach ($rbtxRefs as $rbtxRef) : ?>
        <tr>
          <td data-label="Robot"><b><?php echo View::e($rbtxRef['name']); ?></b></td>
          <td data-label="Made by"><?php echo View::e($rbtxRef['maker'] . ' · ' . $rbtxRef['country']); ?></td>
          <td data-label="Kind"><?php echo View::e($rbtxRef['kind']); ?></td>
          <td data-label="Numbers" class="rbtx-mono"><?php echo View::e($rbtxRef['numbers']); ?></td>
          <td data-label="Source" class="rbtx-src">
            <?php foreach ((array) $rbtxRef['sources'] as $rbtxSource) : ?>
              <a href="<?php echo esc_url((string) $rbtxSource['url']); ?>"><?php echo View::e($rbtxSource['label']); ?></a><br>
            <?php endforeach; ?>
            <span><?php echo View::e(((string) $rbtxRef['published'] !== '' ? 'published ' . View::date((string) $rbtxRef['published']) . ' · ' : '') . 'read ' . View::date((string) $rbtxRef['read'])); ?></span>
          </td>
          <td data-label="Truth"><?php echo $rbtxRef['truth'] === 'maker' ? View::chip('maker', 'Manufacturer spec') : ($rbtxRef['truth'] === 'preliminary' ? View::chip('verify', 'Maker, preliminary') : View::chip('none', 'Lab report')); // phpcs:ignore ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="rbtx-fine"><?php echo View::e($rbtxConcept['price_note']); ?> <a href="<?php echo esc_url(home_url('/humanoid-prices/')); ?>">Humanoid robot prices 2026</a></p>
</section>

<section class="rbtx-wrap rbtx-block" id="systems" aria-labelledby="rbtx-systems">
  <h2 id="rbtx-systems"><?php echo View::e($rbtxName); ?>'s systems</h2>
  <p class="rbtx-sub">Planned systems. Each gets its own section and parts list once it is designed.</p>
  <ul class="rbtx-cards is-three">
    <?php foreach ($rbtxSystems as $rbtxSystem) : ?>
      <li class="rbtx-card"><div class="rbtx-card-body">
        <p class="rbtx-mono rbtx-small"><?php echo View::e($rbtxSystem['code']); ?></p>
        <h3><?php echo View::e($rbtxSystem['name']); ?></h3>
        <p><?php echo View::e($rbtxSystem['text']); ?></p>
        <p><?php if ((string) ($rbtxSystem['link_url'] ?? '') !== '') : ?><?php echo $rbtxLink($rbtxSystem); // phpcs:ignore ?><?php else : ?><?php echo View::chip(($rbtxSystem['state'] ?? '') === 'Decision open' ? 'verify' : 'none', (string) ($rbtxSystem['state'] ?? '')); // phpcs:ignore ?><?php endif; ?></p>
      </div></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="rbtx-wrap rbtx-block" aria-labelledby="rbtx-ours">
  <h2 id="rbtx-ours">Our robots</h2>
  <ul class="rbtx-cards is-three">
    <?php foreach ($rbtxOur as [$rbtxOurName, $rbtxOurUrl, $rbtxOurLine]) : ?>
      <li class="rbtx-card"><div class="rbtx-card-body">
        <h3><?php if ($rbtxOurUrl !== '') : ?><a href="<?php echo esc_url(home_url($rbtxOurUrl)); ?>"><?php echo View::e($rbtxOurName); ?></a><?php else : ?><?php echo View::e($rbtxOurName); ?><?php endif; ?></h3>
        <p class="rbtx-mono rbtx-small"><?php echo View::e($rbtxOurLine); ?></p>
      </div></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="rbtx-wrap rbtx-block rbtx-note">
  <h2>What this page is</h2>
  <p><?php echo View::e($rbtxName); ?> is our own design and character, not a robot of another company. It is not for sale. The robots compared here belong to their makers. Their numbers are copied from the maker's or the lab's own page, with the date we read them.</p>
</section>
