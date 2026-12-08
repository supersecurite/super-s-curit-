<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\Editorial\GetEditorialContentTool;
use App\Mcp\Tools\Editorial\GetEditorialSeoPageTool;
use App\Mcp\Tools\Editorial\GetEditorialProposalStatusTool;
use App\Mcp\Tools\Editorial\ListEditorialContentTool;
use App\Mcp\Tools\Editorial\ListEditorialSeoPagesTool;
use App\Mcp\Tools\Editorial\ProposeEditorialContentChangeTool;
use App\Mcp\Tools\Editorial\ProposeEditorialSeoChangeTool;
use App\Mcp\Tools\Editorial\ProposeEditorialSeoBatchChangeTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Super Sécurité Editorial Server')]
#[Version('1.0.0')]
#[Instructions(<<<'MARKDOWN'
Ce serveur donne accès au contenu éditorial et au ciblage SEO de Super Sécurité.

Les outils de consultation lisent les articles, conseils et réglages de pages. Toute création ou modification passe par une proposition en attente : aucun contenu n'est publié automatiquement. Un administrateur doit approuver ou rejeter chaque proposition dans le back-office.

Les champs de mots-clés sont des informations de brief éditorial, pas des balises meta keywords. Les positions, clics et impressions se consultent dans Google Search Console ou Bing Webmaster Tools et ne sont pas suivis par ce serveur.
MARKDOWN)]
class EditorialServer extends Server
{
    /** @var array<int, class-string> */
    protected array $tools = [
        ListEditorialContentTool::class,
        GetEditorialContentTool::class,
        ListEditorialSeoPagesTool::class,
        GetEditorialSeoPageTool::class,
        ProposeEditorialContentChangeTool::class,
        ProposeEditorialSeoChangeTool::class,
        ProposeEditorialSeoBatchChangeTool::class,
        GetEditorialProposalStatusTool::class,
    ];
}
