<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Editorial;

use App\Models\Article;
use App\Models\SecurityTip;
use App\Models\SeoPageTarget;
use App\Seo\LocalizedSeo;
use App\Support\LocaleUrl;
use App\Support\LocalizedCmsContent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\App;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('editorial_list_seo_pages')]
#[Description('Lister les pages publiques et leurs objectifs SEO par langue, y compris les mots-clés définis.')]
class ListEditorialSeoPagesTool extends Tool
{
    public function handle(Request $request): Response
    {
        $locale = (string) $request->get('locale', LocaleUrl::defaultLocale());
        if (! LocaleUrl::isSupported($locale)) {
            return Response::error('Langue non prise en charge.');
        }

        $oldLocale = App::getLocale();
        App::setLocale($locale);
        try {
            $catalog = collect([...LocalizedSeo::pages(), ...LocalizedSeo::services(), ...LocalizedSeo::legalPages()])
                ->filter(fn (array $page) => ! str_starts_with((string) ($page['robots'] ?? ''), 'noindex'))
                ->unique('path')
                ->map(fn (array $page) => [
                    'path' => $page['path'],
                    'title' => $page['meta_title'] ?? $page['title'] ?? $page['path'],
                    'type' => 'page',
                ]);
            $catalog = $catalog->concat(Article::query()->published()->get()->map(fn (Article $item) => [
                'path' => '/actualites/'.$item->slug,
                'title' => LocalizedCmsContent::for($item, $locale)['title'],
                'type' => 'article',
            ]));
            $catalog = $catalog->concat(SecurityTip::query()->published()->get()->map(fn (SecurityTip $item) => [
                'path' => '/conseils-securite/'.$item->slug,
                'title' => LocalizedCmsContent::for($item, $locale)['title'],
                'type' => 'conseil',
            ]));
            $targets = SeoPageTarget::query()->where('locale', $locale)->get()->keyBy('path');
            $pages = $catalog->unique('path')->values()->map(function (array $page) use ($targets, $locale): array {
                $target = $targets->get($page['path']);
                return [
                    ...$page,
                    'url' => LocaleUrl::absolute($page['path'], $locale),
                    'seo_title' => $target?->seo_title,
                    'seo_description' => $target?->seo_description,
                    'primary_keyword' => $target?->primary_keyword,
                    'related_keywords' => $target?->related_keywords,
                    'search_intent' => $target?->search_intent,
                    'priority' => $target?->priority,
                    'next_action' => $target?->next_action,
                ];
            });

            return Response::json(['locale' => $locale, 'count' => $pages->count(), 'pages' => $pages]);
        } finally {
            App::setLocale($oldLocale);
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return ['locale' => $schema->string()->description('Code de langue du site')->enum(LocaleUrl::supported())->default(LocaleUrl::defaultLocale())];
    }
}
