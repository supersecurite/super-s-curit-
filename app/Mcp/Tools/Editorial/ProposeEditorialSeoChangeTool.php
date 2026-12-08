<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Editorial;

use App\Actions\EditorialMcp\ProposeEditorialAction;
use App\Models\Article;
use App\Models\EditorialAiAction;
use App\Models\SecurityTip;
use App\Models\SeoPageTarget;
use App\Seo\LocalizedSeo;
use App\Support\LocaleUrl;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('editorial_propose_seo_page_change')]
#[Description('Proposer la modification des métadonnées et du ciblage SEO d’une page. Toute modification attend la validation d’un administrateur.')]
class ProposeEditorialSeoChangeTool extends Tool
{
    private const FIELDS = ['seo_title', 'seo_description', 'primary_keyword', 'related_keywords', 'search_intent', 'priority', 'next_action'];

    public function handle(Request $request): Response
    {
        $path = LocaleUrl::stripLocalePrefix('/'.ltrim(trim((string) $request->get('path')), '/'));
        $locale = (string) $request->get('locale', LocaleUrl::defaultLocale());
        $reasoning = trim((string) $request->get('reasoning', ''));
        if (! LocaleUrl::isSupported($locale) || $reasoning === '') {
            return Response::error('Langue valide et justification reasoning obligatoires.');
        }

        $oldLocale = App::getLocale();
        App::setLocale($locale);
        try {
            $paths = collect([...LocalizedSeo::pages(), ...LocalizedSeo::services(), ...LocalizedSeo::legalPages()])
                ->filter(fn (array $page) => ! str_starts_with((string) ($page['robots'] ?? ''), 'noindex'))
                ->pluck('path');
            $isDynamic = preg_match('#^/actualites/([a-z0-9-]+)$#', $path, $matches) === 1
                ? Article::query()->published()->where('slug', $matches[1])->exists()
                : false;
            if (! $paths->contains($path) && ! $isDynamic) {
                $isDynamic = preg_match('#^/conseils-securite/([a-z0-9-]+)$#', $path, $matches) === 1
                    && SecurityTip::query()->published()->where('slug', $matches[1])->exists();
            }
        } finally {
            App::setLocale($oldLocale);
        }
        if (! $paths->contains($path) && ! $isDynamic) {
            return Response::error('Ce chemin ne correspond pas à une page SEO connue du site.');
        }

        $fields = [];
        foreach (self::FIELDS as $field) {
            $value = $request->get($field);
            if ($value !== null) {
                $fields[$field] = $value;
            }
        }
        if ($fields === []) {
            return Response::error('Ajoute au moins un réglage SEO à proposer.');
        }
        $validator = Validator::make($fields, [
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'primary_keyword' => ['nullable', 'string', 'max:255'],
            'related_keywords' => ['nullable', 'string', 'max:2000'],
            'search_intent' => ['nullable', 'in:commercial,transactional,informational,navigational'],
            'priority' => ['nullable', 'in:P1,P2,P3'],
            'next_action' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }
        $target = SeoPageTarget::query()->where('path', $path)->where('locale', $locale)->first();
        $parameters = ['path' => $path, 'locale' => $locale, ...$validator->validated()];
        $proposal = app(ProposeEditorialAction::class)->handle(
            toolName: 'editorial_propose_seo_page_change',
            actionType: 'update',
            entityType: 'seo_page',
            summary: "Mise à jour SEO de {$path} ({$locale})",
            reasoning: $reasoning,
            parameters: $parameters,
            existing: $target,
        );

        return Response::json([
            'status' => 'pending_approval', 'proposal_id' => $proposal->id,
            'summary' => $proposal->summary,
            'message' => 'Proposition SEO enregistrée et en attente de validation humaine.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'path' => $schema->string()->description('Chemin de page sans domaine, par exemple /entreprise')->required(),
            'locale' => $schema->string()->description('Langue ciblée')->enum(LocaleUrl::supported())->default(LocaleUrl::defaultLocale()),
            'reasoning' => $schema->string()->description('Justification de cette amélioration SEO')->required(),
            'seo_title' => $schema->string()->description('Titre SEO personnalisé')->nullable(),
            'seo_description' => $schema->string()->description('Méta-description personnalisée')->nullable(),
            'primary_keyword' => $schema->string()->description('Mot-clé principal de la page')->nullable(),
            'related_keywords' => $schema->string()->description('Variantes et requêtes secondaires')->nullable(),
            'search_intent' => $schema->string()->enum(['commercial', 'transactional', 'informational', 'navigational'])->nullable(),
            'priority' => $schema->string()->enum(['P1', 'P2', 'P3'])->nullable(),
            'next_action' => $schema->string()->description('Prochaine action éditoriale ou technique')->nullable(),
        ];
    }
}
