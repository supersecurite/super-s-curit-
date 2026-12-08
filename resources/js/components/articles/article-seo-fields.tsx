import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ArticleSeoFieldsProps = {
    idPrefix: string;
    title: string;
    description: string;
    primaryKeyword: string;
    relatedKeywords: string;
    errors: Record<string, string>;
    onChange: (field: 'seo_title' | 'seo_description' | 'seo_primary_keyword' | 'seo_related_keywords', value: string) => void;
};

export default function ArticleSeoFields({
    idPrefix,
    title,
    description,
    primaryKeyword,
    relatedKeywords,
    errors,
    onChange,
}: ArticleSeoFieldsProps) {
    return (
        <section className="app-panel space-y-4 p-6">
            <div>
                <h2 className="text-base font-semibold">Référencement de ce contenu</h2>
                <p className="text-muted-foreground mt-1 text-xs">
                    Le mot-clé principal et ses variantes servent à guider le titre et le texte. Les tags restent des étiquettes de classement et ne remplacent pas les mots-clés SEO.
                </p>
            </div>
            <div className="grid gap-2">
                <Label htmlFor={`${idPrefix}-seo-primary-keyword`}>Mot-clé principal</Label>
                <Input
                    id={`${idPrefix}-seo-primary-keyword`}
                    value={primaryKeyword}
                    maxLength={255}
                    onChange={(event) => onChange('seo_primary_keyword', event.target.value)}
                    placeholder="Ex. sécurité incendie en entreprise à Conakry"
                />
                <InputError message={errors.seo_primary_keyword} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor={`${idPrefix}-seo-related-keywords`}>Variantes et requêtes secondaires</Label>
                <textarea
                    id={`${idPrefix}-seo-related-keywords`}
                    rows={2}
                    maxLength={5000}
                    value={relatedKeywords}
                    onChange={(event) => onChange('seo_related_keywords', event.target.value)}
                    placeholder="Sépare les requêtes par des virgules"
                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[72px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
                />
                <InputError message={errors.seo_related_keywords} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor={`${idPrefix}-seo-title`}>Titre SEO</Label>
                <Input
                    id={`${idPrefix}-seo-title`}
                    value={title}
                    maxLength={255}
                    onChange={(event) => onChange('seo_title', event.target.value)}
                    placeholder="Par défaut : titre du contenu + nom du site"
                />
                <p className="text-muted-foreground text-xs">{title.length}/255 caractères</p>
                <InputError message={errors.seo_title} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor={`${idPrefix}-seo-description`}>Méta-description</Label>
                <textarea
                    id={`${idPrefix}-seo-description`}
                    rows={3}
                    maxLength={1000}
                    value={description}
                    onChange={(event) => onChange('seo_description', event.target.value)}
                    placeholder="Par défaut : résumé du contenu"
                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[80px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
                />
                <p className="text-muted-foreground text-xs">{description.length}/1000 caractères</p>
                <InputError message={errors.seo_description} />
            </div>
        </section>
    );
}
