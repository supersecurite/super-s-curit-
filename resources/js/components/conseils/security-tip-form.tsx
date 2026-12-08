import { useTrans as useUiTranslations } from '@/hooks/use-trans';
import { Link, router } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useCallback, useState } from 'react';
import Editor from '@/components/lexical-editor/editor';
import ArticleSeoFields from '@/components/articles/article-seo-fields';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SearchableSelect } from '@/components/ui/searchable-select';

export type StatusOption = {
    value: string;
    label: string;
};

type ContentLocale = 'fr' | 'en' | 'zh';

export type SecurityTipFormData = {
    id?: number;
    slug: string;
    title: string;
    title_en?: string | null;
    title_zh?: string | null;
    excerpt: string;
    excerpt_en?: string | null;
    excerpt_zh?: string | null;
    content: string;
    content_en?: string | null;
    content_zh?: string | null;
    category: string;
    tags: string[];
    seo_title?: string | null;
    seo_description?: string | null;
    seo_primary_keyword?: string | null;
    seo_related_keywords?: string | null;
    featured: boolean;
    published_at: string;
    status: string;
    image_url?: string | null;
};

type SecurityTipFormProps = {
    securityTip?: SecurityTipFormData;
    statusOptions?: StatusOption[];
    canApprove?: boolean;
    canFeature?: boolean;
    submitUrl: string;
    method?: 'post' | 'put';
    submitLabel: string;
    cancelHref: string;
    errors?: Record<string, string>;
};

