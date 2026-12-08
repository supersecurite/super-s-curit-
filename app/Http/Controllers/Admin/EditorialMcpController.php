<?php

namespace App\Http\Controllers\Admin;

use App\Actions\EditorialMcp\ApplyEditorialAction;
use App\Http\Controllers\Controller;
use App\Models\EditorialAiAction;
use App\Models\EditorialMcpToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EditorialMcpController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->canAccessFeature('mcp'), 403);

        return Inertia::render('editorial-mcp/index', [
            'tokens' => EditorialMcpToken::query()->with('user:id,name')->latest()->get()->map(fn (EditorialMcpToken $token) => [
                'id' => $token->id,
                'name' => $token->name,
                'provider' => $token->provider,
                'preview' => $token->token_preview,
                'creator' => $token->user?->name,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'revoked_at' => $token->revoked_at?->toIso8601String(),
            ]),
            'newToken' => session('newEditorialMcpToken'),
            'mcpServerUrl' => url('/mcp/editorial'),
        ]);
    }

    public function proposals(Request $request): Response
    {
        abort_unless($request->user()?->canAccessFeature('mcp'), 403);

        return Inertia::render('editorial-mcp/proposals', [
            'proposals' => EditorialAiAction::query()->with('token:id,name,provider')->latest()->paginate(20)->through(fn (EditorialAiAction $action) => [
                'id' => $action->id,
                'token_name' => $action->token ? $action->token->provider.' / '.$action->token->name : null,
                'tool_name' => $action->tool_name,
                'action_type' => $action->action_type,
                'entity_type' => $action->entity_type,
                'summary' => $action->summary,
                'reasoning' => $action->reasoning,
                'parameters' => $action->parameters,
                'previous_state' => $action->previous_state,
                'result_payload' => $action->result_payload,
                'status' => $action->status,
                'admin_notes' => $action->admin_notes,
                'created_at' => $action->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function tools(Request $request): Response
    {
        abort_unless($request->user()?->canAccessFeature('mcp'), 403);

        return Inertia::render('editorial-mcp/tools', [
            'mcpServerUrl' => url('/mcp/editorial'),
            'tools' => [
                ['name' => 'editorial_list_content', 'access' => 'read', 'description' => 'Lister les articles et conseils editoriaux.'],
                ['name' => 'editorial_get_content', 'access' => 'read', 'description' => 'Consulter le detail d un contenu editorial.'],
                ['name' => 'editorial_list_seo_pages', 'access' => 'read', 'description' => 'Lister les pages SEO du back-office.'],
                ['name' => 'editorial_get_seo_page', 'access' => 'read', 'description' => 'Consulter le ciblage SEO d une page du site.'],
                ['name' => 'editorial_propose_content_change', 'access' => 'proposal', 'description' => 'Proposer une creation ou une modification d article ou de conseil.'],
                ['name' => 'editorial_propose_seo_page_change', 'access' => 'proposal', 'description' => 'Proposer une modification SEO de page.'],
                ['name' => 'editorial_propose_seo_pages_batch_change', 'access' => 'proposal', 'description' => 'Proposer des modifications SEO sur plusieurs pages.'],
                ['name' => 'editorial_get_proposal_status', 'access' => 'read', 'description' => 'Consulter le statut d une proposition.'],
            ],
        ]);
    }

    public function storeToken(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canAccessFeature('mcp'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'provider' => ['required', 'string', 'max:80'],
        ]);
        $generated = EditorialMcpToken::generate($data['name'], $data['provider'], $request->user());

        return back()->with('newEditorialMcpToken', [
            'name' => $generated['model']->name,
            'provider' => $generated['model']->provider,
            'token' => $generated['token'],
        ]);
    }

    public function destroyToken(Request $request, EditorialMcpToken $token): RedirectResponse
    {
        abort_unless($request->user()?->canAccessFeature('mcp'), 403);
        $token->delete();

        return back()->with('success', 'Connecteur supprime. Les propositions passees restent dans l historique.');
    }

    public function approve(Request $request, EditorialAiAction $action, ApplyEditorialAction $apply): RedirectResponse
    {
        abort_unless($request->user()?->canAccessFeature('mcp'), 403);
        $apply->handle($action, $request->user());

        return back()->with('success', 'Proposition approuvee et appliquee. Les creations restent en brouillon.');
    }

    public function reject(Request $request, EditorialAiAction $action): RedirectResponse
    {
        abort_unless($request->user()?->canAccessFeature('mcp'), 403);
        abort_unless($action->canBeReviewed(), 409);
        $data = $request->validate(['admin_notes' => ['nullable', 'string', 'max:2000']]);
        $action->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_notes' => $data['admin_notes'] ?? null,
        ]);

        return back()->with('success', 'Proposition rejetee.');
    }
}
