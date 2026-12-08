<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Editorial;

use App\Actions\EditorialMcp\ProposeEditorialAction;
use App\Models\Article;
use App\Models\SecurityTip;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('editorial_propose_content_change')]
#[Description('Proposer une création ou modification d’article ou de conseil. Chaque proposition est soumise à validation humaine et ne publie jamais directement.')]
class ProposeEditorialContentChangeTool extends Tool
{
    private const FIELDS = [
        'title', 'title_en', 'title_zh', 'excerpt', 'excerpt_en', 'excerpt_zh',
        'content', 'content_en', 'content_zh', 'category', 'tags', 'seo_title',
        'seo_description', 'seo_primary_keyword', 'seo_related_keywords',
    ];

    public function handle(Request $request): Response
    {
        $type = (string) $request->get('content_type');
        $actionType = (string) $request->get('action');
        $slug = trim((string) $request->get('slug', ''));
        $reasoning = trim((string) $request->get('reasoning', ''));
        $model = match ($type) {'article' => Article::class, 'conseil' => SecurityTip::class, default => null};
        if ($model === null || ! in_array($actionType, ['create', 'update'], true)) {
            return Response::error('Indique content_type article/conseil et action create/update.');
        }
        if ($reasoning === '') {
            return Response::error('Le champ reasoning est requis pour justifier la proposition.');
        }
        if ($actionType === 'update' && $slug === '') {
            return Response::error('Le slug existant est obligatoire pour une modification.');
        }

        $existing = $actionType === 'update' ? $model::query()->where('slug', $slug)->first() : null;
        if ($actionType === 'update' && $existing === null) {
            return Response::error('Aucun contenu trouvé pour ce slug.');
        }
        $fields = [];
        foreach (self::FIELDS as $field) {
            $value = $request->get($field);
            if ($value !== null) {
                $fields[$field] = $value;
            }
        }
        if ($fields === []) {
            return Response::error('Ajoute au moins un champ à la proposition.');
        }

        $rules = [
            'title' => [$actionType === 'create' ? 'required' : 'sometimes', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'], 'title_zh' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'], 'excerpt_en' => ['nullable', 'string', 'max:1000'], 'excerpt_zh' => ['nullable', 'string', 'max:1000'],
            'content' => [$actionType === 'create' ? 'required' : 'sometimes', 'string'],
            'content_en' => ['nullable', 'string'], 'content_zh' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:255'], 'tags' => ['nullable', 'array'], 'tags.*' => ['string', 'max:50'],
            'seo_title' => ['nullable', 'string', 'max:255'], 'seo_description' => ['nullable', 'string', 'max:1000'],
            'seo_primary_keyword' => ['nullable', 'string', 'max:255'], 'seo_related_keywords' => ['nullable', 'string', 'max:5000'],
        ];
        $validator = Validator::make($fields, $rules);
        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }
        $fields = $validator->validated();
        $label = $type === 'article' ? 'article' : 'conseil';
        $summary = $actionType === 'create'
            ? "Création d’un {$label} : ".($fields['title'] ?? '')
            : "Modification du {$label} « {$existing->title} »";

        $proposal = app(ProposeEditorialAction::class)->handle(
            toolName: 'editorial_propose_content_change',
            actionType: $actionType,
            entityType: $type,
            summary: $summary,
            reasoning: $reasoning,
            parameters: $fields,
            existing: $existing,
        );

        return Response::json([
            'status' => 'pending_approval', 'proposal_id' => $proposal->id,
            'summary' => $proposal->summary,
            'message' => 'Proposition enregistrée. Un administrateur doit l’approuver dans le back-office. Le contenu ne sera pas publié automatiquement.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'content_type' => $schema->string()->description('Type de contenu')->enum(['article', 'conseil'])->required(),
            'action' => $schema->string()->description('Créer ou modifier un contenu')->enum(['create', 'update'])->required(),
            'reasoning' => $schema->string()->description('Pourquoi cette modification est utile, avec son intention éditoriale/SEO')->required(),
            'slug' => $schema->string()->description('Slug existant, requis pour action=update')->nullable(),
            'title' => $schema->string()->description('Titre français, requis à la création')->nullable(),
            'title_en' => $schema->string()->description('Titre anglais')->nullable(),
            'title_zh' => $schema->string()->description('Titre chinois')->nullable(),
            'excerpt' => $schema->string()->description('Résumé français')->nullable(),
            'excerpt_en' => $schema->string()->description('Résumé anglais')->nullable(),
            'excerpt_zh' => $schema->string()->description('Résumé chinois')->nullable(),
            'content' => $schema->string()->description('Corps français, requis à la création')->nullable(),
            'content_en' => $schema->string()->description('Corps anglais')->nullable(),
            'content_zh' => $schema->string()->description('Corps chinois')->nullable(),
            'category' => $schema->string()->description('Catégorie')->nullable(),
            'tags' => $schema->array()->description('Tags de classement')->items($schema->string())->nullable(),
            'seo_title' => $schema->string()->description('Titre SEO')->nullable(),
            'seo_description' => $schema->string()->description('Méta-description')->nullable(),
            'seo_primary_keyword' => $schema->string()->description('Mot-clé principal ciblé')->nullable(),
            'seo_related_keywords' => $schema->string()->description('Variantes et requêtes secondaires')->nullable(),
        ];
    }
}
