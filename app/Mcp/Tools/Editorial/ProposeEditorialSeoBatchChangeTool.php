<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Editorial;

use App\Actions\EditorialMcp\ProposeEditorialAction;
use App\Models\Article;
use App\Models\SecurityTip;
use App\Models\SeoPageTarget;
use App\Seo\LocalizedSeo;
use App\Support\LocaleUrl;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('editorial_propose_seo_pages_batch_change')]
#[Description('Proposer des réglages SEO personnalisés pour plusieurs pages dans une seule action, à approuver par un administrateur.')]
class ProposeEditorialSeoBatchChangeTool extends Tool
{
    private const FIELDS = ['seo_title', 'seo_description', 'primary_keyword', 'related_keywords', 'search_intent', 'priority', 'next_action'];

    public function handle(Request $request): Response
    {
        $reasoning = trim((string) $request->get('reasoning', ''));
        $rawPages = $request->get('pages_json');
        if ($reasoning === '' || ! is_string($rawPages) || trim($rawPages) === '') {
            return Response::error('Fournis reasoning et pages_json.');
        }

        try {
            $inputPages = json_decode($rawPages, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return Response::error('pages_json doit contenir un tableau JSON valide.');
        }
        if (! is_array($inputPages) || ! array_is_list($inputPages) || count($inputPages) < 1 || count($inputPages) > 300) {
            return Response::error('pages_json doit contenir entre 1 et 300 pages.');
        }

        $pages = [];
        $snapshots = [];
        $seen = [];
        foreach ($inputPages as $index => $input) {
            if (! is_array($input) || ! is_string($input['path'] ?? null) || ! is_string($input['locale'] ?? null)) {
                return Response::error('Chaque entrée doit avoir path et locale sous forme de texte.');
            }
            $locale = $input['locale'];
            $path = LocaleUrl::stripLocalePrefix('/'.ltrim(trim($input['path']), '/'));
            if (! LocaleUrl::isSupported($locale) || ! $this->pageExists($path, $locale)) {
                return Response::error("Page inconnue ou langue non prise en charge à l’entrée ".($index + 1).'.');
            }
            $identity = $locale.'|'.$path;
            if (isset($seen[$identity])) {
                return Response::error("La page {$path} ({$locale}) apparaît plusieurs fois.");
            }
            $seen[$identity] = true;

            $fields = [];
            foreach (self::FIELDS as $field) {
                if (array_key_exists($field, $input)) {
                    $fields[$field] = $input[$field];
                }
            }
            if ($fields === []) {
                return Response::error("Aucun réglage SEO fourni pour {$path} ({$locale}).");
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
                return Response::error("{$path} ({$locale}) : ".$validator->errors()->first());
            }

            $pages[] = ['path' => $path, 'locale' => $locale, ...$validator->validated()];
            $target = SeoPageTarget::query()->where('path', $path)->where('locale', $locale)->first();
            $snapshots[$identity] = $target?->toArray();
        }

        $proposal = app(ProposeEditorialAction::class)->handle(
            toolName: 'editorial_propose_seo_pages_batch_change',
            actionType: 'update_batch',
            entityType: 'seo_pages_batch',
            summary: 'Mise à jour SEO groupée de '.count($pages).' page(s)',
            reasoning: $reasoning,
            parameters: ['pages' => $pages],
            previousState: $snapshots,
        );

        return Response::json([
            'status' => 'pending_approval',
            'proposal_id' => $proposal->id,
            'summary' => $proposal->summary,
            'pages_count' => count($pages),
            'message' => 'Les réglages individuels sont enregistrés comme une proposition groupée et attendent une validation humaine.',
        ]);
    }

    private function pageExists(string $path, string $locale): bool
    {
        $oldLocale = App::getLocale();
        App::setLocale($locale);
        try {
            if (collect([...LocalizedSeo::pages(), ...LocalizedSeo::services(), ...LocalizedSeo::legalPages()])
                ->filter(fn (array $page) => ! str_starts_with((string) ($page['robots'] ?? ''), 'noindex'))
                ->contains('path', $path)) {
                return true;
            }
        } finally {
            App::setLocale($oldLocale);
        }

        if (preg_match('#^/actualites/([a-z0-9-]+)$#', $path, $matches) === 1) {
            return Article::query()->published()->where('slug', $matches[1])->exists();
        }
        if (preg_match('#^/conseils-securite/([a-z0-9-]+)$#', $path, $matches) === 1) {
            return SecurityTip::query()->published()->where('slug', $matches[1])->exists();
        }

        return false;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reasoning' => $schema->string()->description('Justification SEO de l’ensemble des modifications proposées')->required(),
            'pages_json' => $schema->string()->description('Tableau JSON de 1 à 300 objets. Chaque objet contient path, locale et ses champs SEO personnalisés : seo_title, seo_description, primary_keyword, related_keywords, search_intent, priority, next_action.')->required(),
        ];
    }
}
