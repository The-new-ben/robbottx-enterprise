<?php

declare(strict_types=1);

namespace RobbottX\Core\Catalog;

/**
 * Public catalog pages: the gate, the robots, Elin's head, the part pages and the price guide.
 *
 * Pages are rendered from a versioned JSON record shipped with the plugin, so the
 * same bytes produce the same pages on every install. Nothing is stored in posts.
 */
final class Catalog
{
    private const DATA_FILE = 'resources/catalog/catalog.json';
    private const MARKET_FILE = 'resources/market/humanoid-prices.json';
    private const FILMS_FILE = 'resources/catalog/films.json';
    private const WATCH_FILE = 'resources/catalog/watch.json';
    private const CONCEPT_DIR = 'resources/robots/';
    private const REAL_DIR = 'resources/robots/real/';

    /** Pages of robots that other companies sell, and of the companies: path => record. A company's page goes live with its first robot. */
    private const REAL = array('robots/unitree/r1/' => 'unitree-r1', 'robots/unitree/g1/' => 'unitree-g1');
    private const MAKERS = array('robots/unitree/' => 'unitree');
    private const QUERY_VAR = 'rbtx_route';

    /** @var array<string, mixed>|null */
    private static ?array $data = null;

    /** @var array<string, mixed>|null */
    private static ?array $market = null;

    /** @var array<string, array<string, mixed>> */
    private static array $concepts = array();

    /** @var array<string, array<string, mixed>> */
    private static array $reals = array();

    /** @var array<string, mixed>|null */
    private static ?array $films = null;

    /** @var array<string, mixed>|null */
    private static ?array $watch = null;

    /** @var array{type: string, slug: string}|null */
    private static ?array $route = null;

    public static function boot(): void
    {
        add_filter('do_parse_request', array(self::class, 'parseRequest'), 1, 3);
        add_filter('query_vars', array(self::class, 'queryVars'));
        add_action('parse_query', array(self::class, 'parseQuery'));
        add_filter('posts_pre_query', array(self::class, 'skipPostsQuery'), 10, 2);
        add_filter('pre_handle_404', array(self::class, 'preHandle404'), 10, 2);
        add_filter('redirect_canonical', array(self::class, 'redirectCanonical'), PHP_INT_MAX - 1, 2);
        add_action('wp', array(self::class, 'detectFrontPage'), 1);
        add_filter('template_include', array(self::class, 'templateInclude'), PHP_INT_MAX);
        add_filter('pre_get_document_title', array(self::class, 'documentTitle'), PHP_INT_MAX);
        add_filter('body_class', array(self::class, 'bodyClass'));
        add_action('wp_head', array(self::class, 'renderHead'), 2);
        add_action('wp_enqueue_scripts', array(self::class, 'enqueue'), 30);
        add_action('wp_enqueue_scripts', array(self::class, 'dequeueTheme'), PHP_INT_MAX);
        add_action('init', array(self::class, 'registerSitemap'));
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        if (self::$data !== null) {
            return self::$data;
        }

        $raw = file_get_contents(ROBBOTTX_CORE_DIR . self::DATA_FILE);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        self::$data = is_array($decoded) ? $decoded : array();

        return self::$data;
    }

    /**
     * The price guide record: robots by purpose, each price with its source and read date.
     *
     * @return array<string, mixed>
     */
    public static function market(): array
    {
        if (self::$market !== null) {
            return self::$market;
        }

        $raw = file_get_contents(ROBBOTTX_CORE_DIR . self::MARKET_FILE);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        self::$market = is_array($decoded) ? $decoded : array();

        return self::$market;
    }

    /**
     * The films: each file with its length and moments, and which film stands on which page.
     *
     * @return array<string, mixed>
     */
    public static function films(): array
    {
        if (self::$films !== null) {
            return self::$films;
        }

        $raw = file_get_contents(ROBBOTTX_CORE_DIR . self::FILMS_FILE);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        self::$films = is_array($decoded) ? $decoded : array();

        return self::$films;
    }

