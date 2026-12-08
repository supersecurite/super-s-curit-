<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\SecurityTip;
use App\Models\SeoPageTarget;
use App\Support\LocaleUrl;
use App\Support\LocalizedCmsContent;
use App\Seo\LocalizedSeo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SeoKeywordController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $locale = $request->string('locale', LocaleUrl::defaultLocale())->toString();
        abort_unless(LocaleUrl::isSupported($locale), 404);

        $targets = SeoPageTarget::query()
            ->where('locale', $locale)
            ->get()
            ->keyBy('path');
        $pages = collect($this->pageCatalog($locale))
            ->map(function (array $page) use ($targets, $locale): array {
                $target = $targets->get($page['path']);

                return [
                    ...$page,
                    'seo_title' => $target?->seo_title ?? '',
                    'seo_description' => $target?->seo_description ?? '',
                    'keyword_suggestion' => $this->keywordSuggestion($page['path'], $locale),
                    'primary_keyword' => $target?->primary_keyword ?? '',
                    'related_keywords' => $target?->related_keywords ?? '',
                    'search_intent' => $target?->search_intent ?? 'commercial',
                    'priority' => $target?->priority ?? 'P2',
                    'next_action' => $target?->next_action ?? '',
                ];
            })
            ->sortBy('path')
            ->values()
            ->all();

        return Inertia::render('seo-keywords/index', [
            'pages' => $pages,
            'locale' => $locale,
            'locales' => LocaleUrl::supported(),
        ]);
    }

    public function edit(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $locale = $request->string('locale', LocaleUrl::defaultLocale())->toString();
        $path = $request->string('path')->toString();
        abort_unless(LocaleUrl::isSupported($locale), 404);

        $page = collect($this->pageCatalog($locale))->firstWhere('path', $path);
        abort_if($page === null, 404);
        $target = SeoPageTarget::query()->where('locale', $locale)->where('path', $path)->first();

        return Inertia::render('seo-keywords/edit', [
            'locale' => $locale,
            'locales' => LocaleUrl::supported(),
            'page' => [
                ...$page,
                'url' => LocaleUrl::absolute($path, $locale),
                'seo_title' => $target?->seo_title ?? '',
                'seo_description' => $target?->seo_description ?? '',
                'keyword_suggestion' => $this->keywordSuggestion($path, $locale),
                'primary_keyword' => $target?->primary_keyword ?? '',
                'related_keywords' => $target?->related_keywords ?? '',
                'search_intent' => $target?->search_intent ?? 'commercial',
                'priority' => $target?->priority ?? 'P2',
                'next_action' => $target?->next_action ?? '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'path' => ['required', 'string', 'max:500'],
            'locale' => ['required', 'string', Rule::in(LocaleUrl::supported())],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'primary_keyword' => ['nullable', 'string', 'max:255'],
            'related_keywords' => ['nullable', 'string', 'max:2000'],
            'search_intent' => ['nullable', Rule::in(['commercial', 'transactional', 'informational', 'navigational'])],
            'priority' => ['nullable', Rule::in(['P1', 'P2', 'P3'])],
            'next_action' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_unless(collect($this->pageCatalog($data['locale']))->contains('path', $data['path']), 404);

        if (filled($data['primary_keyword'] ?? null)) {
            $keyword = Str::lower(trim($data['primary_keyword']));
            $duplicate = SeoPageTarget::query()
                ->where('locale', $data['locale'])
                ->where('path', '!=', $data['path'])
                ->get(['path', 'primary_keyword'])
                ->first(fn (SeoPageTarget $target): bool => Str::lower(trim((string) $target->primary_keyword)) === $keyword)
                ?->path;

            if ($duplicate !== null) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'primary_keyword' => 'Ce mot-clé principal est déjà attribué à '.$duplicate.'. Choisis une page cible unique pour éviter la cannibalisation.',
                ]);
            }
        }

        SeoPageTarget::query()->updateOrCreate(
            ['path' => $data['path'], 'locale' => $data['locale']],
            collect($data)->except(['path', 'locale'])->all(),
        );

        return to_route('seo-keywords.edit', ['locale' => $data['locale'], 'path' => $data['path']])
            ->with('success', 'Le suivi SEO de cette page a été enregistré.');
    }

    /** @return list<array{path: string, title: string, description: string, type: string}> */
    private function pageCatalog(string $locale): array
    {
        $originalLocale = App::getLocale();
        App::setLocale($locale);

        try {
            $staticPages = collect([
                ...LocalizedSeo::pages(),
                ...LocalizedSeo::services(),
                ...LocalizedSeo::legalPages(),
            ])
                ->filter(fn (array $page): bool => ! str_starts_with((string) ($page['robots'] ?? ''), 'noindex'))
                ->unique('path')
                ->map(fn (array $page): array => [
                    'path' => $page['path'],
                    'title' => $page['meta_title'] ?? $page['title'] ?? $page['path'],
                    'description' => $page['meta_description'] ?? $page['description'] ?? '',
                    'type' => 'Page du site',
                ]);

            $articles = Article::query()->published()->get()->map(function (Article $article) use ($locale): array {
                $localized = LocalizedCmsContent::for($article, $locale);

                return [
                    'path' => '/actualites/'.$article->slug,
                    'title' => $localized['title'],
                    'description' => $localized['excerpt'] ?? '',
                    'type' => 'Actualité',
                    'editor_url' => route('articles.edit', $article),
                ];
            });

            $tips = SecurityTip::query()->published()->get()->map(function (SecurityTip $tip) use ($locale): array {
                $localized = LocalizedCmsContent::for($tip, $locale);

                return [
                    'path' => '/conseils-securite/'.$tip->slug,
                    'title' => $localized['title'],
                    'description' => $localized['excerpt'] ?? '',
                    'type' => 'Conseil',
                    'editor_url' => route('conseils.edit', $tip),
                ];
            });

            return $staticPages->concat($articles)->concat($tips)
                ->map(fn (array $page): array => [
                    ...$page,
                    'url' => LocaleUrl::absolute($page['path'], $locale),
                ])
                ->values()
                ->all();
        } finally {
            App::setLocale($originalLocale);
        }
    }

    private function keywordSuggestion(string $path, string $locale): ?string
    {
        if ($locale !== 'fr') {
            return null;
        }

        return match ($path) {
            '/' => 'société de sécurité à Conakry',
            '/entreprise' => 'gardiennage d’entreprise à Conakry',
            '/residence' => 'gardiennage de résidence à Conakry',
            '/chantiers' => 'sécurité de chantier BTP à Conakry',
            '/zones-minieres' => 'sécurité de site minier en Guinée',
            '/contact' => 'devis société de sécurité à Conakry',
            '/a-propos' => 'entreprise de sécurité privée en Guinée',
            '/actualites' => 'actualité sécurité privée en Guinée',
            '/conseils-securite' => 'conseils sécurité en Guinée',
            '/carrieres' => 'emploi agent de sécurité à Conakry',
            '/galerie' => 'sécurité privée en Guinée',
            default => null,
        };
    }
}
