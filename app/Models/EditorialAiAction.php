<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'token_id', 'user_id', 'tool_name', 'action_type', 'entity_type', 'entity_id',
    'summary', 'reasoning', 'parameters', 'previous_state', 'result_payload', 'status', 'reviewed_by',
    'reviewed_at', 'admin_notes', 'ip_address', 'user_agent',
])]
class EditorialAiAction extends Model
{
    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'previous_state' => 'array',
            'result_payload' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function canBeReviewed(): bool
    {
        return $this->status === 'pending';
    }

    public function token(): BelongsTo
    {
        return $this->belongsTo(EditorialMcpToken::class, 'token_id');
    }
}