export default function SecurityTipForm({
    securityTip,
    statusOptions = [],
    canApprove = false,
    canFeature = false,
    submitUrl,
    method = 'post',
    submitLabel,
    cancelHref,
    errors = {},
}: SecurityTipFormProps) {
    const { t: uiText } = useUiTranslations();

    const isEditing = method === 'put';
    const showStatusField = isEditing && statusOptions.length > 0;
    const [formData, setFormData] = useState({
        title: securityTip?.title ?? '',
        title_en: securityTip?.title_en ?? '',
        title_zh: securityTip?.title_zh ?? '',
        excerpt: securityTip?.excerpt ?? '',
        excerpt_en: securityTip?.excerpt_en ?? '',
        excerpt_zh: securityTip?.excerpt_zh ?? '',
        content: securityTip?.content ?? '',
        content_en: securityTip?.content_en ?? '',
        content_zh: securityTip?.content_zh ?? '',
        category: securityTip?.category ?? '',
        tags: (securityTip?.tags ?? []).join(', '),
        seo_title: securityTip?.seo_title ?? '',
        seo_description: securityTip?.seo_description ?? '',
        seo_primary_keyword: securityTip?.seo_primary_keyword ?? '',
        seo_related_keywords: securityTip?.seo_related_keywords ?? '',
        featured: securityTip?.featured ?? false,
        status: securityTip?.status ?? 'pending_approval',
        published_at: securityTip?.published_at
            ? securityTip.published_at.split('T')[0]
            : '',
        image: null as File | null,
    });
    const [localeTab, setLocaleTab] = useState<ContentLocale>('fr');
    const [imagePreview, setImagePreview] = useState<string | null>(
        securityTip?.image_url ?? null,
    );
    const [processing, setProcessing] = useState(false);

    const updateField = useCallback(
        (
            field: keyof typeof formData,
            value: string | boolean | File | null,
        ) => {
            setFormData((prev) => ({ ...prev, [field]: value }));
        },
        [],
    );

    const handleImageChange = (event: React.ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0] ?? null;
        updateField('image', file);

        if (file) {
            const reader = new FileReader();
            reader.onloadend = () => {
                setImagePreview(reader.result as string);
            };
            reader.readAsDataURL(file);
        }
    };

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        setProcessing(true);

        const payload = new FormData();
        if (method === 'put') {
            payload.append('_method', 'put');
        }

        payload.append('title', formData.title);
        payload.append('title_en', formData.title_en);
        payload.append('title_zh', formData.title_zh);
        if (showStatusField) {
            payload.append('status', formData.status);
        }
        payload.append('excerpt', formData.excerpt);
        payload.append('excerpt_en', formData.excerpt_en);
        payload.append('excerpt_zh', formData.excerpt_zh);
        payload.append('content', formData.content);
        payload.append('content_en', formData.content_en);
        payload.append('content_zh', formData.content_zh);
        payload.append('category', formData.category);
        payload.append('seo_title', formData.seo_title);
        payload.append('seo_description', formData.seo_description);
        payload.append('seo_primary_keyword', formData.seo_primary_keyword);
        payload.append('seo_related_keywords', formData.seo_related_keywords);
        if (canFeature) {
            payload.append('featured', formData.featured ? '1' : '0');
        }
        if (canApprove) {
            payload.append('published_at', formData.published_at);
        }

        formData.tags
            .split(',')
            .map((tag) => tag.trim())
            .filter(Boolean)
            .forEach((tag) => payload.append('tags[]', tag));

        if (formData.image) {
            payload.append('image', formData.image);
        }

        router.post(submitUrl, payload, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <div className="app-panel space-y-4 p-6">
                        <div className="inline-flex gap-1 rounded-lg bg-muted p-1">
                            {(
                                [
                                    {
                                        id: 'fr' as const,
                                        label: uiText(
                                            'articles.locale_fr',
                                            'Français',
                                        ),
                                    },
                                    {
                                        id: 'en' as const,
                                        label: uiText(
                                            'articles.locale_en',
                                            'English',
                                        ),
                                    },
                                    {
                                        id: 'zh' as const,
                                        label: uiText(
                                            'articles.locale_zh',
                                            '中文',
                                        ),
                                    },
                                ] as const
                            ).map((tab) => (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => setLocaleTab(tab.id)}
                                    className={
                                        localeTab === tab.id
                                            ? 'rounded-md bg-background px-3 py-1.5 text-sm font-medium shadow-sm'
                                            : 'rounded-md px-3 py-1.5 text-sm text-muted-foreground'
                                    }
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>

                        {localeTab === 'fr' ? (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="title">
                                        {uiText(
                                            'ui.components.text_78e7920010aa',
                                            'Titre',
                                        )}
                                    </Label>
                                    <Input
                                        id="title"
                                        value={formData.title}
                                        onChange={(e) =>
                                            updateField('title', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.title} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="excerpt">
                                        {uiText(
                                            'ui.components.text_9d750fae7486',
                                            'Résumé',
                                        )}
                                    </Label>
                                    <textarea
                                        id="excerpt"
                                        rows={3}
                                        value={formData.excerpt}
                                        onChange={(e) =>
                                            updateField(
                                                'excerpt',
                                                e.target.value,
                                            )
                                        }
                                        className="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                                    />
                                    <InputError message={errors.excerpt} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>
                                        {uiText(
                                            'ui.components.text_7a6de5670ea8',
                                            'Contenu',
                                        )}
                                    </Label>
                                    <Editor
                                        key={`${securityTip?.id ?? 'new'}-fr`}
                                        initialContent={
                                            securityTip?.content ?? ''
                                        }
                                        onChange={(content) =>
                                            updateField('content', content)
                                        }
                                    />
                                    <InputError message={errors.content} />
                                </div>
                            </>
                        ) : localeTab === 'en' ? (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="title_en">
                                        {uiText(
                                            'ui.components.text_921e6eb0c12a',
                                            'Title (English)',
                                        )}
                                    </Label>
                                    <Input
                                        id="title_en"
                                        value={formData.title_en}
                                        onChange={(e) =>
                                            updateField(
                                                'title_en',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError message={errors.title_en} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="excerpt_en">
                                        {uiText(
                                            'ui.components.text_96b29a9978a0',
                                            'Excerpt (English)',
                                        )}
                                    </Label>
                                    <textarea
                                        id="excerpt_en"
                                        rows={3}
                                        value={formData.excerpt_en}
                                        onChange={(e) =>
                                            updateField(
                                                'excerpt_en',
                                                e.target.value,
                                            )
                                        }
                                        className="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                                    />
                                    <InputError message={errors.excerpt_en} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>
                                        {uiText(
                                            'ui.components.text_d2bdfbb924d9',
                                            'Content (English)',
                                        )}
                                    </Label>
                                    <Editor
                                        key={`${securityTip?.id ?? 'new'}-en`}
                                        initialContent={
                                            securityTip?.content_en ?? ''
                                        }
                                        onChange={(content) =>
                                            updateField('content_en', content)
                                        }
                                    />
                                    <InputError message={errors.content_en} />
                                </div>
                            </>
                        ) : (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="title_zh">
                                        {uiText(
                                            'articles.form_title_zh',
                                            '标题（中文）',
                                        )}
                                    </Label>
                                    <Input
                                        id="title_zh"
                                        value={formData.title_zh}
                                        onChange={(e) =>
                                            updateField(
                                                'title_zh',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError message={errors.title_zh} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="excerpt_zh">
                                        {uiText(
                                            'articles.form_excerpt_zh',
                                            '摘要（中文）',
                                        )}
                                    </Label>
                                    <textarea
                                        id="excerpt_zh"
                                        rows={3}
                                        value={formData.excerpt_zh}
                                        onChange={(e) =>
                                            updateField(
                                                'excerpt_zh',
                                                e.target.value,
                                            )
                                        }
                                        className="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                                    />
                                    <InputError message={errors.excerpt_zh} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>
                                        {uiText(
                                            'articles.form_content_zh',
                                            '内容（中文）',
                                        )}
                                    </Label>
                                    <Editor
                                        key={`${securityTip?.id ?? 'new'}-zh`}
                                        initialContent={
                                            securityTip?.content_zh ?? ''
                                        }
                                        onChange={(content) =>
                                            updateField('content_zh', content)
                                        }
                                    />
                                    <InputError message={errors.content_zh} />
                                </div>
                            </>
                        )}
                    </div>
                </div>

                <div className="space-y-6">
                    {showStatusField ? (
                        <div className="app-panel space-y-4 p-6">
                            <div className="grid gap-2">
                                <Label htmlFor="status">
                                    {uiText(
                                        'ui.components.text_dee377cfd8cd',
                                        'Statut',
                                    )}
                                </Label>
                                <SearchableSelect
                                    id="status"
                                    options={statusOptions}
                                    value={formData.status}
                                    onChange={(status) =>
                                        updateField('status', status)
                                    }
                                    placeholder={uiText(
                                        'ui.components.text_1d07b91ad3dd',
                                        'Sélectionner un statut',
                                    )}
                                    searchPlaceholder={uiText(
                                        'ui.components.text_8984247e3f42',
                                        'Rechercher...',
                                    )}
                                    disabled={
                                        !canApprove &&
                                        formData.status === 'published'
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    {canApprove
                                        ? uiText(
                                              'ui.components.text_48bb84b0ce31',
                                              'Modifiez le statut pour valider, refuser ou republier le conseil.',
                                          )
                                        : formData.status === 'published'
                                          ? uiText(
                                                'ui.components.text_0a9a4c480f7d',
                                                'Ce conseil est publié. Seul un administrateur peut modifier son statut.',
                                            )
                                          : uiText(
                                                'ui.components.text_da4b70be5d41',
                                                'Soumettez à nouveau pour validation ou enregistrez en brouillon.',
                                            )}
                                </p>
                                <InputError message={errors.status} />
                            </div>
                        </div>
                    ) : (
                        <div className="app-panel space-y-2 p-6">
                            <p className="text-sm font-medium">
                                {uiText(
                                    'ui.components.text_96e1742418d4',
                                    'Soumission automatique',
                                )}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {uiText(
                                    'ui.components.text_9dbb5563662a',
                                    'Le conseil sera enregistré en attente de validation par un administrateur.',
                                )}
                            </p>
                        </div>
                    )}

                    <div className="app-panel space-y-4 p-6">
                        <Label htmlFor="image">
                            {uiText(
                                'ui.components.text_697915fdf014',
                                'Image principale',
                            )}
                        </Label>
                        {imagePreview ? (
                            <div className="relative overflow-hidden rounded-lg">
                                <img
                                    src={imagePreview}
                                    alt={uiText(
                                        'ui.components.text_bb28a9f4a4e3',
                                        'Aperçu',
                                    )}
                                    className="h-48 w-full object-cover"
                                />
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    className="absolute top-2 right-2"
                                    onClick={() => {
                                        setImagePreview(null);
                                        updateField('image', null);
                                    }}
                                >
                                    {uiText(
                                        'ui.components.text_41e22ed93372',
                                        'Retirer',
                                    )}
                                </Button>
                            </div>
                        ) : (
                            <Input
                                id="image"
                                type="file"
                                accept="image/*"
                                onChange={handleImageChange}
                            />
                        )}
                        <InputError message={errors.image} />
                    </div>

                    <div className="app-panel space-y-4 p-6">
                        <div className="grid gap-2">
                            <Label htmlFor="category">
                                {uiText(
                                    'ui.components.text_68a5341fc6bd',
                                    'Catégorie',
                                )}
                            </Label>
                            <Input
                                id="category"
                                value={formData.category}
                                onChange={(e) =>
                                    updateField('category', e.target.value)
                                }
                            />
                            <InputError message={errors.category} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="tags">
                                {uiText(
                                    'ui.components.text_1331275bc537',
                                    'Tags',
                                )}
                            </Label>
                            <Input
                                id="tags"
                                value={formData.tags}
                                onChange={(e) =>
                                    updateField('tags', e.target.value)
                                }
                                placeholder={uiText(
                                    'ui.components.text_e6bd3117bd55',
                                    'Séparez les tags par des virgules',
                                )}
                            />
                            <InputError message={errors.tags} />
                        </div>
                    </div>

                    <ArticleSeoFields
                        idPrefix="security-tip"
                        title={formData.seo_title}
                        description={formData.seo_description}
                        primaryKeyword={formData.seo_primary_keyword}
                        relatedKeywords={formData.seo_related_keywords}
                        errors={errors}
                        onChange={(field, value) => updateField(field, value)}
                    />

                    {canFeature ? (
                        <div className="app-panel space-y-4 p-6">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="featured"
                                    checked={formData.featured}
                                    onCheckedChange={(checked) =>
                                        updateField(
                                            'featured',
                                            checked === true,
                                        )
                                    }
                                    disabled={formData.status !== 'published'}
                                />
                                <Label htmlFor="featured">
                                    {uiText(
                                        'ui.components.text_2933e1ef6d3c',
                                        'Mettre à la une',
                                    )}
                                </Label>
                            </div>
                            <InputError message={errors.featured} />
                        </div>
                    ) : null}

                    {canApprove ? (
                        <div className="app-panel space-y-4 p-6">
                            <div className="grid gap-2">
                                <Label htmlFor="published_at">
                                    {uiText(
                                        'ui.components.text_dbfb83c3b23c',
                                        'Date de publication',
                                    )}
                                </Label>
                                <Input
                                    id="published_at"
                                    type="date"
                                    value={formData.published_at}
                                    onChange={(e) =>
                                        updateField(
                                            'published_at',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError message={errors.published_at} />
                            </div>
                        </div>
                    ) : null}
                </div>
            </div>

            <div className="flex justify-end gap-3">
                <Button type="button" variant="outline" asChild>
                    <Link href={cancelHref}>
                        {uiText('ui.components.text_46ad3916f6a0', 'Annuler')}
                    </Link>
                </Button>
                <Button type="submit" disabled={processing}>
                    <Save className="size-4" aria-hidden />
                    {processing
                        ? uiText(
                              'ui.components.text_3cea1e964cdc',
                              'Enregistrement...',
                          )
                        : submitLabel}
                </Button>
            </div>
        </form>
    );
}
