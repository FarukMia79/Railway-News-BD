<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Division;
use App\Models\News;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $baseUrl = rtrim(url('/'), '/');
        $urls = [];

        // Homepage
        $urls[] = [
            'loc' => $baseUrl . '/',
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'hourly',
            'priority' => '1.0',
        ];

        // Categories
        Category::query()
            ->select(['id', 'slug', 'updated_at'])
            ->orderBy('id')
            ->get()
            ->each(function (Category $category) use (&$urls, $baseUrl) {
                $segment = rawurlencode($category->slug ?: (string) $category->id);
                $urls[] = [
                    'loc' => "{$baseUrl}/category/{$segment}",
                    'lastmod' => optional($category->updated_at)->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.8',
                ];
            });

        // Divisions
        Division::query()
            ->select(['id', 'slug', 'updated_at'])
            ->orderBy('id')
            ->get()
            ->each(function (Division $division) use (&$urls, $baseUrl) {
                $segment = rawurlencode($division->slug ?: (string) $division->id);
                $urls[] = [
                    'loc' => "{$baseUrl}/division/{$segment}",
                    'lastmod' => optional($division->updated_at)->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.7',
                ];
            });

        // Published news articles
        News::query()
            ->where('status', 'published')
            ->select(['id', 'slug', 'updated_at'])
            ->latest('id')
            ->chunk(500, function ($items) use (&$urls, $baseUrl) {
                foreach ($items as $news) {
                    $segment = rawurlencode($news->slug ?: (string) $news->id);
                    $urls[] = [
                        'loc' => "{$baseUrl}/news/{$segment}",
                        'lastmod' => optional($news->updated_at)->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.9',
                    ];
                }
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $url) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($url['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8') . "</loc>\n";
            if (!empty($url['lastmod'])) {
                $xml .= '    <lastmod>' . htmlspecialchars($url['lastmod'], ENT_XML1 | ENT_COMPAT, 'UTF-8') . "</lastmod>\n";
            }
            $xml .= '    <changefreq>' . $url['changefreq'] . "</changefreq>\n";
            $xml .= '    <priority>' . $url['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
