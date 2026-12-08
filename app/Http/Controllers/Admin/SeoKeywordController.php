<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\SecurityTip;
use App\Models\SeoPageTarget;
use App\Models\SeoPageTargetMetric;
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
        $metricHistory = SeoPageTargetMetric::query()
            ->whereIn('seo_page_target_id', $targets->pluck('id'))
            ->orderByDesc('checked_at')
            ->get()
            ->groupBy('seo_page_target_id');

        $pages = collect($this->pageCatalog($locale))
            ->map(function (array $page) use ($targets, $metricHistory, $locale): array {
                $target = $targets->get($page['path']);
                $history = $target === null ? collect() : $metricHistory->get($target->id, collect());

                return [
                    ...$page,
                    'keyword_suggestion' => $this->keywordSuggestion($page['path'], $locale),
                    'primary_keyword' => $target?->primary_keyword ?? '',
                    'related_keywords' => $target?->related_keywords ?? '',
                    'search_intent' => $target?->search_intent ?? 'commercial',
                    'priority' => $target?->priority ?? 'P2',
                    'next_action' => $target?->next_action ?? '',
                    'metrics_source' => $target?->metrics_source ?? '',
                    'average_position' => $target?->average_position,
                    'impressions_last_28d' => $target?->impressions_last_28d,
                    'clicks_last_28d' => $target?->clicks_last_28d,
                    'metrics_checked_at' => $target?->metrics_checked_at?->format('Y-m-d'),
                    'metrics_history' => $history->take(6)->map(fn (SeoPageTargetMetric $metric): array => [
                        'source' => $metric->source,
                        'checked_at' => $metric->checked_at->format('Y-m-d'),
                        'average_position' => $metric->average_position,
                        'impressions_last_28d' => $metric->impressions_last_28d,
                        'clicks_last_28d' => $metric->clicks_last_28d,
                    ])->values()->all(),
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

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'path' => ['required', 'string', 'max:500'],
            'locale' => ['required', 'string', Rule::in(LocaleUrl::supported())],
            'primary_keyword' => ['nullable', 'string', 'max:255'],
            'related_keywords' => ['nullable', 'string', 'max:2000'],
            'search_intent' => ['nullable', Rule::in(['commercial', 'transactional', 'informational', 'navigational'])],
            'priority' => ['nullable', Rule::in(['P1', 'P2', 'P3'])],
            'next_action' => ['nullable', 'string', 'max:2000'],
            'metrics_source' => ['nullable', Rule::in(['google_search_console', 'bing_webmaster_tools'])],
            'average_position' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'impressions_last_28d' => ['nullable', 'integer', 'min:0'],
            'clicks_last_28d' => ['nullable', 'integer', 'min:0'],
            'metrics_checked_at' => ['nullable', 'date'],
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

        $target = SeoPageTarget::query()->updateOrCreate(
            ['path' => $data['path'], 'locale' => $data['locale']],
            collect($data)->except(['path', 'locale'])->all(),
        );

        if (filled($data['metrics_source'] ?? null)
            && filled($data['metrics_checked_at'] ?? null)
            && collect(['average_position', 'impressions_last_28d', 'clicks_last_28d'])
                ->contains(fn (string $field): bool => ($data[$field] ?? null) !== null)) {
            SeoPageTargetMetric::query()->updateOrCreate(
                [
                    'seo_page_target_id' => $target->id,
                    'source' => $data['metrics_source'],
                    'checked_at' => $data['metrics_checked_at'],
                ],
                collect($data)->only(['average_position', 'impressions_last_28d', 'clicks_last_28d'])->all(),
            );
        }

        return to_route('seo-keywords.index', ['locale' => $data['locale']])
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
