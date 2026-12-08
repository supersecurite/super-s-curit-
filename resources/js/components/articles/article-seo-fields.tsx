import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ArticleSeoFieldsProps = {
    idPrefix: string;
    title: string;
    description: string;
    errors: Record<string, string>;
    onChange: (field: 'seo_title' | 'seo_description', value: string) => void;
};

export default function ArticleSeoFields({
    idPrefix,
    title,
    description,
    errors,
    onChange,
}: ArticleSeoFieldsProps) {
    return (
        <section className="app-panel space-y-4 p-6">
            <div>
                <h2 className="text-base font-semibold">SEO français de l’article</h2>
                <p className="text-muted-foreground mt-1 text-xs">
                    Ces champs s’appliquent à la version française. Les versions anglaise et chinoise utilisent leur titre et résumé traduits. Le ciblage des mots-clés de toutes les pages se gère dans « SEO par page ».
                </p>
            </div>
            <div className="grid gap-2">
                <Label htmlFor={`${idPrefix}-seo-title`}>Titre SEO</Label>
                <Input
                    id={`${idPrefix}-seo-title`}
                    value={title}
                    maxLength={255}
                    onChange={(event) => onChange('seo_title', event.target.value)}
                    placeholder="Par défaut : titre de l’article + nom du site"
                />
                <p className="text-muted-foreground text-xs">{title.length}/255 caractères</p>
                <InputError message={errors.seo_title} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor={`${idPrefix}-seo-description`}>Meta description</Label>
                <textarea
                    id={`${idPrefix}-seo-description`}
                    rows={3}
                    maxLength={1000}
                    value={description}
                    onChange={(event) => onChange('seo_description', event.target.value)}
                    placeholder="Par défaut : résumé de l’article"
                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[80px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
                />
                <p className="text-muted-foreground text-xs">{description.length}/1000 caractères</p>
                <InputError message={errors.seo_description} />
            </div>
        </section>
    );
}
