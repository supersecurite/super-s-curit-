import { Head, router, setLayoutProps, usePage } from '@inertiajs/react';
import { ExternalLink, Save, Search, SearchCheck } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type SeoPage = {
    path: string;
    url: string;
    editor_url?: string;
    title: string;
    description: string;
    type: string;
    keyword_suggestion: string | null;
    primary_keyword: string;
    related_keywords: string;
    search_intent: string;
    priority: string;
    next_action: string;
    metrics_source: string;
    average_position: number | string | null;
    impressions_last_28d: number | null;
    clicks_last_28d: number | null;
    metrics_checked_at: string | null;
    metrics_history: Array<{
        source: string;
        checked_at: string;
        average_position: number | string | null;
        impressions_last_28d: number | null;
        clicks_last_28d: number | null;
    }>;
};

type PageProps = { pages: SeoPage[]; locale: string; locales: string[]; errors?: Record<string, string> };

const intents = [
    ['commercial', 'Commerciale'],
    ['transactional', 'Demande / achat'],
    ['informational', 'Informationnelle'],
    ['navigational', 'Navigationnelle'],
];

export default function SeoKeywordsIndex() {
    const { pages, locale, locales, errors = {} } = usePage<PageProps>().props;
    const [rows, setRows] = useState(pages);
    const [search, setSearch] = useState('');

    useEffect(() => setRows(pages), [pages]);

    setLayoutProps({ breadcrumbs: [{ title: 'SEO par page', href: '/seo-keywords' }] });

    const filteredPages = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();
        if (!query) return rows;
        return rows.filter((page) =>
            `${page.title} ${page.path} ${page.primary_keyword} ${page.related_keywords}`
                .toLocaleLowerCase()
                .includes(query),
        );
    }, [rows, search]);

    const change = (path: string, field: keyof SeoPage, value: string | number | null) => {
        setRows((current) => current.map((page) =>
            page.path === path ? { ...page, [field]: value } : page,
        ));
    };

    const save = (event: React.FormEvent<HTMLFormElement>, page: SeoPage) => {
        event.preventDefault();
        router.put('/seo-keywords', {
            path: page.path,
            locale,
            primary_keyword: page.primary_keyword || null,
            related_keywords: page.related_keywords || null,
            search_intent: page.search_intent || null,
            priority: page.priority || null,
            next_action: page.next_action || null,
            metrics_source: page.metrics_source || null,
            average_position: page.average_position === '' ? null : page.average_position,
            impressions_last_28d: page.impressions_last_28d,
            clicks_last_28d: page.clicks_last_28d,
            metrics_checked_at: page.metrics_checked_at || null,
        }, { preserveScroll: true });
    };

    return (
        <>
            <Head title="SEO par page" />
            <div className="space-y-6 p-4 md:p-6">
                <header className="app-panel space-y-3 p-6">
                    <div className="flex items-center gap-3">
                        <SearchCheck className="size-6 text-primary" aria-hidden />
                        <div>
                            <h1 className="text-2xl font-semibold">Mots-clés et positions, page par page</h1>
                            <p className="text-muted-foreground mt-1 text-sm">
                                Associe une requête principale à chaque page, puis note les données observées dans Google Search Console ou Bing Webmaster Tools.
                            </p>
                        </div>
                    </div>
                    <div className="rounded-lg border bg-muted/30 p-3 text-sm">
                        Les mots-clés ne font pas monter une page à eux seuls. Après avoir choisi une requête, améliore le titre, le H1, l’introduction, les sous-titres, le contenu utile et les liens internes. Évite de viser la même requête principale sur plusieurs pages.
                    </div>
                    <div className="flex flex-wrap items-center gap-3">
                        <label className="text-sm font-medium" htmlFor="seo-locale">Langue</label>
                        <select
                            id="seo-locale"
                            value={locale}
                            onChange={(event) => router.get('/seo-keywords', { locale: event.target.value })}
                            className="h-10 rounded-md border bg-background px-3 text-sm"
                        >
                            {locales.map((item) => <option key={item} value={item}>{item.toUpperCase()}</option>)}
                        </select>
                        <div className="relative min-w-56 flex-1">
                            <Search className="text-muted-foreground absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden />
                            <Input className="pl-9" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Filtrer les pages ou mots-clés" />
                        </div>
                        <Badge variant="secondary">{filteredPages.length} pages</Badge>
                    </div>
                </header>

                <div className="space-y-4">
                    {filteredPages.map((page) => (
                        <details key={page.path} className="app-panel group p-5" open={Boolean(search)}>
                            <summary className="flex cursor-pointer list-none flex-wrap items-center gap-3">
                                <div className="min-w-0 flex-1">
                                    <span className="text-muted-foreground mr-2 text-xs uppercase">{page.type}</span>
                                    <h2 className="inline font-semibold">{page.title}</h2>
                                    <p className="text-muted-foreground mt-1 truncate text-xs">{page.path}</p>
                                </div>
                                {page.primary_keyword ? <Badge>{page.primary_keyword}</Badge> : <Badge variant="outline">À cibler</Badge>}
                                <a href={page.url} target="_blank" rel="noreferrer" onClick={(event) => event.stopPropagation()} className="text-muted-foreground hover:text-foreground" aria-label="Ouvrir la page publique">
                                    <ExternalLink className="size-4" aria-hidden />
                                </a>
                                {page.editor_url && <a href={page.editor_url} onClick={(event) => event.stopPropagation()} className="text-primary text-sm font-medium">Modifier le contenu</a>}
                            </summary>

                            <form className="mt-5 space-y-4 border-t pt-5" onSubmit={(event) => save(event, page)}>
                                {page.description && <p className="text-muted-foreground line-clamp-2 text-sm">{page.description}</p>}
                                <div className="grid gap-4 md:grid-cols-2">
                                    <label className="grid gap-1.5 text-sm font-medium">
                                        Mot-clé principal
                                        <Input value={page.primary_keyword} maxLength={255} placeholder="Ex. société de sécurité Conakry" onChange={(event) => change(page.path, 'primary_keyword', event.target.value)} />
                                        {page.keyword_suggestion && !page.primary_keyword && <button type="button" className="text-primary text-left text-xs underline underline-offset-2" onClick={() => change(page.path, 'primary_keyword', page.keyword_suggestion)}>Piste à vérifier : {page.keyword_suggestion}</button>}
                                        {errors.primary_keyword && <span className="text-destructive text-xs">{errors.primary_keyword}</span>}
                                    </label>
                                    <label className="grid gap-1.5 text-sm font-medium">
                                        Intent de recherche
                                        <select value={page.search_intent} onChange={(event) => change(page.path, 'search_intent', event.target.value)} className="h-10 rounded-md border bg-background px-3 font-normal">
                                            {intents.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                                        </select>
                                    </label>
                                    <label className="grid gap-1.5 text-sm font-medium md:col-span-2">
                                        Variantes et requêtes secondaires
                                        <textarea value={page.related_keywords} rows={2} maxLength={2000} placeholder="Sépare les expressions par des virgules" onChange={(event) => change(page.path, 'related_keywords', event.target.value)} className="border-input bg-background min-h-16 rounded-md border px-3 py-2 text-sm font-normal" />
                                    </label>
                                    <label className="grid gap-1.5 text-sm font-medium">
                                        Priorité
                                        <select value={page.priority} onChange={(event) => change(page.path, 'priority', event.target.value)} className="h-10 rounded-md border bg-background px-3 font-normal">
                                            <option value="P1">P1 — prioritaire</option><option value="P2">P2 — ensuite</option><option value="P3">P3 — à tester</option>
                                        </select>
                                    </label>
                                    <label className="grid gap-1.5 text-sm font-medium">
                                        Prochaine amélioration de la page
                                        <Input value={page.next_action} maxLength={2000} placeholder="Ex. ajouter un H2 sur le gardiennage de bureaux" onChange={(event) => change(page.path, 'next_action', event.target.value)} />
                                    </label>
                                </div>

                                <fieldset className="space-y-3 rounded-lg border p-4">
                                    <legend className="px-1 text-sm font-medium">Dernières données Search Console / Bing</legend>
                                    <p className="text-muted-foreground text-xs">Filtre sur le mot-clé principal et la page. Utilise une même fenêtre de 28 jours. Les chiffres sont saisis manuellement, sans connexion aux moteurs.</p>
                                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                        <label className="grid gap-1 text-xs">Source des chiffres
                                            <select value={page.metrics_source} onChange={(event) => change(page.path, 'metrics_source', event.target.value)} className="h-10 rounded-md border bg-background px-3 text-sm">
                                                <option value="">Choisir une source</option>
                                                <option value="google_search_console">Google Search Console</option>
                                                <option value="bing_webmaster_tools">Bing Webmaster Tools</option>
                                            </select>
                                        </label>
                                        <label className="grid gap-1 text-xs">Position moyenne<Input type="number" min="0" max="100" step="0.01" value={page.average_position ?? ''} onChange={(event) => change(page.path, 'average_position', event.target.value === '' ? null : Number(event.target.value))} /></label>
                                        <label className="grid gap-1 text-xs">Impressions 28 j<Input type="number" min="0" step="1" value={page.impressions_last_28d ?? ''} onChange={(event) => change(page.path, 'impressions_last_28d', event.target.value === '' ? null : Number(event.target.value))} /></label>
                                        <label className="grid gap-1 text-xs">Clics 28 j<Input type="number" min="0" step="1" value={page.clicks_last_28d ?? ''} onChange={(event) => change(page.path, 'clicks_last_28d', event.target.value === '' ? null : Number(event.target.value))} /></label>
                                        <label className="grid gap-1 text-xs">Date de vérification<Input type="date" value={page.metrics_checked_at ?? ''} onChange={(event) => change(page.path, 'metrics_checked_at', event.target.value || null)} /></label>
                                    </div>
                                    {page.metrics_history.length > 0 && (
                                        <div className="overflow-x-auto">
                                            <table className="w-full text-left text-xs">
                                                <thead className="text-muted-foreground"><tr><th className="py-2 pr-4">Date</th><th className="py-2 pr-4">Source</th><th className="py-2 pr-4">Position</th><th className="py-2 pr-4">Impressions</th><th className="py-2">Clics</th></tr></thead>
                                                <tbody>{page.metrics_history.map((metric) => <tr key={`${metric.source}-${metric.checked_at}`} className="border-t"><td className="py-2 pr-4">{metric.checked_at}</td><td className="py-2 pr-4">{metric.source === 'google_search_console' ? 'Google' : 'Bing'}</td><td className="py-2 pr-4">{metric.average_position ?? '—'}</td><td className="py-2 pr-4">{metric.impressions_last_28d ?? '—'}</td><td className="py-2">{metric.clicks_last_28d ?? '—'}</td></tr>)}</tbody>
                                            </table>
                                        </div>
                                    )}
                                </fieldset>
                                <div className="flex justify-end">
                                    <Button type="submit"><Save className="mr-2 size-4" aria-hidden />Enregistrer cette page</Button>
                                </div>
                            </form>
                        </details>
                    ))}
                </div>
            </div>
        </>
    );
}
