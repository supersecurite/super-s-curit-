import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, Save, SearchCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type SeoPage = {
    path: string; url: string; title: string; description: string; type: string;
    seo_title: string; seo_description: string; keyword_suggestion: string | null;
    primary_keyword: string; related_keywords: string; search_intent: string;
    priority: string; next_action: string;
};
type PageProps = { page: SeoPage; locale: string; locales: string[]; errors?: Record<string, string> };
const intents = [['commercial', 'Commerciale'], ['transactional', 'Demande / achat'], ['informational', 'Informationnelle'], ['navigational', 'Navigationnelle']];

export default function SeoKeywordsEdit() {
    const { page, locale, errors = {} } = usePage<PageProps>().props;
    setLayoutProps({ breadcrumbs: [{ title: 'SEO du site', href: '/seo-keywords' }, { title: page.title, href: `/seo-keywords/edit?${new URLSearchParams({ locale, path: page.path })}` }] });

    const save = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.put('/seo-keywords', {
            path: page.path, locale,
            seo_title: form.get('seo_title') || null,
            seo_description: form.get('seo_description') || null,
            primary_keyword: form.get('primary_keyword') || null,
            related_keywords: form.get('related_keywords') || null,
            search_intent: form.get('search_intent') || null,
            priority: form.get('priority') || null,
            next_action: form.get('next_action') || null,
        }, { preserveScroll: true });
    };

    return <>
        <Head title={`SEO · ${page.title}`} />
        <div className="mx-auto max-w-4xl space-y-6 p-4 md:p-6">
            <header className="app-panel space-y-3 p-6">
                <Link href={`/seo-keywords?locale=${locale}`} className="text-primary inline-flex items-center text-sm"><ArrowLeft className="mr-2 size-4" />Toutes les pages</Link>
                <div className="flex items-start justify-between gap-4">
                    <div className="flex items-start gap-3">
                        <SearchCheck className="mt-1 size-6 text-primary" aria-hidden />
                        <div><p className="text-muted-foreground text-xs uppercase">{page.type} · {page.path}</p><h1 className="mt-1 text-2xl font-semibold">SEO de « {page.title} »</h1><p className="text-muted-foreground mt-2 text-sm">{page.description}</p></div>
                    </div>
                    <a href={page.url} target="_blank" rel="noreferrer" className="text-primary inline-flex shrink-0 items-center text-sm"><ExternalLink className="mr-1 size-4" />Voir</a>
                </div>
            </header>

            <form onSubmit={save} className="app-panel space-y-6 p-6">
                <section className="space-y-4">
                    <div><h2 className="font-semibold">Extrait affiché dans les moteurs</h2><p className="text-muted-foreground text-sm">Ces champs remplacent le titre et la description SEO de cette page sur le site.</p></div>
                    <label className="grid gap-1.5 text-sm font-medium">Titre SEO <Input name="seo_title" defaultValue={page.seo_title} maxLength={255} placeholder={page.title} />{errors.seo_title && <span className="text-destructive text-xs">{errors.seo_title}</span>}<span className="text-muted-foreground text-xs">Jusqu’à 255 caractères. Mets le sujet principal au début et garde un titre naturel.</span></label>
                    <label className="grid gap-1.5 text-sm font-medium">Méta-description <textarea name="seo_description" defaultValue={page.seo_description} maxLength={320} rows={3} placeholder={page.description} className="border-input bg-background rounded-md border px-3 py-2 text-sm font-normal" />{errors.seo_description && <span className="text-destructive text-xs">{errors.seo_description}</span>}<span className="text-muted-foreground text-xs">Résumé utile et fidèle de la page ; Google peut choisir un autre extrait.</span></label>
                </section>

                <section className="space-y-4 border-t pt-5">
                    <div><h2 className="font-semibold">Ciblage des requêtes</h2><p className="text-muted-foreground text-sm">Les mots-clés servent de brief éditorial. Ils ne sont pas ajoutés comme balise meta keywords.</p></div>
                    <label className="grid gap-1.5 text-sm font-medium">Mot-clé principal <Input name="primary_keyword" defaultValue={page.primary_keyword} maxLength={255} placeholder="Ex. société de sécurité à Conakry" />{page.keyword_suggestion && <span className="text-muted-foreground text-xs">Piste à vérifier : {page.keyword_suggestion}</span>}{errors.primary_keyword && <span className="text-destructive text-xs">{errors.primary_keyword}</span>}</label>
                    <label className="grid gap-1.5 text-sm font-medium">Variantes et requêtes secondaires <textarea name="related_keywords" defaultValue={page.related_keywords} maxLength={2000} rows={3} placeholder="Une expression par ligne ou séparées par des virgules" className="border-input bg-background rounded-md border px-3 py-2 text-sm font-normal" /></label>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="grid gap-1.5 text-sm font-medium">Intention de recherche <select name="search_intent" defaultValue={page.search_intent} className="h-10 rounded-md border bg-background px-3 font-normal">{intents.map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></label>
                        <label className="grid gap-1.5 text-sm font-medium">Priorité <select name="priority" defaultValue={page.priority} className="h-10 rounded-md border bg-background px-3 font-normal"><option value="P1">P1 — prioritaire</option><option value="P2">P2 — ensuite</option><option value="P3">P3 — à tester</option></select></label>
                    </div>
                </section>

                <section className="space-y-3 border-t pt-5">
                    <label className="grid gap-1.5 text-sm font-medium">Prochaine amélioration éditoriale <textarea name="next_action" defaultValue={page.next_action} maxLength={2000} rows={3} placeholder="Ex. préciser les zones couvertes et ajouter un H2 sur le gardiennage de bureaux" className="border-input bg-background rounded-md border px-3 py-2 text-sm font-normal" /></label>
                    <p className="text-muted-foreground text-xs">Pour le positionnement, applique aussi le ciblage dans le contenu visible : H1, introduction, sous-titres, réponses utiles et liens internes.</p>
                </section>
                <div className="flex justify-end"><Button type="submit"><Save className="mr-2 size-4" />Enregistrer les réglages SEO</Button></div>
            </form>
        </div>
    </>;
}
