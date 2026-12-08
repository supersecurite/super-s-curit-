<?php

namespace App\Actions\EditorialMcp;

use App\Models\EditorialAiAction;
use App\Models\EditorialMcpToken;
use Illuminate\Database\Eloquent\Model;

class ProposeEditorialAction
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public function handle(
        string $toolName,
        string $actionType,
        string $entityType,
        string $summary,
        string $reasoning,
        array $parameters,
        ?Model $existing = null,
        ?array $previousState = null,
    ): EditorialAiAction {
        $token = app(EditorialMcpToken::class);

        return EditorialAiAction::query()->create([
            'token_id' => $token->id,
            'user_id' => $token->user_id,
            'tool_name' => $toolName,
            'action_type' => $actionType,
            'entity_type' => $entityType,
            'entity_id' => $existing?->getKey(),
            'summary' => $summary,
            'reasoning' => $reasoning,
            'parameters' => $parameters,
            'previous_state' => $previousState ?? $existing?->toArray(),
            'status' => 'pending',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
