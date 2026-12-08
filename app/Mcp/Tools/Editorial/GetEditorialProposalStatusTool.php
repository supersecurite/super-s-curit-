<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Editorial;

use App\Models\EditorialAiAction;
use App\Models\EditorialMcpToken;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('editorial_get_proposal_status')]
#[Description('Vérifier si une proposition éditoriale est en attente, approuvée ou rejetée.')]
class GetEditorialProposalStatusTool extends Tool
{
    public function handle(Request $request): Response
    {
        $token = app(EditorialMcpToken::class);
        $proposal = EditorialAiAction::query()
            ->where('id', (int) $request->get('proposal_id'))
            ->where('token_id', $token->id)
            ->first();
        if ($proposal === null) {
            return Response::error('Proposition introuvable pour ce jeton.');
        }

        return Response::json([
            'proposal_id' => $proposal->id,
            'status' => $proposal->status,
            'summary' => $proposal->summary,
            'admin_notes' => $proposal->admin_notes,
            'result' => $proposal->result_payload,
            'reviewed_at' => $proposal->reviewed_at?->toIso8601String(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['proposal_id' => $schema->integer()->description('Identifiant retourné par l’outil de proposition')->required()];
    }
}
