import { Head, setLayoutProps, usePage } from '@inertiajs/react';
import { Bot, Copy, Link2 } from 'lucide-react';
import { useState } from 'react';
import { EditorialMcpNavigation } from '@/components/editorial-mcp-navigation';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type Tool = { name: string; access: 'read' | 'proposal'; description: string };
type PageProps = { mcpServerUrl: string; tools: Tool[] };

export default function EditorialMcpOutils() {
    const { mcpServerUrl, tools } = usePage<PageProps>().props;
    const [copied, setCopied] = useState(false);
    setLayoutProps({ breadcrumbs: [{ title: 'MCP - Connecteurs', href: '/editorial-mcp' }, { title: 'Outils', href: '/editorial-mcp/tools' }] });
    const copyUrl = async () => { await navigator.clipboard.writeText(mcpServerUrl); setCopied(true); window.setTimeout(() => setCopied(false), 2000); };

    return <>
        <Head title="Outils MCP" />
        <div className="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <header className="app-panel space-y-3 p-6"><div className="flex items-center gap-3"><Bot className="size-6 text-primary" /><div><h1 className="text-2xl font-semibold">Outils MCP</h1><p className="mt-1 text-sm text-muted-foreground">Fonctions accessibles aux assistants connectes.</p></div></div><div className="flex flex-wrap items-center gap-2 rounded-md border p-3 text-sm"><Link2 className="size-4" /><span className="font-medium">Adresse du serveur</span><code className="min-w-0 flex-1 break-all text-muted-foreground">{mcpServerUrl}</code><Button type="button" size="sm" variant="outline" onClick={copyUrl}><Copy className="mr-2 size-4" />{copied ? 'URL copiee' : 'Copier l URL'}</Button></div></header>
            <EditorialMcpNavigation current="tools" />
            <section className="app-panel space-y-3 p-5"><h2 className="text-lg font-semibold">Catalogue des outils</h2><div className="divide-y rounded-md border">{tools.map((tool) => <div key={tool.name} className="flex flex-wrap items-center gap-3 p-4"><div className="min-w-0 flex-1"><code className="text-sm">{tool.name}</code><p className="mt-1 text-sm text-muted-foreground">{tool.description}</p></div><Badge variant={tool.access === 'read' ? 'outline' : 'warning'}>{tool.access === 'read' ? 'Lecture' : 'Proposition a valider'}</Badge></div>)}</div></section>
            <p className="text-sm text-muted-foreground">Les propositions de modification restent soumises a validation humaine dans la page Propositions.</p>
        </div>
    </>;
}