    /**
     * One film with its public addresses.
     *
     * @return array<string, mixed>|null
     */
    public static function film(string $key): ?array
    {
        $film = self::films()['films'][$key] ?? null;
        if (! is_array($film)) {
            return null;
        }
        $film['url'] = home_url((string) (self::films()['base'] ?? '') . $film['file']);
        $film['poster_url'] = self::asset('films/' . $film['poster']);

        return $film;
    }

    /**
     * What a page says about its film, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function pageFilm(string $path): ?array
    {
        $page = self::films()['pages'][$path] ?? null;
        if (is_array($page)) {
            return $page;
        }
        $own = self::watch()['pages'][$path] ?? null;

        return is_array($own)
            ? array('film' => (string) $own['film'], 'mode' => 'wide', 'h' => (string) $own['h1'], 'p' => (string) $own['lede'], 'note' => (string) $own['note'])
            : null;
    }

    /**
     * The pages that belong to one film each: the film, a short answer with its sources, and the film scene by scene.
     *
     * @return array<string, mixed>
     */
    public static function watch(): array
    {
        if (self::$watch !== null) {
            return self::$watch;
        }

        $file = ROBBOTTX_CORE_DIR . self::WATCH_FILE;
        $raw = is_readable($file) ? file_get_contents($file) : false;
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        self::$watch = is_array($decoded) ? $decoded : array();

        return self::$watch;
    }

    /**
     * The path of a film's own page, or an empty string for a film without one.
     */
    public static function watchPath(string $film): string
    {
        foreach ((array) (self::watch()['pages'] ?? array()) as $path => $page) {
            if (($page['film'] ?? '') === $film) {
                return (string) $path;
            }
        }

        return '';
    }

    /**
     * @return array{type: string, slug: string}|null
     */
    public static function route(): ?array
    {
        return self::$route;
    }

    /**
     * A robot we plan but have not built: its jobs and the real robots each job is measured against.
     *
     * @return array<string, mixed>|null
     */
    public static function concept(string $slug): ?array
    {
        if (preg_match('/^[a-z]{2,20}$/', $slug) !== 1) {
            return null;
        }
        if (! array_key_exists($slug, self::$concepts)) {
            $file = ROBBOTTX_CORE_DIR . self::CONCEPT_DIR . $slug . '.json';
            $raw = is_readable($file) ? file_get_contents($file) : false;
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            self::$concepts[$slug] = is_array($decoded) ? $decoded : array();
        }

        return self::$concepts[$slug] !== array() ? self::$concepts[$slug] : null;
    }

    /**
     * A robot on sale, or the page of its maker, from its own record.
     *
     * @return array<string, mixed>|null
     */
    public static function real(string $id): ?array
    {
        if (! in_array($id, array_merge(array_values(self::REAL), array_values(self::MAKERS)), true)) {
            return null;
        }
        if (! array_key_exists($id, self::$reals)) {
            $file = ROBBOTTX_CORE_DIR . self::REAL_DIR . $id . '.json';
            $raw = is_readable($file) ? file_get_contents($file) : false;
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            self::$reals[$id] = is_array($decoded) ? $decoded : array();
        }

        return self::$reals[$id] !== array() ? self::$reals[$id] : null;
    }

    /**
     * Records of the robots on sale that have a page of their own.
     *
     * @return list<array<string, mixed>>
     */
    public static function reals(): array
    {
        return array_values(array_filter(array_map(array(self::class, 'real'), array_values(self::REAL))));
    }

    /**
     * Makers that have a page of their own.
     *
     * @return list<array<string, mixed>>
     */
    public static function makers(): array
    {
        return array_values(array_filter(array_map(array(self::class, 'real'), array_values(self::MAKERS))));
    }

    /**
     * The page of a maker by the name in the price guide, or an empty string for a maker without one.
     */
    public static function makerPath(string $name): string
    {
        foreach (self::makers() as $maker) {
            if ($maker['maker'] === $name) {
                return (string) $maker['path'];
            }
        }

        return '';
    }

