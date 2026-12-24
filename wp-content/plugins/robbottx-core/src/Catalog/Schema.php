<?php

declare(strict_types=1);

namespace RobbottX\Core\Catalog;

/**
 * Structured data for the catalog pages.
 *
 * Parts and robots are described as things with a stable identifier rather than as
 * products for sale: nothing on these pages is offered for sale.
 */
final class Schema
{
    /**
     * @param array{type: string, slug: string} $route
     * @param array{title: string, description: string, path: string, image: string} $meta
     * @return array<string, mixed>
     */
    public static function graph(array $route, array $meta, string $canonical, string $image): array
    {
        $home = home_url('/');
        $graph = array(
            array(
                '@type' => 'Organization',
                '@id' => $home . '#organization',
                'name' => 'RobbottX',
                'url' => $home,
                'description' => 'Humanoid robots, part by part: original designs taken apart down to the screws, and robots that are on sale, with their prices, sizes and joints and the source of each number.',
            ),
            array(
                '@type' => 'WebSite',
                '@id' => $home . '#website',
                'url' => $home,
                'name' => 'RobbottX',
                'inLanguage' => 'en',
                'publisher' => array('@id' => $home . '#organization'),
            ),
        );

        $page = array(
            '@type' => in_array($route['type'], array('robots', 'maker', 'parts', 'prices'), true) ? 'CollectionPage' : 'WebPage',
            '@id' => $canonical . '#webpage',
            'url' => $canonical,
            'name' => $meta['title'],
            'description' => $meta['description'],
            'inLanguage' => 'en',
            'isPartOf' => array('@id' => $home . '#website'),
            'primaryImageOfPage' => array('@type' => 'ImageObject', 'url' => $image, 'width' => 1200, 'height' => 630),
            'dateModified' => Catalog::lastModified($meta['path']),
        );

        $data = Catalog::data();
        $crumbs = array(array('RobbottX', $home));

        switch ($route['type']) {
            case 'robots':
                $crumbs[] = array('Robots', home_url('/robots/'));
                $page['mainEntity'] = array(
                    '@type' => 'ItemList',
                    'itemListElement' => array(
                        array('@type' => 'ListItem', 'position' => 1, 'name' => 'Elin RB-01', 'url' => home_url('/robots/elin/')),
                        array('@type' => 'ListItem', 'position' => 2, 'name' => 'Kaia', 'url' => home_url('/robots/kaia/')),
                        array('@type' => 'ListItem', 'position' => 3, 'name' => 'Tavor', 'url' => home_url('/robots/tavor/')),
                    ),
                );
                break;
            case 'robot':
                $crumbs[] = array('Robots', home_url('/robots/'));
                $crumbs[] = array('Elin', home_url('/robots/elin/'));
                $page['about'] = self::elin($data);
                break;
            case 'system':
                $crumbs[] = array('Robots', home_url('/robots/'));
                $crumbs[] = array('Elin', home_url('/robots/elin/'));
                $crumbs[] = array('Head', home_url('/robots/elin/head/'));
                $page['mainEntity'] = self::head($data);
                break;
            case 'concept':
                $concept = Catalog::concept($route['slug']) ?? array();
                $crumbs[] = array('Robots', home_url('/robots/'));
                $crumbs[] = array((string) ($concept['name'] ?? ''), $canonical);
                break;
            case 'maker':
                $real = Catalog::real($route['slug']) ?? array();
                $crumbs[] = array('Robots', home_url('/robots/'));
                $crumbs[] = array((string) ($real['maker'] ?? ''), $canonical);
                $items = array();
                foreach ((array) ($real['robots'] ?? array()) as $index => $robot) {
                    $items[] = array('@type' => 'ListItem', 'position' => $index + 1, 'item' => array_filter(array(
                        '@type' => 'Thing',
                        'additionalType' => 'https://schema.org/Product',
                        'name' => (string) $robot['name'],
                        'url' => Catalog::realPath((string) ($robot['id'] ?? '')) !== '' ? home_url(Catalog::realPath((string) $robot['id'])) : (string) $robot['url'],
                    )));
                }
                $page['mainEntity'] = array('@type' => 'ItemList', 'name' => (string) ($real['h1'] ?? ''), 'numberOfItems' => count($items), 'itemListElement' => $items);
                break;
            case 'real':
                $real = Catalog::real($route['slug']) ?? array();
                $crumbs[] = array('Robots', home_url('/robots/'));
                $crumbs[] = array((string) ($real['maker'] ?? ''), home_url((string) ($real['maker_path'] ?? '/robots/')));
                $crumbs[] = array((string) ($real['short'] ?? ''), $canonical);
                $page['about'] = array(
                    '@type' => 'Thing',
                    '@id' => $canonical . '#robot',
                    'additionalType' => 'https://schema.org/Product',
                    'name' => (string) ($real['name'] ?? ''),
                    'description' => (string) ($real['lede'] ?? ''),
                    'url' => $canonical,
                    'sameAs' => (string) ($real['sources'][0][1] ?? ''),
                    'subjectOf' => array('@id' => $canonical . '#film'),
                );
                $page['citation'] = array_map(static fn (array $source): array => array('@type' => 'CreativeWork', 'name' => (string) $source[0], 'url' => (string) $source[1]), (array) ($real['sources'] ?? array()));
                break;
            case 'watch':
                $own = (array) (Catalog::watch()['pages'][$meta['path']] ?? array());
                $crumbs[] = array('Robots', home_url('/robots/'));
                $crumbs[] = array((string) ($own['name'] ?? ''), home_url((string) ($own['robot_url'] ?? '/robots/')));
                $crumbs[] = array((string) ($own['crumb'] ?? ''), $canonical);
                $page['mainEntity'] = array('@id' => $canonical . '#film-' . $route['slug']);
                $page['citation'] = array_map(static fn (array $source): array => array('@type' => 'CreativeWork', 'name' => (string) $source[0], 'url' => (string) $source[1]), (array) ($own['sources'] ?? array()));
                break;
            case 'parts':
                $crumbs[] = array('Parts', home_url('/parts/'));
                $items = array();
                $position = 1;
                foreach ((array) ($data['parts'] ?? array()) as $part) {
                    $items[] = array('@type' => 'ListItem', 'position' => $position++, 'name' => (string) ($part['name'] ?? $part['mpn']), 'url' => home_url($part['url']));
                }
                $page['mainEntity'] = array('@type' => 'ItemList', 'itemListElement' => $items);
                break;
            case 'part':
                $part = Catalog::part($route['slug']) ?? array();
                $crumbs[] = array('Parts', home_url('/parts/'));
                $crumbs[] = array((string) ($part['name'] ?? $part['mpn'] ?? ''), $canonical);
                $page['about'] = self::part($part, $canonical);
                break;
            case 'prices':
                $crumbs[] = array('Humanoid robot prices 2026', $canonical);
                $page['mainEntity'] = self::priceList(Catalog::market(), $canonical);
                break;
        }

        $graph[] = $page;

        if (count($crumbs) > 1) {
            $list = array();
            foreach ($crumbs as $index => $crumb) {
                $list[] = array('@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb[0], 'item' => $crumb[1]);
            }
            $graph[] = array('@type' => 'BreadcrumbList', '@id' => $canonical . '#breadcrumb', 'itemListElement' => $list);
            $graph[count($graph) - 2]['breadcrumb'] = array('@id' => $canonical . '#breadcrumb');
        }

        $films = self::films($meta['path'], $canonical);
        if ($films !== array()) {
            foreach ($graph as $index => $node) {
                if (($node['@id'] ?? '') === $canonical . '#webpage') {
                    $graph[$index]['video'] = array_map(static fn (array $film): array => array('@id' => $film['@id']), $films);
                }
            }
            array_push($graph, ...array_values(array_filter($films, static fn (array $film): bool => isset($film['@type']))));
        }

        if ($route['type'] === 'prices') {
            $graph[] = self::faq(Catalog::market(), $canonical);
        }
        if ($route['type'] === 'watch') {
            $own = (array) (Catalog::watch()['pages'][$meta['path']] ?? array());
            $faq = array_map(static fn (array $row): array => array('q' => $row['ask'], 'a' => implode(' ', (array) $row['answer'])), array($own, ...(array) ($own['more'] ?? array())));
            $graph[] = self::faq(array('faq' => $faq), $canonical);
        }
        if (in_array($route['type'], array('real', 'maker'), true)) {
            $real = Catalog::real($route['slug']) ?? array();
            $graph[] = self::faq($real, $canonical);
            foreach (array('film', 'film2') as $key) {
                if (isset($real[$key])) {
                    $graph[] = self::makerFilm((array) $real[$key], $canonical . '#' . $key);
                }
            }
        }
        if ($route['type'] === 'part') {
            $graph[] = self::faq(Catalog::part($route['slug']) ?? array(), $canonical);
        }

        return array('@context' => 'https://schema.org', '@graph' => $graph);
    }

    /**
     * The films on a page, each with its moments. They are marked as made with AI video, as the page says.
     *
     * @return list<array<string, mixed>>
     */
    private static function films(string $path, string $canonical): array
    {
        $page = Catalog::pageFilm($path);
        if ($page === null) {
            return array();
        }
        $keys = ($page['mode'] ?? '') === 'row'
            ? array_map(static fn (array $item): string => (string) $item['film'], (array) ($page['items'] ?? array()))
            : array((string) $page['film']);
        $nodes = array();
        foreach ($keys as $key) {
            $film = Catalog::film($key);
            if ($film === null) {
                continue;
            }
            $home = Catalog::watchPath($key);
            if ($home !== '' && $home !== $path) {
                $nodes[] = array('@id' => home_url($home) . '#film-' . $key);
                continue;
            }
            $node = array(
                '@type' => 'VideoObject',
                '@id' => $canonical . '#film-' . $key,
                'name' => (string) $film['name'],
                'description' => (string) $film['description'],
                'thumbnailUrl' => array((string) $film['poster_url']),
                'uploadDate' => (string) $film['uploaded'],
                'duration' => 'PT' . (int) round((float) $film['seconds']) . 'S',
                'contentUrl' => (string) $film['url'],
                'encodingFormat' => 'video/mp4',
                'width' => (int) $film['w'],
                'height' => (int) $film['h'],
                'inLanguage' => 'en',
                'isFamilyFriendly' => true,
                'digitalSourceType' => 'https://schema.org/TrainedAlgorithmicMediaDigitalSource',
                'creator' => array('@id' => home_url('/') . '#organization'),
                'publisher' => array('@id' => home_url('/') . '#organization'),
            );
            $moments = ($page['mode'] ?? '') === 'wide' ? array_values((array) ($film['chapters'] ?? array())) : array();
            foreach ($moments as $index => [$at, $label]) {
                $node['hasPart'][] = array(
                    '@type' => 'Clip',
                    'name' => (string) $label,
                    'startOffset' => (int) ceil((float) $at),
                    'endOffset' => (int) (isset($moments[$index + 1]) ? ceil((float) $moments[$index + 1][0]) : round((float) $film['seconds'])),
                    'url' => $canonical . '?t=' . (int) ceil((float) $at),
                );
            }
            $nodes[] = $node;
        }

        return $nodes;
    }

    /**
     * A film of the maker's own, on the maker's channel.
     *
     * @param array<string, mixed> $film
     * @return array<string, mixed>
     */
    private static function makerFilm(array $film, string $id): array
    {
        return array(
            '@type' => 'VideoObject',
            '@id' => $id,
            'name' => (string) $film['name'],
            'description' => (string) $film['description'],
            'thumbnailUrl' => array('https://i.ytimg.com/vi/' . $film['id'] . '/maxresdefault.jpg'),
            'uploadDate' => (string) $film['uploaded'],
            'duration' => 'PT' . (int) $film['seconds'] . 'S',
            'embedUrl' => 'https://www.youtube-nocookie.com/embed/' . $film['id'],
            'creator' => array('@type' => 'Organization', 'name' => (string) $film['by']),
        );
    }

    /**
     * The robots on the price guide, named with their maker and the maker's own page.
     * No offer or price is marked up: robbottx.com sells nothing.
     *
     * @param array<string, mixed> $market
     * @return array<string, mixed>
     */
    private static function priceList(array $market, string $canonical): array
    {
        $items = array();
        $position = 1;
        foreach ((array) ($market['robots'] ?? array()) as $robot) {
            if (! is_array($robot)) {
                continue;
            }
            $thing = array(
                '@type' => 'Thing',
                '@id' => $canonical . '#' . $robot['id'],
                'additionalType' => 'https://schema.org/Product',
                'name' => (string) $robot['name'],
                'brand' => array('@type' => 'Brand', 'name' => (string) $robot['maker']),
            );
            if ((string) ($robot['maker_url'] ?? '') !== '') {
                $thing['url'] = (string) $robot['maker_url'];
            }
            $items[] = array('@type' => 'ListItem', 'position' => $position++, 'item' => $thing);
        }

        return array(
            '@type' => 'ItemList',
            'name' => 'Humanoid robots by purpose',
            'numberOfItems' => count($items),
            'itemListElement' => $items,
        );
    }

    /**
     * @param array<string, mixed> $market
     * @return array<string, mixed>
     */
    private static function faq(array $market, string $canonical): array
    {
        $questions = array();
        foreach ((array) ($market['faq'] ?? array()) as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $questions[] = array(
                '@type' => 'Question',
                'name' => (string) $entry['q'],
                'acceptedAnswer' => array('@type' => 'Answer', 'text' => (string) $entry['a']),
            );
        }

        return array(
            '@type' => 'FAQPage',
            '@id' => $canonical . '#faq',
            'url' => $canonical,
            'inLanguage' => 'en',
            'isPartOf' => array('@id' => home_url('/') . '#website'),
            'mainEntity' => $questions,
        );
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function elin(array $data): array
    {
        $summary = (array) ($data['summary'] ?? array());

        return array(
            '@type' => 'Thing',
            '@id' => home_url('/robots/elin/') . '#robot',
            'additionalType' => 'https://schema.org/Product',
            'name' => 'Elin RB-01',
            'description' => 'Original home humanoid robot design by RobbottX. The head is modelled as ' . (int) ($summary['objects'] ?? 0) . ' parts.',
            'url' => home_url('/robots/elin/'),
            'subjectOf' => array('@id' => home_url('/robots/elin/head/') . '#model'),
        );
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function head(array $data): array
    {
        $summary = (array) ($data['summary'] ?? array());
        $glb = (array) ($data['glb']['parts'] ?? array());
        $parts = array();
        foreach ((array) ($data['groups'] ?? array()) as $group) {
            $parts[] = array(
                '@type' => 'CreativeWork',
                '@id' => home_url('/robots/elin/head/') . '#' . $group['anchor'],
                'name' => $group['name'],
                'description' => $group['objects'] . ' objects, ' . $group['mass_g'] . ' g',
            );
        }

        return array(
            '@type' => '3DModel',
            '@id' => home_url('/robots/elin/head/') . '#model',
            'name' => 'Elin RB-01 head, system S01',
            'description' => (int) ($summary['objects'] ?? 0) . ' objects in ' . (int) ($summary['groups'] ?? 0) . ' groups, ' . (int) ($summary['tree_lines'] ?? 0) . ' tree lines, about ' . round(((float) ($summary['mass_g'] ?? 0)) / 1000, 2) . ' kg (our estimate).',
            'creator' => array('@id' => home_url('/') . '#organization'),
            'about' => array('@id' => home_url('/robots/elin/') . '#robot'),
            'encoding' => array(
                '@type' => 'MediaObject',
                'contentUrl' => home_url((string) ($glb['url'] ?? '')),
                'encodingFormat' => 'model/gltf-binary',
                'contentSize' => (string) ($glb['bytes'] ?? ''),
            ),
            'hasPart' => $parts,
        );
    }

    /**
     * @param array<string, mixed> $part
     * @return array<string, mixed>
     */
    private static function part(array $part, string $canonical): array
    {
        $standard = ! empty($part['standard']);
        $node = array(
            '@type' => 'Thing',
            '@id' => $canonical . '#part',
            'additionalType' => 'https://schema.org/Product',
            'name' => (string) ($part['name'] ?? $part['mpn'] ?? ''),
            'description' => (string) ($part['lede'] ?? ''),
            'identifier' => array('@type' => 'PropertyValue', 'propertyID' => $standard ? 'Standard' : 'MPN', 'value' => (string) ($part['mpn'] ?? '')),
            'sameAs' => (string) ($part['source_url'] ?? ''),
            'url' => $canonical,
            'subjectOf' => array('@type' => 'CreativeWork', 'name' => (string) ($part['source_name'] ?? ''), 'url' => (string) ($part['source_url'] ?? '')),
        );
        if ($standard) {
            unset($node['sameAs']);
        }
        if ((string) ($part['pic'] ?? '') !== '') {
            $node['image'] = Catalog::asset('parts/' . $part['pic']);
        }

        return $node;
    }
}
