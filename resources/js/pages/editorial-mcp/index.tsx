import { Head, router, setLayoutProps, usePage } from '@inertiajs/react';
import { Bot, Check, Copy, KeyRound, Link2, Plus, ShieldCheck, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type Token = { id: number; name: string; provider: string; preview: string; creator: string | null; last_used_at: string | null; revoked_at: string | null };
type Proposal = { id: number; token_name: string | null; tool_name: string; action_type: string; entity_type: string; summary: string; reasoning: string; parameters: Record<string, unknown>; previous_state: Record<string, unknown> | null; result_payload: Record<string, unknown> | null; status: string; admin_notes: string | null; created_at: string | null };
type PageProps = { tokens: Token[]; newToken: { name: string; provider: string; token: string } | null; proposals: { data: Proposal[]; links: Array<{ url: string | null; label: string; active: boolean }> }; mcpServerUrl: string; tools: Array<{ name: string; access: 'read' | 'proposal' }>; errors?: Record<string, string> };

const formatDate = (value: string | null) => value ? new Date(value).toLocaleString('fr-FR') : 'Jamais';
const proposalStatus = (status: string) => ({
    label: status === 'pending' ? 'En attente' : status === 'approved' ? 'Approuvée' : status === 'rejected' ? 'Rejetée' : status,
    variant: status === 'pending' ? 'warning' as const : status === 'approved' ? 'success' as const : status === 'rejected' ? 'destructive' as const : 'outline' as const,
});

export default function EditorialMcpIndex() {
    const { tokens, newToken, proposals, mcpServerUrl, tools, errors = {} } = usePage<PageProps>().props;
    const [name, setName] = useState('');
    const [provider, setProvider] = useState('ChatGPT');
    const [notes, setNotes] = useState<Record<number, string>>({});
    const [copied, setCopied] = useState(false);
    const [copiedItem, setCopiedItem] = useState('');
    const [tokenToDelete, setTokenToDelete] = useState<Token | null>(null);
    const [typedDeleteName, setTypedDeleteName] = useState('');
    const [deleting, setDeleting] = useState(false);
    setLayoutProps({ breadcrumbs: [{ title: 'MCP éditorial', href: '/editorial-mcp' }] });

    const createToken = (event: React.FormEvent) => {
        event.preventDefault();
        router.post('/editorial-mcp/tokens', { name, provider }, { onSuccess: () => setName('') });
    };
    const copyToken = async () => {
        if (!newToken) return;
        await navigator.clipboard.writeText(newToken.token);
        setCopied(true);
    };
    const copyValue = async (value: string, key: string) => {
        await navigator.clipboard.writeText(value);
        setCopiedItem(key);
        window.setTimeout(() => setCopiedItem(''), 2000);
    };
    const urlWithToken = newToken ? `${mcpServerUrl}?token=${encodeURIComponent(newToken.token)}` : '';
    const bearerHeader = newToken ? `Authorization: Bearer ${newToken.token}` : '';
    const remoteConfig = newToken ? JSON.stringify({
        mcpServers: {
            'super-securite-editorial': {
                url: mcpServerUrl,
                headers: { Authorization: `Bearer ${newToken.token}` },
            },
        },
    }, null, 2) : '';
    const confirmDeleteLabel = tokenToDelete ? `${tokenToDelete.provider} · ${tokenToDelete.name}` : '';
    const deleteConnector = () => {
        if (!tokenToDelete || typedDeleteName !== confirmDeleteLabel) return;
        setDeleting(true);
        router.delete(`/editorial-mcp/tokens/${tokenToDelete.id}`, {
            onFinish: () => {
                setDeleting(false);
                setTokenToDelete(null);
                setTypedDeleteName('');
            },
        });
    };

    return <>
        <Head title="MCP éditorial" />
        <div className="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <header className="app-panel space-y-3 p-6">
                <div className="flex items-center gap-3"><Bot className="size-6 text-primary" /><div><h1 className="text-2xl font-semibold">MCP éditorial</h1><p className="text-muted-foreground mt-1 text-sm">Connecte un assistant IA aux articles, conseils et réglages SEO. Les modifications restent en attente jusqu’à ton approbation.</p></div></div>
                <div className="flex flex-wrap items-center gap-2 rounded-md border p-3 text-sm"><Link2 className="size-4" /><span className="font-medium">Adresse du serveur</span><code className="text-muted-foreground min-w-0 flex-1 break-all">{mcpServerUrl}</code><Button type="button" size="sm" variant="outline" onClick={() => copyValue(mcpServerUrl, 'endpoint')}>{copiedItem === 'endpoint' ? <Check className="mr-2 size-4" /> : <Copy className="mr-2 size-4" />}{copiedItem === 'endpoint' ? 'URL copiée' : 'Copier l’URL'}</Button></div>
                <div className="text-muted-foreground text-xs">Lecture directe pour consulter le contenu. Créations et modifications soumises à validation ; aucune publication automatique. Les positions, clics et impressions restent dans tes outils SEO externes.</div>
            </header>

            {newToken && <section className="app-panel space-y-3 border-primary p-5">
                <div className="flex items-center gap-2 font-semibold"><KeyRound className="size-4" />Jeton créé pour {newToken.provider} · {newToken.name}</div>
                <p className="text-sm">Copie-le maintenant : il ne sera plus affiché après avoir quitté cette page.</p>
                <div className="flex flex-wrap gap-2"><code className="bg-muted flex-1 rounded p-3 text-xs break-all">{newToken.token}</code><Button type="button" variant="outline" onClick={copyToken}><Copy className="mr-2 size-4" />{copied ? 'Copié' : 'Copier'}</Button></div>
                <div className="space-y-3 border-t pt-4">
                    <div className="flex flex-wrap items-center gap-2"><strong className="text-sm">URL MCP</strong><code className="bg-muted min-w-0 flex-1 rounded p-2 text-xs break-all">{mcpServerUrl}</code><Button type="button" size="sm" variant="outline" onClick={() => copyValue(mcpServerUrl, 'new-endpoint')}>{copiedItem === 'new-endpoint' ? 'Copiée' : 'Copier l’URL'}</Button></div>
                    <div className="flex flex-wrap items-center gap-2"><strong className="text-sm">En-tête d’authentification</strong><code className="bg-muted min-w-0 flex-1 rounded p-2 text-xs break-all">{bearerHeader}</code><Button type="button" size="sm" variant="outline" onClick={() => copyValue(bearerHeader, 'bearer')}>{copiedItem === 'bearer' ? 'Copié' : 'Copier'}</Button></div>
                    <div className="space-y-2 rounded-md border border-amber-500/30 bg-amber-500/5 p-3 text-xs">
                        <div className="flex flex-wrap items-center justify-between gap-2"><strong>URL avec jeton pour un client qui ne gère pas les en-têtes Bearer</strong><Button type="button" size="sm" variant="outline" onClick={() => copyValue(urlWithToken, 'token-url')}>{copiedItem === 'token-url' ? 'Copiée' : 'Copier cette URL'}</Button></div>
                        <code className="block break-all">{urlWithToken}</code>
                        <p>Cette URL contient le secret d’accès. Utilise-la uniquement dans le champ URL d’un connecteur de confiance. Pour les autres clients, préfère l’URL MCP et l’en-tête Bearer.</p>
                    </div>
                    <div className="space-y-2 rounded-md border p-3">
                        <div className="flex flex-wrap items-center justify-between gap-2"><strong className="text-sm">Configuration JSON pour les clients MCP distants</strong><Button type="button" size="sm" variant="outline" onClick={() => copyValue(remoteConfig, 'config')}>{copiedItem === 'config' ? 'Copiée' : 'Copier la configuration'}</Button></div>
                        <pre className="max-h-48 overflow-auto whitespace-pre-wrap break-all text-xs">{remoteConfig}</pre>
                    </div>
                </div>
            </section>}

            <section className="app-panel space-y-4 p-5">
                <h2 className="flex items-center gap-2 text-lg font-semibold"><KeyRound className="size-5" />Accès des assistants</h2>
                <form onSubmit={createToken} className="flex flex-wrap gap-2">
                    <label className="grid min-w-56 flex-1 gap-1 text-xs font-medium">Provider
                        <Input value={provider} onChange={(event) => setProvider(event.target.value)} maxLength={80} placeholder="ChatGPT, Claude, Cursor…" />
                    </label>
                    <label className="grid min-w-56 flex-1 gap-1 text-xs font-medium">Nom de l’utilisateur ou de la connexion
                        <Input value={name} onChange={(event) => setName(event.target.value)} maxLength={100} placeholder="Ex. Aristide" />
                    </label>
                    <Button type="submit"><Plus className="mr-2 size-4" />Créer un jeton</Button>
                    {(errors.name || errors.provider) && <span className="text-destructive w-full text-sm">{errors.name || errors.provider}</span>}
                </form>
                <div className="divide-y rounded-md border">
                    {tokens.map((token) => <div key={token.id} className="flex flex-wrap items-center gap-3 p-3">
                        <div className="min-w-0 flex-1"><div className="flex flex-wrap items-center gap-2 font-medium"><Badge variant="outline">{token.provider}</Badge>{token.name}<span className="text-muted-foreground font-mono text-xs">{token.preview}</span></div><div className="text-muted-foreground mt-1 text-xs">Créé par {token.creator ?? 'administrateur'} · dernière utilisation : {formatDate(token.last_used_at)}</div></div>
                        {token.revoked_at ? <Badge variant="destructive">Révoqué</Badge> : <Badge variant="success">Actif</Badge>}
                        <Button type="button" variant="outline" size="sm" className="text-destructive hover:text-destructive" onClick={() => { setTypedDeleteName(''); setTokenToDelete(token); }}><Trash2 className="mr-2 size-4" />Supprimer</Button>
                    </div>)}
                    {tokens.length === 0 && <p className="text-muted-foreground p-4 text-sm">Aucun jeton créé.</p>}
                </div>
            </section>

            <section className="app-panel space-y-3 p-5">
                <h2 className="text-lg font-semibold">Outils exposés</h2>
                <div className="grid gap-2 sm:grid-cols-2">
                    {tools.map((tool) => <div key={tool.name} className="flex items-center justify-between gap-2 rounded border p-3"><code className="text-xs">{tool.name}</code><Badge variant={tool.access === 'read' ? 'outline' : 'warning'}>{tool.access === 'read' ? 'Lecture' : 'Proposition à valider'}</Badge></div>)}
                </div>
            </section>

            <section className="space-y-4">
                <div className="flex items-center gap-2"><ShieldCheck className="size-5 text-primary" /><h2 className="text-lg font-semibold">Propositions éditoriales</h2></div>
                {proposals.data.map((proposal) => <article key={proposal.id} className="app-panel space-y-4 p-5">
                    <header className="flex flex-wrap items-center gap-2"><Badge variant={proposalStatus(proposal.status).variant}>{proposalStatus(proposal.status).label}</Badge><span className="font-semibold">{proposal.summary}</span><span className="text-muted-foreground ml-auto text-xs">{proposal.token_name ?? 'Jeton supprimé'} · {formatDate(proposal.created_at)}</span></header>
                    <p className="text-sm"><strong>Justification IA :</strong> {proposal.reasoning}</p>
                    <details><summary className="cursor-pointer text-sm font-medium">Voir les champs proposés{proposal.previous_state ? ' et l’état actuel' : ''}</summary><div className="mt-3 grid gap-3 lg:grid-cols-2"><div><p className="mb-1 text-xs font-semibold">Proposition</p><pre className="bg-muted max-h-96 overflow-auto rounded p-3 text-xs whitespace-pre-wrap">{JSON.stringify(proposal.parameters, null, 2)}</pre></div>{proposal.previous_state && <div><p className="mb-1 text-xs font-semibold">État actuel</p><pre className="bg-muted max-h-96 overflow-auto rounded p-3 text-xs whitespace-pre-wrap">{JSON.stringify(proposal.previous_state, null, 2)}</pre></div>}</div></details>
                    {proposal.status === 'pending' ? <div className="space-y-2 border-t pt-3"><label className="grid gap-1 text-sm">Note éventuelle en cas de rejet<textarea value={notes[proposal.id] ?? ''} onChange={(event) => setNotes((current) => ({ ...current, [proposal.id]: event.target.value }))} rows={2} maxLength={2000} className="border-input bg-background rounded-md border px-3 py-2" /></label><div className="flex justify-end gap-2"><Button variant="outline" onClick={() => router.post(`/editorial-mcp/proposals/${proposal.id}/reject`, { admin_notes: notes[proposal.id] || null })}><X className="mr-2 size-4" />Rejeter</Button><Button onClick={() => router.post(`/editorial-mcp/proposals/${proposal.id}/approve`)}><Check className="mr-2 size-4" />Approuver et appliquer</Button></div></div> : proposal.admin_notes && <p className="text-muted-foreground text-sm">Note : {proposal.admin_notes}</p>}
                    {proposal.result_payload && <details><summary className="cursor-pointer text-sm font-medium">Résultat de l’application</summary><pre className="bg-muted mt-2 overflow-auto rounded p-3 text-xs whitespace-pre-wrap">{JSON.stringify(proposal.result_payload, null, 2)}</pre></details>}
                </article>)}
                {proposals.data.length === 0 && <div className="app-panel text-muted-foreground p-5 text-sm">Aucune proposition MCP pour le moment.</div>}
                {proposals.links.length > 3 && <nav className="flex flex-wrap gap-2">{proposals.links.map((link, index) => <Button key={index} variant={link.active ? 'default' : 'outline'} size="sm" disabled={!link.url} onClick={() => link.url && router.visit(link.url)}>{link.label.replace('&laquo;', '«').replace('&raquo;', '»')}</Button>)}</nav>}
            </section>
            <Dialog open={tokenToDelete !== null} onOpenChange={(open) => { if (!open && !deleting) { setTokenToDelete(null); setTypedDeleteName(''); } }}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Supprimer définitivement ce connecteur MCP ?</DialogTitle>
                        <DialogDescription>Son jeton sera supprimé et ne pourra plus s’authentifier. Les propositions déjà enregistrées resteront dans l’historique.</DialogDescription>
                    </DialogHeader>
                    {tokenToDelete && <div className="space-y-2">
                        <p className="text-sm">Pour confirmer, tape exactement le nom du connecteur :</p>
                        <code className="bg-muted block rounded p-2 text-sm">{confirmDeleteLabel}</code>
                        <Input autoComplete="off" value={typedDeleteName} onChange={(event) => setTypedDeleteName(event.target.value)} placeholder={confirmDeleteLabel} aria-label="Nom exact du connecteur à supprimer" />
                    </div>}
                    <DialogFooter>
                        <Button type="button" variant="outline" disabled={deleting} onClick={() => { setTokenToDelete(null); setTypedDeleteName(''); }}>Annuler</Button>
                        <Button type="button" variant="destructive" disabled={deleting || typedDeleteName !== confirmDeleteLabel} onClick={deleteConnector}>{deleting ? 'Suppression…' : 'Supprimer définitivement'}</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </>;
}