    /**
     * The page of a robot in the price guide, or an empty string for a robot without one.
     */
    public static function realPath(string $id): string
    {
        $path = array_search($id, self::REAL, true);

        return $path !== false ? '/' . $path : '';
    }

    public static function handles(): bool
    {
        return self::$route !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function part(string $slug): ?array
    {
        foreach ((array) (self::data()['parts'] ?? array()) as $part) {
            if (is_array($part) && ($part['slug'] ?? '') === $slug) {
                return $part;
            }
        }

        return null;
    }

    public static function parseRequest(bool $parse, object $wp, mixed $extra = ''): bool
    {
        if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return $parse;
        }

        $path = self::requestPath();

        if ($path === 'llms.txt') {
            self::sendLlms();
        }

        $route = self::matchPath($path);
        if ($route === null) {
            return $parse;
        }

        self::$route = $route;
        $wp->query_vars = array(self::QUERY_VAR => $route['type']);
        $wp->matched_rule = 'robbottx-catalog';
        $wp->matched_query = self::QUERY_VAR . '=' . $route['type'];

        return false;
    }

    /**
     * @return array{type: string, slug: string}|null
     */
    public static function matchPath(string $path): ?array
    {
        $map = array(
            'robots/'            => array('type' => 'robots', 'slug' => ''),
            'robots/elin/'       => array('type' => 'robot', 'slug' => 'elin'),
            'robots/elin/head/'  => array('type' => 'system', 'slug' => 'head'),
            'robots/kaia/'       => array('type' => 'concept', 'slug' => 'kaia'),
            'robots/tavor/'      => array('type' => 'concept', 'slug' => 'tavor'),
            'parts/'             => array('type' => 'parts', 'slug' => ''),
            'humanoid-prices/'   => array('type' => 'prices', 'slug' => ''),
        );

        if (isset($map[$path])) {
            return $map[$path];
        }

        if (isset(self::REAL[$path])) {
            return array('type' => 'real', 'slug' => self::REAL[$path]);
        }
        if (isset(self::MAKERS[$path])) {
            return array('type' => 'maker', 'slug' => self::MAKERS[$path]);
        }

        if (isset(self::watch()['pages']['/' . $path])) {
            return array('type' => 'watch', 'slug' => (string) self::watch()['pages']['/' . $path]['film']);
        }

        if (preg_match('#^parts/([a-z0-9-]{2,64})/$#', $path, $match) === 1 && self::part($match[1]) !== null) {
            return array('type' => 'part', 'slug' => $match[1]);
        }

        return null;
    }

