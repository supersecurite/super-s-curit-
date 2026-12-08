<?php

namespace App\Seo;

use App\Models\Article;
use App\Models\SecurityTip;
use App\Support\LocaleUrl;

class SitemapEntries
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $pages = config('seo.pages', []);
        $legal = collect(config('seo.legal_pages', []))
            ->map(fn (array $page): array => [
                ...$page,
                'changefreq' => $page['changefreq'] ?? 'yearly',
                'priority' => $page['priority'] ?? 0.3,
                'image' => config('seo.default_og_image'),
                'sources' => ['config/seo.php'],
            ])
            ->all();

        $servicePages = collect(config('seo.services', []))
            ->map(fn (array $service): array => [
                'path' => $service['path'],
                'changefreq' => 'monthly',
                'priority' => 0.9,
                'image' => $service['og_image'] ?? config('seo.default_og_image'),
                'sources' => ['config/seo.php'],
            ])
            ->all();

        $articlePages = Article::query()
            ->published()
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (Article $article): array => [
                'path' => '/actualites/'.$article->slug,
                'changefreq' => 'monthly',
                'priority' => 0.7,
                'image' => $article->image_url ?? config('seo.default_og_image'),
                'sources' => ['database/articles'],
                'lastmod' => $article->updated_at?->toAtomString(),
                'has_english' => filled($article->title_en),
                'has_chinese' => filled($article->title_zh),
            ])
            ->all();

        $securityTipPages = SecurityTip::query()
            ->published()
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (SecurityTip $securityTip): array => [
                'path' => '/conseils-securite/'.$securityTip->slug,
                'changefreq' => 'monthly',
                'priority' => 0.7,
                'image' => $securityTip->image_url ?? config('seo.default_og_image'),
                'sources' => ['database/security_tips'],
                'lastmod' => $securityTip->updated_at?->toAtomString(),
                'has_english' => filled($securityTip->title_en),
                'has_chinese' => filled($securityTip->title_zh),
            ])
            ->all();

        $existingPaths = collect($pages)->pluck('path')->all();

        $merged = $pages;

        foreach ([...$servicePages, ...$legal] as $entry) {
            if (! in_array($entry['path'], $existingPaths, true)) {
                $merged[] = $entry;
                $existingPaths[] = $entry['path'];
            }
        }

        $merged = collect($merged)
            ->reject(fn (array $entry): bool => ! self::isIndexableForLocale($entry['path'], LocaleUrl::defaultLocale()))
            ->values()
            ->all();

        $staticPaths = collect($merged)->pluck('path')->all();
        $localizedStatic = [];

        foreach ($merged as $entry) {
            $localizedStatic[] = $entry;

            foreach (LocaleUrl::supported() as $locale) {
                if (LocaleUrl::isDefault($locale)) {
                    continue;
                }

                $localizedPath = LocaleUrl::localizePath($entry['path'], $locale);

                if (! self::isIndexableForLocale($entry['path'], $locale)) {
                    continue;
                }

                if (in_array($localizedPath, $staticPaths, true)) {
                    continue;
                }

                $localizedStatic[] = [
                    ...$entry,
                    'path' => $localizedPath,
                ];
                $staticPaths[] = $localizedPath;
            }
        }

        foreach ([...$articlePages, ...$securityTipPages] as $entry) {
            if (! in_array($entry['path'], $staticPaths, true)) {
                $localizedStatic[] = $entry;
                $staticPaths[] = $entry['path'];
            }

            foreach (LocaleUrl::supported() as $locale) {
                if (LocaleUrl::isDefault($locale)) {
                    continue;
                }

                if ($locale === 'en' && ! ($entry['has_english'] ?? false)) {
                    continue;
                }

                if ($locale === 'zh' && ! ($entry['has_chinese'] ?? false)) {
                    continue;
                }

                $localizedPath = LocaleUrl::localizePath($entry['path'], $locale);

                if (in_array($localizedPath, $staticPaths, true)) {
                    continue;
                }

                $localizedStatic[] = [
                    ...$entry,
                    'path' => $localizedPath,
                ];
                $staticPaths[] = $localizedPath;
            }
        }

        return $localizedStatic;
    }

    private static function isIndexableForLocale(string $path, string $locale): bool
    {
        $path = LocaleUrl::stripLocalePrefix($path);
        $configKey = LocaleUrl::isDefault($locale) ? 'seo.pages' : "seo_{$locale}.pages";
        $localizedPage = collect(config($configKey, []))->firstWhere('path', $path);
        $defaultPage = collect(config('seo.pages', []))->firstWhere('path', $path);
        $robots = strtolower((string) ($localizedPage['robots'] ?? $defaultPage['robots'] ?? 'index, follow'));

        return ! str_contains($robots, 'noindex');
    }
}
