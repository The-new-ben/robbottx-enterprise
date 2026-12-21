<?php

declare(strict_types=1);

namespace RobbottX\Core\Catalog;

if (! class_exists('WP_Sitemaps_Provider')) {
    return;
}

/**
 * Lists the catalog pages in the WordPress sitemap.
 */
final class SitemapProvider extends \WP_Sitemaps_Provider
{
    public function __construct()
    {
        $this->name = 'catalog';
        $this->object_type = 'catalog';
    }

    /**
     * @return list<array<string, string>>
     */
    public function get_url_list($page_num, $object_subtype = ''): array
    {
        if ((int) $page_num !== 1) {
            return array();
        }

        $list = array();
        foreach (Catalog::publicPaths() as $path) {
            $list[] = array(
                'loc' => home_url($path),
                'lastmod' => Catalog::lastModified($path) . 'T00:00:00+00:00',
            );
        }

        return $list;
    }

    public function get_max_num_pages($object_subtype = ''): int
    {
        return 1;
    }
}
