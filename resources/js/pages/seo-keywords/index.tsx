import { Head, router, setLayoutProps, usePage } from '@inertiajs/react';
import { ExternalLink, Search, SearchCheck, Settings2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type SeoPage = {
    path: string; url: string; title: string; description: string; type: string;
    seo_title: string; seo_description: string; primary_keyword: string;
    related_keywords: string; priority: string;
};
type PageProps = { pages: SeoPage[]; locale: string; locales: string[] };

export default function SeoKeywordsIndex() {
    const { pages, locale, locales } = usePage<PageProps>().props;
    const [search, setSearch] = useState('');
    setLayoutProps({ breadcrumbs: [{ title: 'SEO du site', href: '/seo-keywords' }] });

    const filteredPages = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();
        return query ? pages.filter((page) =>
            `${page.title} ${page.path} ${page.primary_keyword} ${page.related_keywords}`.toLocaleLowerCase().includes(query),
        ) : pages;
    }, [pages, search]);

    return <>
        <Head title="SEO du site" />
        <div className="space-y-6 p-4 md:p-6">
            <header className="app-panel space-y-4 p-6">
                <div className="flex items-center gap-3">
                    <SearchCheck className="size-6 text-primary" aria-hidden />
                    <div>
                        <h1 className="text-2xl font-semibold">Référencement naturel du site</h1>
                        <p className="text-muted-foreground mt-1 text-sm">Choisis une page pour modifier ses réglages SEO. Les positions et performances se suivent dans tes outils externes.</p>
                    </div>
                </div>
                <div className="flex flex-wrap items-center gap-3">
                    <label className="text-sm font-medium" htmlFor="seo-locale">Langue</label>
                    <select id="seo-locale" value={locale} onChange={(event) => router.get('/seo-keywords', { locale: event.target.value })} className="h-10 rounded-md border bg-background px-3 text-sm">
                        {locales.map((item) => <option key={item} value={item}>{item.toUpperCase()}</option>)}
                    </select>
                    <div className="relative min-w-56 flex-1">
                        <Search className="text-muted-foreground absolute top-1/2 left-3 size-4 -translate-y-1/2" aria-hidden />
                        <Input className="pl-9" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Rechercher une page ou un mot-clé" />
                    </div>
                    <Badge variant="secondary">{filteredPages.length} pages</Badge>
                </div>
            </header>

            <div className="grid gap-3">
                {filteredPages.map((page) => {
                    const editUrl = `/seo-keywords/edit?${new URLSearchParams({ locale, path: page.path })}`;
                    return <article key={page.path} className="app-panel flex flex-wrap items-center gap-4 p-4">
                        <div className="min-w-0 flex-1">
                            <p className="text-muted-foreground text-xs uppercase">{page.type} · {page.path}</p>
                            <h2 className="mt-1 font-semibold">{page.title}</h2>
                            <p className="text-muted-foreground mt-1 text-sm">{page.primary_keyword || 'Aucun mot-clé principal défini'}</p>
                        </div>
                        <div className="flex items-center gap-2">
                            <a href={page.url} target="_blank" rel="noreferrer" className="text-muted-foreground rounded-md p-2 hover:text-foreground" aria-label="Ouvrir la page publique"><ExternalLink className="size-4" /></a>
                            <Button asChild><a href={editUrl}><Settings2 className="mr-2 size-4" />Configurer le SEO</a></Button>
                        </div>
                    </article>;
                })}
            </div>
        </div>
    </>;
}
