<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Editorial;

use App\Models\Article;
use App\Models\SecurityTip;
use App\Models\SeoPageTarget;
use App\Seo\LocalizedSeo;
use App\Seo\SeoPageRegistry;
use App\Support\LocaleUrl;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\App;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('editorial_get_seo_page')]
#[Description('Consulter les métadonnées SEO et le ciblage enregistré pour une page et une langue.')]
class GetEditorialSeoPageTool extends Tool
{
    public function handle(Request $request): Response
    {
        $path = '/'.ltrim(trim((string) $request->get('path')), '/');
        $locale = (string) $request->get('locale', LocaleUrl::defaultLocale());
        if (! LocaleUrl::isSupported($locale)) {
            return Response::error('Langue non prise en charge.');
        }
        $path = LocaleUrl::stripLocalePrefix($path);
        $oldLocale = App::getLocale();
        App::setLocale($locale);
        try {
            $known = collect([...LocalizedSeo::pages(), ...LocalizedSeo::services(), ...LocalizedSeo::legalPages()])
                ->filter(fn (array $page) => ! str_starts_with((string) ($page['robots'] ?? ''), 'noindex'))
                ->contains('path', $path);
        } finally {
            App::setLocale($oldLocale);
        }
        $known = $known
            || (preg_match('#^/actualites/([a-z0-9-]+)$#', $path, $matches) === 1 && Article::query()->published()->where('slug', $matches[1])->exists())
            || (preg_match('#^/conseils-securite/([a-z0-9-]+)$#', $path, $matches) === 1 && SecurityTip::query()->published()->where('slug', $matches[1])->exists());
        if (! $known) {
            return Response::error('Page inconnue ou non publiée.');
        }
        $target = SeoPageTarget::query()->where('path', $path)->where('locale', $locale)->first();
        $oldLocale = App::getLocale();
        App::setLocale($locale);
        try {
            $meta = app(SeoPageRegistry::class)->metaForPath($path);
        } finally {
            App::setLocale($oldLocale);
        }

        return Response::json([
            'path' => $path,
            'locale' => $locale,
            'title' => $meta['title'],
            'description' => $meta['description'],
            'seo_title' => $target?->seo_title,
            'seo_description' => $target?->seo_description,
            'primary_keyword' => $target?->primary_keyword,
            'related_keywords' => $target?->related_keywords,
            'search_intent' => $target?->search_intent,
            'priority' => $target?->priority,
            'next_action' => $target?->next_action,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'path' => $schema->string()->description('Chemin de page, par exemple /entreprise')->required(),
            'locale' => $schema->string()->description('Langue du contenu')->enum(LocaleUrl::supported())->default(LocaleUrl::defaultLocale()),
        ];
    }
}
