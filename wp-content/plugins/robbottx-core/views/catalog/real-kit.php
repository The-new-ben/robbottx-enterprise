<?php
/**
 * Small pieces of HTML shared by the pages of robots on sale (real.php) and of their makers (maker.php).
 *
 * @package RobbottX
 */

declare(strict_types=1);

use RobbottX\Core\Catalog\View;

if (! defined('ABSPATH')) {
    exit;
}

$rbtxT = static fn (mixed $text): string => View::rich((string) $text);
$rbtxE = static fn (mixed $text): string => View::e($text);
$rbtxTable = static function (array $head, array $rows, string $class = '') use ($rbtxE, $rbtxT): string {
    $html = '<table class="rbtx-table rbtx-spec ' . esc_attr($class) . '"><thead><tr>';
    foreach ($head as $cell) {
        $html .= $cell === '' ? '<td></td>' : '<th scope="col">' . $rbtxE($cell) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach (array_values($row) as $index => $cell) {
            $html .= $index === 0 ? '<th scope="row">' . $rbtxT($cell) . '</th>' : '<td data-label="' . esc_attr((string) $head[$index]) . '">' . $rbtxT($cell) . '</td>';
        }
        $html .= '</tr>';
    }

    return $html . '</tbody></table>';
};
$rbtxRow = static function (array $rows, string $class = 'rbtx-facts') use ($rbtxE, $rbtxT): string {
    $html = '<dl class="' . esc_attr($class) . '">';
    foreach ($rows as $row) {
        $html .= '<div><dt>' . $rbtxE($row[0]) . '</dt><dd>' . $rbtxT($row[1]) . '</dd></div>';
    }

    return $html . '</dl>';
};
$rbtxFilm = static function (array $film, bool $first) use ($rbtxE): string {
    $base = 'https://i.ytimg.com/vi/' . $film['id'] . '/';

    return '<figure class="rbtx-yt" data-yt="' . esc_attr((string) $film['id']) . '"><a href="' . esc_url('https://www.youtube.com/watch?v=' . $film['id']) . '" aria-label="' . esc_attr('Play the film: ' . $film['name']) . '">'
        . '<img src="' . esc_url($base . 'maxresdefault.jpg') . '" srcset="' . esc_attr($base . 'mqdefault.jpg 320w, ' . $base . 'maxresdefault.jpg 1280w') . '" sizes="(max-width: 980px) 100vw, 660px" width="1280" height="720" alt="' . esc_attr((string) $film['alt']) . '" decoding="async"' . ($first ? ' fetchpriority="high"' : ' loading="lazy"') . '>'
        . '<span aria-hidden="true"></span></a><figcaption>' . $rbtxE($film['note']) . '</figcaption></figure>';
};
$rbtxOut = static function (string $id, string $label, string $value = ''): string {
    return '<div><dt>' . esc_html($label) . '</dt><dd data-o="' . esc_attr($id) . '">' . esc_html($value) . '</dd></div>';
};
$rbtxSlide = static function (string $id, string $label, string $shown, float $min, float $max, float $step, float $value): string {
    return sprintf(
        '<label class="rbtx-in"><span>%s</span><output data-v="%s">%s</output><input type="range" data-i="%s" min="%s" max="%s" step="%s" value="%s"></label>',
        esc_html($label),
        esc_attr($id),
        esc_html($shown),
        esc_attr($id),
        esc_attr((string) $min),
        esc_attr((string) $max),
        esc_attr((string) $step),
        esc_attr((string) $value)
    );
};
