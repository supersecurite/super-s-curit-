<?php

namespace App\Actions\EditorialMcp;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\EditorialAiAction;
use App\Models\SecurityTip;
use App\Models\SeoPageTarget;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplyEditorialAction
{
    public function handle(EditorialAiAction $action, User $reviewer): EditorialAiAction
    {
        if (! $action->canBeReviewed()) {
            throw ValidationException::withMessages(['action' => 'Cette proposition a déjà été traitée.']);
        }

        return DB::transaction(function () use ($action, $reviewer): EditorialAiAction {
            $result = match ($action->entity_type) {
                'article' => $this->applyContent(Article::class, $action),
                'conseil' => $this->applyContent(SecurityTip::class, $action),
                'seo_page' => $this->applySeoPage($action),
                'seo_pages_batch' => $this->applySeoPagesBatch($action),
                default => throw ValidationException::withMessages(['action' => 'Type de proposition inconnu.']),
            };

            $action->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'previous_state' => $result['previous_state'] ?? $action->previous_state,
                'result_payload' => $result,
                'entity_id' => $result['created_id'] ?? $result['updated_id'] ?? $result['seo_page_target_id'] ?? $action->entity_id,
            ]);

            return $action->refresh();
        });
    }

    /** @param class-string<Article|SecurityTip> $modelClass @return array<string, mixed> */
    private function applyContent(string $modelClass, EditorialAiAction $action): array
    {
        $fields = $action->parameters;
        if ($action->action_type === 'create') {
            $fields['created_by_id'] = $action->user_id;
            $fields['status'] = ArticleStatus::Draft;
            $model = $modelClass::query()->create($fields);

            return ['created_id' => $model->id, 'slug' => $model->slug];
        }

        $model = $modelClass::query()->findOrFail($action->entity_id);
        $previous = $action->previous_state ?? [];
        if (isset($previous['updated_at']) && $model->updated_at?->toISOString() !== $previous['updated_at']) {
            throw ValidationException::withMessages(['action' => 'Le contenu a changé depuis la proposition. Relis-le avant de la soumettre à nouveau.']);
        }
        $before = $model->toArray();
        $model->fill($fields)->save();

        return ['updated_id' => $model->id, 'slug' => $model->slug, 'previous_state' => $before];
    }

    /** @return array<string, mixed> */
    private function applySeoPage(EditorialAiAction $action): array
    {
        $params = $action->parameters;
        $target = SeoPageTarget::query()->firstOrNew([
            'path' => $params['path'],
            'locale' => $params['locale'],
        ]);
        $before = $target->exists ? $target->toArray() : null;
        if ($action->previous_state === null && $target->exists) {
            throw ValidationException::withMessages(['action' => 'Une autre proposition a créé ce réglage SEO depuis la soumission. Relis les valeurs actuelles.']);
        }
        if ($action->previous_state !== null && (! $target->exists || $target->updated_at?->toISOString() !== ($action->previous_state['updated_at'] ?? null))) {
            throw ValidationException::withMessages(['action' => 'Le réglage SEO a changé depuis la proposition. Relis-le avant de la soumettre à nouveau.']);
        }

        if (filled($params['primary_keyword'] ?? null)) {
            $duplicate = SeoPageTarget::query()
                ->where('locale', $params['locale'])
                ->where('path', '!=', $params['path'])
                ->whereRaw('LOWER(primary_keyword) = ?', [mb_strtolower(trim($params['primary_keyword']))])
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['action' => 'Ce mot-clé principal est déjà ciblé par une autre page de cette langue.']);
            }
        }

        $target->fill(collect($params)->except(['path', 'locale'])->all())->save();

        return ['seo_page_target_id' => $target->id, 'path' => $target->path, 'previous_state' => $before];
    }

    /** @return array<string, mixed> */
    private function applySeoPagesBatch(EditorialAiAction $action): array
    {
        $pages = $action->parameters['pages'] ?? [];
        $snapshots = $action->previous_state ?? [];
        $identities = [];

        foreach ($pages as $page) {
            $identity = $page['locale'].'|'.$page['path'];
            $identities[$identity] = true;
            $target = SeoPageTarget::query()->where('path', $page['path'])->where('locale', $page['locale'])->first();
            $snapshot = $snapshots[$identity] ?? null;
            if ($snapshot === null && $target !== null) {
                throw ValidationException::withMessages(['action' => "Le SEO de {$page['path']} ({$page['locale']}) a été modifié depuis la proposition."]);
            }
            if ($snapshot !== null && ($target === null || $target->updated_at?->toISOString() !== ($snapshot['updated_at'] ?? null))) {
                throw ValidationException::withMessages(['action' => "Le SEO de {$page['path']} ({$page['locale']}) a changé depuis la proposition."]);
            }
        }

        foreach (collect($pages)->groupBy('locale') as $locale => $localePages) {
            $targetRows = SeoPageTarget::query()->where('locale', $locale)->get()->keyBy('path');
            $keywords = [];
            foreach ($targetRows as $path => $target) {
                if (isset($identities[$locale.'|'.$path]) || ! filled($target->primary_keyword)) {
                    continue;
                }
                $keywords[mb_strtolower(trim($target->primary_keyword))] = $path;
            }
            foreach ($localePages as $page) {
                $current = $targetRows->get($page['path']);
                $keyword = array_key_exists('primary_keyword', $page)
                    ? $page['primary_keyword']
                    : $current?->primary_keyword;
                if (! filled($keyword)) {
                    continue;
                }
                $normalized = mb_strtolower(trim($keyword));
                if (isset($keywords[$normalized]) && $keywords[$normalized] !== $page['path']) {
                    throw ValidationException::withMessages(['action' => "Le mot-clé principal « {$keyword} » serait affecté à plusieurs pages en {$locale}."]);
                }
                $keywords[$normalized] = $page['path'];
            }
        }

        $results = [];
        foreach ($pages as $page) {
            $target = SeoPageTarget::query()->firstOrNew(['path' => $page['path'], 'locale' => $page['locale']]);
            $target->fill(collect($page)->except(['path', 'locale'])->all())->save();
            $results[] = ['path' => $target->path, 'locale' => $target->locale, 'seo_page_target_id' => $target->id];
        }

        return ['pages_updated' => count($results), 'pages' => $results];
    }
}
