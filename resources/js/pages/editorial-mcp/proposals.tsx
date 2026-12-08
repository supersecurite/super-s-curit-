import { Head, router, setLayoutProps, usePage } from '@inertiajs/react';
import { Check, ShieldCheck, X } from 'lucide-react';
import { useState } from 'react';
import { EditorialMcpNavigation } from '@/components/editorial-mcp-navigation';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type Proposal = {
    id: number; token_name: string | null; tool_name: string; action_type: string; entity_type: string;
    summary: string; reasoning: string; parameters: Record<string, unknown>;
    previous_state: Record<string, unknown> | null; result_payload: Record<string, unknown> | null;
    status: string; admin_notes: string | null; created_at: string | null;
};
type PageProps = { proposals: { data: Proposal[]; links: Array<{ url: string | null; label: string; active: boolean }> } };
const formatDate = (value: string | null) => value ? new Date(value).toLocaleString('fr-FR') : 'Date inconnue';
const statusInfo = (status: string) => ({
    label: status === 'pending' ? 'En attente' : status === 'approved' ? 'Approuvee' : status === 'rejected' ? 'Rejetee' : status,
    variant: status === 'pending' ? 'warning' as const : status === 'approved' ? 'success' as const : status === 'rejected' ? 'destructive' as const : 'outline' as const,
});

export default function EditorialMcpPropositions() {
    const { proposals } = usePage<PageProps>().props;
    const [notes, setNotes] = useState<Record<number, string>>({});
    setLayoutProps({ breadcrumbs: [{ title: 'MCP - Connecteurs', href: '/editorial-mcp' }, { title: 'Propositions', href: '/editorial-mcp/proposals' }] });

    return <>
        <Head title="Propositions MCP" />
        <div className="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <header className="app-panel flex items-center gap-3 p-6"><ShieldCheck className="size-6 text-primary" /><div><h1 className="text-2xl font-semibold">Propositions editoriales</h1><p className="mt-1 text-sm text-muted-foreground">Examine les changements proposes par les assistants avant de les appliquer.</p></div></header>
            <EditorialMcpNavigation current="proposals" />
            {proposals.data.map((proposal) => <article key={proposal.id} className="app-panel space-y-4 p-5">
                <header className="flex flex-wrap items-center gap-2"><Badge variant={statusInfo(proposal.status).variant}>{statusInfo(proposal.status).label}</Badge><span className="font-semibold">{proposal.summary}</span><span className="ml-auto text-xs text-muted-foreground">{proposal.token_name ?? 'Connecteur supprime'} - {formatDate(proposal.created_at)}</span></header>
                <p className="text-sm"><strong>Justification IA :</strong> {proposal.reasoning}</p>
                <p className="text-xs text-muted-foreground">{proposal.tool_name} - {proposal.action_type} - {proposal.entity_type}</p>
                <details><summary className="cursor-pointer text-sm font-medium">Voir les champs proposes{proposal.previous_state ? ' et l etat actuel' : ''}</summary><div className="mt-3 grid gap-3 lg:grid-cols-2"><div><p className="mb-1 text-xs font-semibold">Proposition</p><pre className="max-h-96 overflow-auto whitespace-pre-wrap rounded bg-muted p-3 text-xs">{JSON.stringify(proposal.parameters, null, 2)}</pre></div>{proposal.previous_state && <div><p className="mb-1 text-xs font-semibold">Etat actuel</p><pre className="max-h-96 overflow-auto whitespace-pre-wrap rounded bg-muted p-3 text-xs">{JSON.stringify(proposal.previous_state, null, 2)}</pre></div>}</div></details>
                {proposal.status === 'pending' ? <div className="space-y-2 border-t pt-3"><label className="grid gap-1 text-sm">Note eventuelle en cas de rejet<textarea value={notes[proposal.id] ?? ''} onChange={(event) => setNotes((current) => ({ ...current, [proposal.id]: event.target.value }))} rows={2} maxLength={2000} className="border-input bg-background rounded-md border px-3 py-2" /></label><div className="flex justify-end gap-2"><Button variant="outline" onClick={() => router.post(`/editorial-mcp/proposals/${proposal.id}/reject`, { admin_notes: notes[proposal.id] || null })}><X className="mr-2 size-4" />Rejeter</Button><Button onClick={() => router.post(`/editorial-mcp/proposals/${proposal.id}/approve`)}><Check className="mr-2 size-4" />Approuver et appliquer</Button></div></div> : proposal.admin_notes && <p className="text-sm text-muted-foreground">Note : {proposal.admin_notes}</p>}
                {proposal.result_payload && <details><summary className="cursor-pointer text-sm font-medium">Resultat de l application</summary><pre className="mt-2 overflow-auto whitespace-pre-wrap rounded bg-muted p-3 text-xs">{JSON.stringify(proposal.result_payload, null, 2)}</pre></details>}
            </article>)}
            {proposals.data.length === 0 && <div className="app-panel p-5 text-sm text-muted-foreground">No Propositions MCP yet.</div>}
            {proposals.links.length > 3 && <nav aria-label="Proposal pagination" className="flex flex-wrap gap-2">{proposals.links.map((link, index) => <Button key={index} variant={link.active ? 'default' : 'outline'} size="sm" disabled={!link.url} onClick={() => link.url && router.visit(link.url)}>{link.label.replace('&laquo;', '<').replace('&raquo;', '>')}</Button>)}</nav>}
        </div>
    </>;
}
