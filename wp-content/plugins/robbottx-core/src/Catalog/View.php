<?php

declare(strict_types=1);

namespace RobbottX\Core\Catalog;

/**
 * Small rendering helpers shared by the catalog views. Every value is escaped here.
 */
final class View
{
    private const TRUTH = array(
        'maker' => array('Manufacturer spec', 'is-maker'),
        'design' => array('Our design', 'is-design'),
        'verify' => array('Size to verify', 'is-verify'),
        'illustration' => array('Illustration', 'is-illustration'),
        'none' => array('Not a separate object', 'is-none'),
    );

    /** Price states on the price guide: only a maker price is shown as a price. */
    private const PRICE = array(
        'maker' => array('Maker price', 'is-price'),
        'press' => array('Press figure, not verified', 'is-press'),
        'none' => array('Not published', 'is-unpub'),
        'conflict' => array('CONFLICT', 'is-conflict'),
    );

    public static function priceChip(string $state, string $label = ''): string
    {
        [$text, $class] = self::PRICE[$state] ?? self::PRICE['none'];

        return '<span class="rbtx-chip ' . $class . '">' . self::e($label !== '' ? $label : $text) . '</span>';
    }

    public static function usd(int $amount): string
    {
        return 'USD ' . number_format($amount);
    }

    public static function e(mixed $value): string
    {
        return esc_html((string) $value);
    }

    public static function a(mixed $value): string
    {
        return esc_attr((string) $value);
    }

    public static function chip(string $truth, string $label = ''): string
    {
        [$text, $class] = self::TRUTH[$truth] ?? self::TRUTH['verify'];

        return '<span class="rbtx-chip ' . $class . '">' . self::e($label !== '' ? $label : $text) . '</span>';
    }

    public static function truthLabel(string $truth): string
    {
        return (self::TRUTH[$truth] ?? self::TRUTH['verify'])[0];
    }

    public static function mass(float $grams): string
    {
        if ($grams <= 0) {
            return '';
        }
        if ($grams < 0.1) {
            return '<0.1 g';
        }
        if ($grams < 10) {
            return number_format($grams, 1) . ' g';
        }

        return number_format($grams, 0) . ' g';
    }

    public static function date(string $iso): string
    {
        $time = strtotime($iso . ' 12:00:00 UTC');

        return $time ? gmdate('j M Y', $time) : $iso;
    }

