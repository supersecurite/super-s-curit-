<?php

namespace App\Http\Middleware;

use App\Models\EditorialMcpToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateEditorialMcpToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken() ?: $request->header('X-MCP-Token');
        $token = is_string($plainToken) ? EditorialMcpToken::findValidToken(trim($plainToken)) : null;

        if ($token === null || $token->user === null || ! $token->user->isAdmin()) {
            return response()->json(['error' => 'Jeton MCP éditorial invalide ou révoqué.'], 401);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        $request->setUserResolver(fn () => $token->user);
        app()->instance(EditorialMcpToken::class, $token);

        return $next($request);
    }
}
