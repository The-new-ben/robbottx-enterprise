<?php
/**
 * Catalog page shell: header, the page view, footer.
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\Catalog;
use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH')) {
    exit;
}

$rbtxRoute = Catalog::route() ?? array('type' => 'gate', 'slug' => '');
$rbtxSection = in_array($rbtxRoute['type'], array('robots', 'robot', 'system', 'concept', 'watch', 'real', 'maker'), true)
    ? 'robots'
    : (in_array($rbtxRoute['type'], array('parts', 'part'), true) ? 'parts' : '');
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="rbtx-skip" href="#rbtx-main">Skip to content</a>
<header class="rbtx-top">
  <div class="rbtx-top-in">
    <a class="rbtx-word" href="<?php echo esc_url(home_url('/')); ?>" aria-label="RobbottX home">ROBBOTTX</a>
    <nav class="rbtx-nav" aria-label="Main">
      <a href="<?php echo esc_url(home_url('/robots/')); ?>"<?php echo $rbtxSection === 'robots' ? ' aria-current="page"' : ''; ?>>Robots</a>
      <a href="<?php echo esc_url(home_url('/parts/')); ?>"<?php echo $rbtxSection === 'parts' ? ' aria-current="page"' : ''; ?>>Parts</a>
      <a href="<?php echo esc_url(home_url('/#method')); ?>">Method</a>
    </nav>
    <form class="rbtx-search" role="search" action="<?php echo esc_url(home_url('/parts/')); ?>" method="get">
      <label class="rbtx-sr" for="rbtx-q">Search a part number</label>
      <input id="rbtx-q" name="q" type="search" placeholder="Search a part number" autocomplete="off" spellcheck="false">
    </form>
  </div>
</header>
<main id="rbtx-main" class="rbtx-main">
<?php
$rbtxView = ROBBOTTX_CORE_DIR . 'views/catalog/' . $rbtxRoute['type'] . '.php';
if (is_readable($rbtxView)) {
    require $rbtxView;
}
?>
</main>
<footer class="rbtx-foot">
  <div class="rbtx-foot-in">
    <p class="rbtx-word">ROBBOTTX</p>
    <p>Humanoid robots, part by part: our own designs, taken apart down to the screws, and robots you can buy, with their prices and numbers. Real robots and parts belong to their makers; Elin, Kaia, Tavor and their looks are ours. Numbers come from the makers' own pages, with the date we read them.</p>
    <nav aria-label="Footer">
      <a href="<?php echo esc_url(home_url('/robots/')); ?>">Robots</a>
      <a href="<?php echo esc_url(home_url('/robots/elin/')); ?>">Elin RB-01</a>
      <a href="<?php echo esc_url(home_url('/robots/elin/head/')); ?>">Elin's head in 3D</a>
      <a href="<?php echo esc_url(home_url('/robots/unitree/')); ?>">Unitree robots</a>
      <a href="<?php echo esc_url(home_url('/robots/unitree/r1/')); ?>">Unitree R1</a>
      <a href="<?php echo esc_url(home_url('/humanoid-prices/')); ?>">Prices</a>
      <a href="<?php echo esc_url(home_url('/parts/')); ?>">Parts list</a>
      <a href="<?php echo esc_url(home_url('/#method')); ?>">How to read a number</a>
    </nav>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
