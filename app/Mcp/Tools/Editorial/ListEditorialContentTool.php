<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Editorial;

use App\Models\Article;
use App\Models\SecurityTip;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('editorial_list_content')]
#[Description('Rechercher et lister les articles et conseils, avec statut, catégories, tags et mots-clés SEO.')]
class ListEditorialContentTool extends Tool
{
    public function handle(Request $request): Response
    {
        $type = $request->get('content_type', 'all');
        $search = trim((string) $request->get('search', ''));
        $status = $request->get('status');
        $limit = min(100, max(1, (int) $request->get('limit', 25)));
        $items = [];

        foreach (['article' => Article::class, 'conseil' => SecurityTip::class] as $contentType => $model) {
            if ($type !== 'all' && $type !== $contentType) {
                continue;
            }

            $query = $model::query();
            if (is_string($status) && $status !== 'all' && $status !== '') {
                $query->where('status', $status);
            }
            if ($search !== '') {
                $query->where(function ($builder) use ($search): void {
                    $builder->where('title', 'like', '%'.$search.'%')
                        ->orWhere('seo_primary_keyword', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%');
                });
            }

            $items = [...$items, ...$query->latest('updated_at')->limit($limit)->get()->map(fn ($item) => [
                'content_type' => $contentType,
                'id' => $item->id,
                'title' => $item->title,
                'slug' => $item->slug,
                'status' => $item->status->value,
                'category' => $item->category,
                'tags' => $item->tags ?? [],
                'seo_title' => $item->seo_title,
                'seo_description' => $item->seo_description,
                'seo_primary_keyword' => $item->seo_primary_keyword,
                'seo_related_keywords' => $item->seo_related_keywords,
                'updated_at' => $item->updated_at?->toIso8601String(),
            ])->all()];
        }

        return Response::json(['count' => count($items), 'items' => array_slice($items, 0, $limit)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'content_type' => $schema->string()->description('Type de contenu à rechercher')->enum(['all', 'article', 'conseil'])->default('all'),
            'search' => $schema->string()->description('Recherche dans le titre, le mot-clé principal et la catégorie')->nullable(),
            'status' => $schema->string()->description('Statut éditorial')->enum(['all', 'draft', 'pending_approval', 'published', 'rejected'])->default('all'),
            'limit' => $schema->integer()->description('Nombre maximal de résultats, entre 1 et 100')->default(25),
        ];
    }
}