    private static function requestPath(): string
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        $path = (string) wp_parse_url($uri, PHP_URL_PATH);
        $home = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);

        if ($home !== '' && $home !== '/' && str_starts_with($path, $home)) {
            $path = substr($path, strlen($home));
        }

        return ltrim(rawurldecode($path), '/');
    }

    /**
     * @param list<string> $vars
     * @return list<string>
     */
    public static function queryVars(array $vars): array
    {
        $vars[] = self::QUERY_VAR;

        return $vars;
    }

    public static function parseQuery(object $query): void
    {
        if (self::$route === null || ! method_exists($query, 'is_main_query') || ! $query->is_main_query()) {
            return;
        }

        foreach (array('is_home', 'is_archive', 'is_404', 'is_singular', 'is_page', 'is_single', 'is_front_page') as $flag) {
            if (property_exists($query, $flag)) {
                $query->{$flag} = false;
            }
        }
    }

    public static function skipPostsQuery(mixed $posts, object $query): mixed
    {
        if (self::$route !== null && method_exists($query, 'is_main_query') && $query->is_main_query()) {
            return array();
        }

        return $posts;
    }

    public static function preHandle404(bool $preempt, object $query): bool
    {
        return self::$route !== null ? true : $preempt;
    }

    public static function redirectCanonical(mixed $redirectUrl, mixed $requestedUrl): mixed
    {
        return self::$route !== null ? false : $redirectUrl;
    }

    public static function detectFrontPage(): void
    {
        if (self::$route !== null || is_admin() || ! is_front_page() || is_paged() || is_search()) {
            return;
        }

        foreach (array('is_woocommerce', 'is_shop', 'is_cart', 'is_checkout', 'is_account_page') as $conditional) {
            if (function_exists($conditional) && $conditional()) {
                return;
            }
        }

        self::$route = array('type' => 'gate', 'slug' => '');
    }

    public static function templateInclude(string $template): string
    {
        if (self::$route === null) {
            return $template;
        }

        status_header(200);

        return ROBBOTTX_CORE_DIR . 'views/catalog/layout.php';
    }

    /**
     * @return array{title: string, description: string, path: string, image: string}
     */
    public static function meta(): array
    {
        $route = self::$route ?? array('type' => '', 'slug' => '');
        $og = 'og-elin-1200.jpg';

        switch ($route['type']) {
            case 'gate':
                return array(
                    'title' => 'RobbottX: humanoid robot parts, mapped part by part',
                    'description' => 'RobbottX maps humanoid robot parts one by one: Elin\'s head in 3D, 521 parts with part numbers, sizes, masses and sources, and a spec page for key chips.',
                    'path' => '/',
                    'image' => $og,
                );
            case 'robots':
                return array(
                    'title' => 'RobbottX humanoid robots: Elin, Tavor and Kaia',
                    'description' => 'Our humanoid robots: Elin, the home humanoid with a 521-part head in 3D; Kaia for elderly care and Tavor for factory work, each planned against real robots.',
                    'path' => '/robots/',
                    'image' => $og,
                );
            case 'robot':
                return array(
                    'title' => 'Elin RB-01 humanoid robot: parts list, diagram and bill of materials',
                    'description' => 'Elin RB-01 humanoid robot: a parts list with part numbers, an exploded 3D diagram, mass by group and a bill of materials with a source on each line.',
                    'path' => '/robots/elin/',
                    'image' => $og,
                );
            case 'system':
                return array(
                    'title' => 'Humanoid robot head, part by part: Elin\'s 521 parts in 3D',
                    'description' => 'Elin\'s humanoid robot head in 3D, part by part: 521 objects in 12 groups, 24 motors, 2.31 kg, each part with its number, size, mass and source.',
                    'path' => '/robots/elin/head/',
                    'image' => 'og-head-1200.jpg',
                );
            case 'concept':
                $concept = self::concept($route['slug']) ?? array();
                return array(
                    'title' => (string) ($concept['title'] ?? ''),
                    'description' => (string) ($concept['description'] ?? ''),
                    'path' => (string) ($concept['path'] ?? '/robots/'),
                    'image' => preg_match('/^og-[a-z]{2,20}-1200\.jpg$/', (string) ($concept['og'] ?? '')) === 1 ? (string) $concept['og'] : $og,
                );
            case 'watch':
                $path = self::watchPath($route['slug']);
                $own = (array) (self::watch()['pages'][$path] ?? array());
                return array(
                    'title' => (string) ($own['title'] ?? ''),
                    'description' => (string) ($own['description'] ?? ''),
                    'path' => $path,
                    'image' => (string) ($own['og'] ?? $og),
                );
            case 'real':
            case 'maker':
                $real = self::real($route['slug']) ?? array();
                return array(
                    'title' => (string) ($real['title'] ?? ''),
                    'description' => (string) ($real['description'] ?? ''),
                    'path' => (string) ($real['path'] ?? '/robots/'),
                    'image' => (string) ($real['og'] ?? $og),
                );
            case 'parts':
                return array(
                    'title' => 'Humanoid robot parts list: specs and where each part is used',
                    'description' => 'Humanoid robot parts list from Elin\'s head: ' . count((array) (self::data()['hub'] ?? array())) . ' part numbers with what each part does, the maker, how many are used and where, and spec pages for key chips.',
                    'path' => '/parts/',
                    'image' => 'og-parts-1200.jpg',
                );
            case 'part':
                $part = self::part($route['slug']) ?? array();
                return array(
                    'title' => (string) ($part['title'] ?? ''),
                    'description' => (string) ($part['description'] ?? ''),
                    'path' => (string) ($part['url'] ?? '/parts/'),
                    'image' => 'og-parts-1200.jpg',
                );
            case 'prices':
                $market = self::market();
                return array(
                    'title' => (string) ($market['title'] ?? ''),
                    'description' => (string) ($market['description'] ?? ''),
                    'path' => (string) ($market['path'] ?? '/humanoid-prices/'),
                    'image' => 'og-prices-1200.jpg',
                );
        }

        return array('title' => '', 'description' => '', 'path' => '/', 'image' => $og);
    }

    public static function documentTitle(mixed $title): mixed
    {
        if (self::$route === null) {
            return $title;
        }

        $meta = self::meta();

        return $meta['title'] !== '' ? $meta['title'] : $title;
    }

    /**
     * @param list<string> $classes
     * @return list<string>
     */
    public static function bodyClass(array $classes): array
    {
        if (self::$route === null) {
            return $classes;
        }

        $classes = array_values(array_diff($classes, array('home', 'blog', 'page', 'page-template-default', 'error404')));
        $classes[] = 'rbtx-cat';
        $classes[] = 'rbtx-cat-' . self::$route['type'];

        return $classes;
    }

    public static function url(string $path): string
    {
        return home_url($path);
    }

    public static function asset(string $relative): string
    {
        return ROBBOTTX_CORE_URL . 'assets/catalog/' . ltrim($relative, '/');
    }

    public static function renderHead(): void
    {
        if (self::$route === null) {
            return;
        }

        remove_action('wp_head', 'rel_canonical');
        $meta = self::meta();
        $canonical = self::url($meta['path']);
        $image = self::asset('img/' . $meta['image']);

        echo '<meta name="description" content="' . esc_attr($meta['description']) . '">' . "\n";
        echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "\n";
        $og = array(
            'og:title' => $meta['title'],
            'og:description' => $meta['description'],
            'og:url' => $canonical,
            'og:type' => self::$route['type'] === 'watch' ? 'video.other' : 'website',
            'og:site_name' => 'RobbottX',
            'og:locale' => 'en_US',
            'og:image' => $image,
            'og:image:width' => '1200',
            'og:image:height' => '630',
        );
        $pageFilm = self::pageFilm($meta['path']);
        $film = ($pageFilm['mode'] ?? '') === 'wide' ? self::film((string) $pageFilm['film']) : null;
        if ($film !== null) {
            $og['og:video'] = $film['url'];
            $og['og:video:type'] = 'video/mp4';
            $og['og:video:width'] = (string) $film['w'];
            $og['og:video:height'] = (string) $film['h'];
        }
        foreach ($og as $property => $content) {
            echo '<meta property="' . esc_attr($property) . '" content="' . esc_attr($content) . '">' . "\n";
        }
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($meta['title']) . '">' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr($meta['description']) . '">' . "\n";
        echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "\n";
        echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
        echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";

        if (in_array(self::$route['type'], array('robot', 'system'), true)) {
            $map = array(
                'imports' => array(
                    'three' => 'https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.js',
                    'three/addons/' => 'https://cdn.jsdelivr.net/npm/three@0.180.0/examples/jsm/',
                ),
            );
            echo '<script type="importmap">' . wp_json_encode($map, JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
        }

        $schema = Schema::graph(self::$route, $meta, $canonical, $image);
        $encoded = wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_string($encoded)) {
            echo '<script type="application/ld+json">' . $encoded . '</script>' . "\n";
        }
    }

    public static function enqueue(): void
    {
        if (self::$route === null) {
            return;
        }

        wp_enqueue_style(
            'robbottx-catalog-fonts',
            'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans+Condensed:wght@600;700&family=IBM+Plex+Sans:wght@400;500;600&display=swap',
            array(),
            null
        );
        wp_enqueue_style(
            'robbottx-catalog',
            self::asset('catalog.css'),
            array(),
            ROBBOTTX_CORE_VERSION
        );
        wp_enqueue_script(
            'robbottx-catalog',
            self::asset('catalog.js'),
            array(),
            ROBBOTTX_CORE_VERSION,
            array('strategy' => 'defer', 'in_footer' => true)
        );

        if (self::$route['type'] === 'part') {
            wp_enqueue_style('robbottx-part', self::asset('part.css'), array('robbottx-catalog'), ROBBOTTX_CORE_VERSION);
            wp_enqueue_script(
                'robbottx-part',
                self::asset('part.js'),
                array(),
                ROBBOTTX_CORE_VERSION,
                array('strategy' => 'defer', 'in_footer' => true)
            );
        }

        if (in_array(self::$route['type'], array('real', 'maker'), true)) {
            wp_enqueue_style('robbottx-real', self::asset('real.css'), array('robbottx-catalog'), ROBBOTTX_CORE_VERSION);
            wp_enqueue_script(
                'robbottx-real',
                self::asset('real.js'),
                array(),
                ROBBOTTX_CORE_VERSION,
                array('strategy' => 'defer', 'in_footer' => true)
            );
        }

        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
    }

    public static function dequeueTheme(): void
    {
        if (self::$route === null) {
            return;
        }

        foreach (
            array(
                'robbottx', 'global-styles', 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles',
                'core-block-supports', 'robbottx-flagship-system', 'searchandfilter', 'woocommerce-layout',
                'woocommerce-smallscreen', 'woocommerce-general', 'woocommerce-blocktheme', 'woocommerce-inline',
                'brands-styles', 'wc-blocks-style', 'site-reviews',
            ) as $handle
        ) {
            wp_dequeue_style($handle);
        }

        foreach (
            array('robbottx-flagship-system', 'wc-add-to-cart', 'woocommerce', 'sourcebuster-js', 'wc-order-attribution', 'site-reviews') as $handle
        ) {
            wp_dequeue_script($handle);
        }
    }

    public static function registerSitemap(): void
    {
        if (! function_exists('wp_register_sitemap_provider') || ! class_exists('WP_Sitemaps_Provider')) {
            return;
        }

        wp_register_sitemap_provider('catalog', new SitemapProvider());
    }

    /**
     * @return list<string>
     */
    public static function publicPaths(): array
    {
        $paths = array('/robots/', '/robots/elin/', '/robots/elin/head/', '/robots/kaia/', '/robots/tavor/', '/parts/');
        array_splice($paths, 5, 0, array_keys((array) (self::watch()['pages'] ?? array())));
        foreach (array_merge(array_keys(self::MAKERS), array_keys(self::REAL)) as $path) {
            $paths[] = '/' . $path;
        }
        foreach ((array) (self::data()['parts'] ?? array()) as $part) {
            if (is_array($part) && isset($part['url'])) {
                $paths[] = (string) $part['url'];
            }
        }
        $paths[] = (string) (self::market()['path'] ?? '/humanoid-prices/');

        return $paths;
    }

    /**
     * Date a public page's content was last changed, for the sitemap.
     */
    public static function lastModified(string $path): string
    {
        $real = self::REAL[ltrim($path, '/')] ?? self::MAKERS[ltrim($path, '/')] ?? '';
        if ($real !== '') {
            return (string) (self::real($real)['changed'] ?? self::real($real)['read'] ?? '2026-12-24');
        }
        if (isset(self::watch()['pages'][$path])) {
            return (string) (self::watch()['updated'] ?? '2026-12-23');
        }
        // The list of robots and the price guide change with every new robot page.
        if (in_array($path, array('/robots/', (string) (self::market()['path'] ?? '/humanoid-prices/')), true)) {
            return (string) (self::market()['updated'] ?? self::market()['read'] ?? '2026-12-24');
        }
        // Release 0.2.22: a film on every page.
        if (self::pageFilm($path) !== null) {
            return '2026-12-23';
        }
        // Release 0.2.19: the part pages and the pages that show the robots.
        if (str_starts_with($path, '/parts/') || in_array($path, array('/', '/robots/', '/robots/kaia/', '/robots/tavor/'), true)) {
            return '2026-12-22';
        }
        if (preg_match('#^/robots/([a-z]{2,20})/$#', $path, $match) === 1 && self::concept($match[1]) !== null) {
            return (string) (self::concept($match[1])['read'] ?? '2026-12-09');
        }
        $market = self::market();
        if ($path === ($market['path'] ?? '') && isset($market['read'])) {
            return (string) ($market['updated'] ?? $market['read']);
        }

        return '2026-12-09';
    }

    private static function sendLlms(): void
    {
        $lines = array(
            '# RobbottX',
            '',
            '> Humanoid robots, part by part: our own designs, and robots that are on sale, with their prices, sizes and joints. Each of our robots is a tree of parts; each part carries its maker\'s part number, size, mass and the source of each number, with one of three labels: manufacturer specification, our design, or illustration.',
            '',
            '## Pages',
            '',
            '- [Gate](' . home_url('/') . '): the robots, the five levels of the tree, and how to read a number.',
            '- [Robots](' . home_url('/robots/') . '): Elin, Kaia and Tavor. Elin is the modelled robot; Kaia is our robot for elderly care and Tavor our robot for warehouse and factory work, both planned but not built.',
            '- [Elin RB-01](' . home_url('/robots/elin/') . '): parts list, exploded 3D diagram, mass by group.',
            '- [Elin\'s head](' . home_url('/robots/elin/head/') . '): 521 objects in 12 groups and 95 tree lines, with a source on each line.',
            '- [Kaia, robot for elderly care](' . home_url('/robots/kaia/') . '): our humanoid for elderly care, not built yet: five jobs, each measured against a real care robot with its source and date.',
            '- [Tavor, humanoid robot for warehouse and factory work](' . home_url('/robots/tavor/') . '): not built yet: six jobs, each measured against a real industrial humanoid (Atlas, Digit 5, Walker S2, Apollo 2) with its source and date.',
            '- [Parts list](' . home_url('/parts/') . '): ' . count((array) (self::data()['hub'] ?? array())) . ' part numbers used in the head, with where each is used.',
        );
        foreach ((array) (self::data()['parts'] ?? array()) as $part) {
            if (is_array($part)) {
                $lines[] = '- [' . ($part['name'] ?? $part['mpn']) . '](' . home_url((string) $part['url']) . '): ' . $part['lede'];
            }
        }
        $market = self::market();
        $lines[] = '- [Humanoid robot prices 2026](' . home_url((string) ($market['path'] ?? '/humanoid-prices/')) . '): ' . count((array) ($market['robots'] ?? array())) . ' humanoid robots by other makers, grouped by purpose. Only a price read on the maker\'s own page is shown as a price, with its source and date; press and reseller figures are labelled as not verified. RobbottX does not sell robots.';
        foreach (array_merge(self::makers(), self::reals()) as $real) {
            $lines[] = '- [' . $real['name'] . '](' . home_url((string) $real['path']) . '): ' . $real['description'];
        }
        $lines[] = '';
        $lines[] = '## Films';
        $lines[] = '';
        foreach ((array) (self::watch()['pages'] ?? array()) as $path => $own) {
            $film = self::film((string) $own['film']);
            if ($film !== null) {
                $lines[] = '- [' . $own['h1'] . '](' . home_url((string) $path) . '): ' . $film['description'];
            }
        }
        $lines[] = '';
        $lines[] = 'Elin, Tavor and Kaia are original designs and characters, not products of another company. Real parts, the robots in the price guide and the robots with pages of their own belong to their makers, and RobbottX is not connected to them; numbers are copied from the makers\' own pages with the date they were read.';

        status_header(200);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo implode("\n", $lines) . "\n";
        exit;
    }
}
