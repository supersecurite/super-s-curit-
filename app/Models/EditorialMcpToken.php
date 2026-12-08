<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'name', 'provider', 'token_hash', 'token_preview', 'last_used_at', 'revoked_at'])]
class EditorialMcpToken extends Model
{
    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    /**
     * @return array{model: self, token: string}
     */
    public static function generate(string $name, string $provider, ?User $user = null): array
    {
        $plainToken = 'ss_mcp_'.Str::random(56);
        $model = static::query()->create([
            'user_id' => $user?->id,
            'name' => $name,
            'provider' => $provider,
            'token_hash' => hash('sha256', $plainToken),
            'token_preview' => substr($plainToken, 0, 18).'…'.substr($plainToken, -6),
        ]);

        return ['model' => $model, 'token' => $plainToken];
    }

    public static function findValidToken(string $plainToken): ?self
    {
        return static::query()
            ->where('token_hash', hash('sha256', $plainToken))
            ->whereNull('revoked_at')
            ->first();
    }

    public function revoke(): void
    {
        $this->forceFill(['revoked_at' => now()])->save();
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
