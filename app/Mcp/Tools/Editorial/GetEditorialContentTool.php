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

#[Name('editorial_get_content')]
#[Description('Lire la fiche complète d’un article ou conseil par son slug, y compris texte et SEO.')]
class GetEditorialContentTool extends Tool
{
    public function handle(Request $request): Response
    {
        $type = $request->get('content_type');
        $slug = trim((string) $request->get('slug'));
        $model = match ($type) {
            'article' => Article::class,
            'conseil' => SecurityTip::class,
            default => null,
        };
        if ($model === null || $slug === '') {
            return Response::error('Indique content_type (article ou conseil) et slug.');
        }

        $item = $model::query()->where('slug', $slug)->first();
        if ($item === null) {
            return Response::error('Aucun contenu trouvé pour ce slug.');
        }

        return Response::json([
            'content_type' => $type,
            'id' => $item->id,
            'title' => $item->title,
            'title_en' => $item->title_en,
            'title_zh' => $item->title_zh,
            'slug' => $item->slug,
            'status' => $item->status->value,
            'excerpt' => $item->excerpt,
            'excerpt_en' => $item->excerpt_en,
            'excerpt_zh' => $item->excerpt_zh,
            'content' => $item->content,
            'content_en' => $item->content_en,
            'content_zh' => $item->content_zh,
            'category' => $item->category,
            'tags' => $item->tags ?? [],
            'seo_title' => $item->seo_title,
            'seo_description' => $item->seo_description,
            'seo_primary_keyword' => $item->seo_primary_keyword,
            'seo_related_keywords' => $item->seo_related_keywords,
            'published_at' => $item->published_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'content_type' => $schema->string()->description('Type du contenu')->enum(['article', 'conseil'])->required(),
            'slug' => $schema->string()->description('Slug exact de l’article ou du conseil')->required(),
        ];
    }
}