    /**
     * @param array<string, mixed> $picture
     */
    public static function img(array $picture, string $alt, string $sizes, bool $eager = false, string $class = ''): string
    {
        $files = (array) ($picture['files'] ?? array());
        if ($files === array()) {
            return '';
        }

        $srcset = array();
        foreach ($files as $file) {
            $srcset[] = esc_url(Catalog::asset('img/' . $file['file'])) . ' ' . (int) $file['w'] . 'w';
        }
        $largest = $files[count($files) - 1];
        $first = $files[0];

        return sprintf(
            '<img src="%s" srcset="%s" sizes="%s" width="%d" height="%d" alt="%s"%s%s decoding="async">',
            esc_url(Catalog::asset('img/' . $first['file'])),
            esc_attr(implode(', ', $srcset)),
            esc_attr($sizes),
            (int) $largest['w'],
            (int) $largest['h'],
            esc_attr($alt),
            $eager ? ' fetchpriority="high"' : ' loading="lazy"',
            $class !== '' ? ' class="' . esc_attr($class) . '"' : ''
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function picture(string $key): array
    {
        return (array) (Catalog::data()['pictures'][$key] ?? array());
    }

    /**
     * @param list<array{0: string, 1: string}> $crumbs
     */
    public static function breadcrumbs(array $crumbs): string
    {
        $html = '<nav class="rbtx-crumbs" aria-label="Breadcrumb"><ol>';
        $last = count($crumbs) - 1;
        foreach ($crumbs as $index => [$label, $href]) {
            $html .= $index === $last
                ? '<li aria-current="page">' . self::e($label) . '</li>'
                : '<li><a href="' . esc_url(home_url($href)) . '">' . self::e($label) . '</a></li>';
        }

        return $html . '</ol></nav>';
    }

    /**
     * @param list<array{0: string, 1: string}> $numbers
     */
    public static function numbers(array $numbers): string
    {
        $html = '<dl class="rbtx-numbers">';
        foreach ($numbers as [$value, $label]) {
            $html .= '<div><dt>' . self::e($label) . '</dt><dd>' . self::e($value) . '</dd></div>';
        }

        return $html . '</dl>';
    }

    public static function truthSummary(): string
    {
        $truth = (array) (Catalog::data()['summary']['truth'] ?? array());

        return '<p class="rbtx-chips" aria-label="How many parts carry each label">'
            . self::chip('maker', 'Manufacturer spec ' . (int) ($truth['maker'] ?? 0))
            . self::chip('design', 'Our design ' . (int) ($truth['design'] ?? 0))
            . self::chip('illustration', 'Illustration ' . (int) ($truth['illustration'] ?? 0))
            . self::chip('verify', 'Size to verify ' . (int) ($truth['verify'] ?? 0))
            . '</p>';
    }

    public static function titleBlock(string $drawing, string $rev, string $truth): string
    {
        return '<table class="rbtx-titleblock" aria-label="Drawing title block"><tbody>'
            . '<tr><th scope="row">Drawing</th><td>' . self::e($drawing) . '</td></tr>'
            . '<tr><th scope="row">Rev</th><td>' . self::e($rev) . '</td></tr>'
            . '<tr><th scope="row">Truth</th><td>' . self::e($truth) . '</td></tr>'
            . '</tbody></table>';
    }

    /**
     * Elin as a person, with the machine under her face. She arrives whole; dragging opens her.
     */
    public static function elin(): string
    {
        $robot = Catalog::asset('robot/');

        return '<figure class="rbtx-hero-face"><div class="rbtx-stage" data-stage="main">'
            . '<div class="rbtx-mech"><img src="' . esc_url($robot . 'mech.webp') . '" alt="Inside Elin\'s head: frame, motors, eyes, jaw and neck" width="1032" height="1200" decoding="async" fetchpriority="low"></div>'
            . '<div class="rbtx-face"><img src="' . esc_url($robot . 'face.webp') . '" alt="Elin, a humanoid robot character with a human face (illustration)" width="860" height="1000" decoding="async" fetchpriority="high"></div>'
            . '<input data-cut type="range" min="0" max="100" value="9" step="0.5" disabled aria-label="Slide between Elin\'s face and the machine inside"><div class="rbtx-bar" aria-hidden="true"></div>'
            . '</div><figcaption><p class="rbtx-chips">' . self::chip('illustration', 'Face: illustration') . self::chip('design', 'Machine: our model') . '</p>'
            . '<span class="rbtx-need-js">Drag across Elin\'s face to see the machine inside.</span></figcaption></figure>';
    }

    /**
     * The 3D model. Until the reader opens it the picture is Elin as a person; the exploded diagram is one click away.
     */
    public static function viewer(string $diagramKey, string $diagramAlt, string $label): string
    {
        $glb = (array) (Catalog::data()['glb'] ?? array());
        $parts = (array) ($glb['parts'] ?? array());
        $face = (array) ($glb['face'] ?? array());
        $faceHq = (array) ($glb['face_hq'] ?? array());
        $megabytes = number_format((((int) ($parts['bytes'] ?? 0)) + ((int) ($face['bytes'] ?? 0))) / 1048576, 1);

        return '<div class="rbtx-viewer" data-rbtx-viewer'
            . ' data-module="' . esc_url(Catalog::asset('viewer.js') . '?ver=' . ROBBOTTX_CORE_VERSION) . '"'
            . ' data-parts="' . esc_url(home_url((string) ($parts['url'] ?? ''))) . '"'
            . ' data-face="' . esc_url(home_url((string) ($face['url'] ?? ''))) . '"'
            . ' data-face-hq="' . esc_url(home_url((string) ($faceHq['url'] ?? ''))) . '">'
            . '<div class="rbtx-viewer-poster"><img src="' . esc_url(Catalog::asset('robot/') . 'face.webp') . '" alt="Elin before the 3D model opens (illustration)" width="860" height="1000" loading="lazy" decoding="async"></div>'
            . '<div class="rbtx-viewer-start"><button type="button" class="rbtx-btn is-dark" data-rbtx-open>' . self::e($label) . '</button>'
            . '<span class="rbtx-mono">' . self::e($megabytes) . ' MB, loads when you press</span></div>'
            . '<script type="application/json" data-rbtx-lines>' . self::lineRecords() . '</script>'
            . '</div>'
            . '<details class="rbtx-diagram"><summary>Exploded diagram</summary>' . self::img(self::picture($diagramKey), $diagramAlt, '(max-width: 900px) 100vw, 760px') . '</details>';
    }

    /**
     * Public tree-line records for the 3D panel, so a clicked part shows the same record as the tables.
     */
    private static function lineRecords(): string
    {
        $records = array();
        foreach ((array) (Catalog::data()['lines'] ?? array()) as $line) {
            if (! is_array($line)) {
                continue;
            }
            $records[(string) $line['id']] = array(
                (string) $line['name'],
                (string) $line['pn'],
                (string) $line['source'],
                $line['page'] !== '' ? '/parts/' . $line['page'] . '/' : '',
                (string) $line['truth'],
            );
        }
        $json = wp_json_encode($records, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

        return is_string($json) ? $json : '{}';
    }
}
