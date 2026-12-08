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
        $plainToken = $request->bearerToken();
        if (! is_string($plainToken) || trim($plainToken) === '') {
            $plainToken = $request->header('X-MCP-Token');
        }
        if (! is_string($plainToken) || trim($plainToken) === '') {
            foreach (['token', 'api_key', 'apiKey', 'key', 'access_token', 'mcp_token'] as $queryKey) {
                $candidate = $request->query($queryKey);
                if (is_string($candidate) && trim($candidate) !== '') {
                    $plainToken = $candidate;
                    break;
                }
            }
        }
        $token = is_string($plainToken) ? EditorialMcpToken::findValidToken(trim($plainToken)) : null;

        if ($token === null || $token->user === null || ! $token->user->canAccessFeature('mcp')) {
            return response()->json(['error' => 'Jeton MCP éditorial invalide ou révoqué.'], 401);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        $request->setUserResolver(fn () => $token->user);
        app()->instance(EditorialMcpToken::class, $token);

        return $next($request);
    }
}
