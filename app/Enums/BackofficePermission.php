<?php

namespace App\Enums;

enum BackofficePermission: string
{
    case DashboardView = 'dashboard.view';

    case McpManage = 'mcp.manage';

    case ArticlesView = 'articles.view';
    case ArticlesCreate = 'articles.create';
    case ArticlesUpdate = 'articles.update';
    case ArticlesUpdateAny = 'articles.update_any';
    case ArticlesDelete = 'articles.delete';
    case ArticlesDeleteAny = 'articles.delete_any';
    case ArticlesApprove = 'articles.approve';
    case ArticlesFeature = 'articles.feature';

    case ConseilsView = 'conseils.view';
    case ConseilsCreate = 'conseils.create';
    case ConseilsUpdate = 'conseils.update';
    case ConseilsUpdateAny = 'conseils.update_any';
    case ConseilsDelete = 'conseils.delete';
    case ConseilsDeleteAny = 'conseils.delete_any';
    case ConseilsApprove = 'conseils.approve';
    case ConseilsFeature = 'conseils.feature';

    case GalleryImagesView = 'gallery_images.view';
    case GalleryImagesCreate = 'gallery_images.create';
    case GalleryImagesUpdate = 'gallery_images.update';
    case GalleryImagesDelete = 'gallery_images.delete';

    case GalleryVideosView = 'gallery_videos.view';
    case GalleryVideosCreate = 'gallery_videos.create';
    case GalleryVideosUpdate = 'gallery_videos.update';
    case GalleryVideosDelete = 'gallery_videos.delete';

    case AnalyticsView = 'analytics.view';

    case AccessLogsView = 'access_logs.view';

    case AgentApplicationsView = 'agent_applications.view';
    case AgentApplicationsUpdate = 'agent_applications.update';

    case JobOffersView = 'job_offers.view';
    case JobOffersCreate = 'job_offers.create';
    case JobOffersUpdate = 'job_offers.update';
    case JobOffersDelete = 'job_offers.delete';

    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersDelete = 'users.delete';

    case PartnersView = 'partners.view';
    case PartnersCreate = 'partners.create';
    case PartnersUpdate = 'partners.update';
    case PartnersDelete = 'partners.delete';

    case MarketingClientsView = 'marketing_clients.view';
    case MarketingClientsCreate = 'marketing_clients.create';
    case MarketingClientsUpdate = 'marketing_clients.update';
    case MarketingClientsDelete = 'marketing_clients.delete';
    case MarketingClientsImport = 'marketing_clients.import';

    case MarketingCampaignsView = 'marketing_campaigns.view';
    case MarketingCampaignsCreate = 'marketing_campaigns.create';
    case MarketingCampaignsUpdate = 'marketing_campaigns.update';
    case MarketingCampaignsDelete = 'marketing_campaigns.delete';
    case MarketingCampaignsSend = 'marketing_campaigns.send';

    public function feature(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    public function action(): string
    {
        return explode('.', $this->value, 2)[1];
    }

    public function groupLabel(): string
    {
        return match ($this->feature()) {
            'dashboard' => 'Tableau de bord',
            'mcp' => 'MCP editorial',
            'articles' => 'Actualités',
            'conseils' => 'Conseils de sécurité',
            'gallery_images' => 'Galerie photos',
            'gallery_videos' => 'Galerie vidéos',
            'analytics' => 'Analytics',
            'access_logs' => 'Journal d\'accès',
            'agent_applications' => 'Candidatures agents',
            'job_offers' => 'Offres d\'emploi',
            'users' => 'Utilisateurs',
            'partners' => 'Partenaires',
            'marketing_clients' => 'Marketing — clients',
            'marketing_campaigns' => 'Marketing — campagnes',
            default => $this->feature(),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'Consulter',
            self::McpManage => 'Gerer MCP : connecteurs, outils et propositions',

            self::ArticlesView, self::ConseilsView,
            self::GalleryImagesView, self::GalleryVideosView,
            self::AnalyticsView, self::AccessLogsView, self::AgentApplicationsView,
            self::JobOffersView,
            self::UsersView, self::PartnersView,
            self::MarketingClientsView, self::MarketingCampaignsView => 'Consulter',

            self::ArticlesCreate, self::ConseilsCreate,
            self::GalleryImagesCreate, self::GalleryVideosCreate,
            self::UsersCreate, self::PartnersCreate, self::JobOffersCreate,
            self::MarketingClientsCreate, self::MarketingCampaignsCreate => 'Créer',

            self::ArticlesUpdate, self::ConseilsUpdate,
            self::GalleryImagesUpdate, self::GalleryVideosUpdate,
            self::UsersUpdate, self::PartnersUpdate,
            self::AgentApplicationsUpdate, self::JobOffersUpdate,
            self::MarketingClientsUpdate, self::MarketingCampaignsUpdate => 'Modifier',

            self::ArticlesUpdateAny, self::ConseilsUpdateAny => 'Modifier tout le contenu',

            self::ArticlesDelete, self::ConseilsDelete,
            self::GalleryImagesDelete, self::GalleryVideosDelete,
            self::UsersDelete, self::PartnersDelete, self::JobOffersDelete,
            self::MarketingClientsDelete, self::MarketingCampaignsDelete => 'Supprimer',

            self::ArticlesDeleteAny, self::ConseilsDeleteAny => 'Supprimer tout le contenu',

            self::ArticlesApprove, self::ConseilsApprove => 'Approuver et publier',

            self::ArticlesFeature, self::ConseilsFeature => 'Mettre en avant',

            self::MarketingClientsImport => 'Importer',

            self::MarketingCampaignsSend => 'Envoyer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::DashboardView => 'Accéder au tableau de bord.',
            self::McpManage => 'Gerer les connecteurs MCP, les outils et les propositions IA.',

            self::ArticlesView => 'Voir la liste des actualités dans le backoffice.',
            self::ArticlesCreate => 'Rédiger de nouvelles actualités.',
            self::ArticlesUpdate => 'Modifier ses propres actualités.',
            self::ArticlesUpdateAny => 'Modifier toutes les actualités, quel que soit l\'auteur.',
            self::ArticlesDelete => 'Supprimer ses propres actualités non publiées.',
            self::ArticlesDeleteAny => 'Supprimer n\'importe quelle actualité.',
            self::ArticlesApprove => 'Approuver, rejeter et changer le statut de publication.',
            self::ArticlesFeature => 'Mettre une actualité en avant sur le site.',

            self::ConseilsView => 'Voir la liste des conseils dans le backoffice.',
            self::ConseilsCreate => 'Rédiger de nouveaux conseils.',
            self::ConseilsUpdate => 'Modifier ses propres conseils.',
            self::ConseilsUpdateAny => 'Modifier tous les conseils, quel que soit l\'auteur.',
            self::ConseilsDelete => 'Supprimer ses propres conseils non publiés.',
            self::ConseilsDeleteAny => 'Supprimer n\'importe quel conseil.',
            self::ConseilsApprove => 'Approuver, rejeter et changer le statut de publication.',
            self::ConseilsFeature => 'Mettre un conseil en avant sur le site.',

            self::GalleryImagesView => 'Voir les photos de la galerie.',
            self::GalleryImagesCreate => 'Ajouter des photos à la galerie.',
            self::GalleryImagesUpdate => 'Modifier les photos existantes.',
            self::GalleryImagesDelete => 'Supprimer des photos de la galerie.',

            self::GalleryVideosView => 'Voir les vidéos de la galerie.',
            self::GalleryVideosCreate => 'Ajouter des vidéos YouTube.',
            self::GalleryVideosUpdate => 'Modifier les vidéos existantes.',
            self::GalleryVideosDelete => 'Supprimer des vidéos de la galerie.',

            self::AnalyticsView => 'Consulter les statistiques de visites.',

            self::AccessLogsView => 'Consulter le journal d\'accès et l\'historique des actions backoffice.',

            self::AgentApplicationsView => 'Voir les candidatures agents.',
            self::AgentApplicationsUpdate => 'Traiter et mettre à jour les candidatures.',

            self::JobOffersView => 'Voir les offres d\'emploi Carrières.',
            self::JobOffersCreate => 'Créer des offres d\'emploi.',
            self::JobOffersUpdate => 'Modifier et activer/désactiver des offres d\'emploi.',
            self::JobOffersDelete => 'Supprimer des offres d\'emploi.',

            self::UsersView => 'Voir la liste des utilisateurs.',
            self::UsersCreate => 'Créer de nouveaux comptes.',
            self::UsersUpdate => 'Modifier les comptes et leurs permissions.',
            self::UsersDelete => 'Supprimer des comptes utilisateurs.',

            self::PartnersView => 'Voir la liste des partenaires.',
            self::PartnersCreate => 'Ajouter de nouveaux partenaires.',
            self::PartnersUpdate => 'Modifier les partenaires existants.',
            self::PartnersDelete => 'Supprimer des partenaires.',

            self::MarketingClientsView => 'Voir les contacts et listes marketing.',
            self::MarketingClientsCreate => 'Créer des contacts marketing.',
            self::MarketingClientsUpdate => 'Modifier les contacts marketing.',
            self::MarketingClientsDelete => 'Supprimer des contacts marketing.',
            self::MarketingClientsImport => 'Importer des contacts (CSV).',

            self::MarketingCampaignsView => 'Voir les campagnes e-mail et WhatsApp.',
            self::MarketingCampaignsCreate => 'Créer des campagnes marketing.',
            self::MarketingCampaignsUpdate => 'Modifier les campagnes marketing.',
            self::MarketingCampaignsDelete => 'Supprimer des campagnes marketing.',
            self::MarketingCampaignsSend => 'Lancer l\'envoi d\'une campagne.',
        };
    }

    /**
     * @return list<self>
     */
    public static function forFeature(string $feature): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $permission): bool => $permission->feature() === $feature,
        ));
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<array{key: string, label: string, permissions: list<array{value: string, label: string, description: string}>}>
     */
    public static function groupedOptions(): array
    {
        $groups = [];

        foreach (self::cases() as $permission) {
            $feature = $permission->feature();

            if (! isset($groups[$feature])) {
                $groups[$feature] = [
                    'key' => $feature,
                    'label' => $permission->groupLabel(),
                    'permissions' => [],
                ];
            }

            $groups[$feature]['permissions'][] = [
                'value' => $permission->value,
                'label' => $permission->label(),
                'description' => $permission->description(),
            ];
        }

        return array_values($groups);
    }

    /**
     * @return list<self>
     */
    public static function expandLegacy(string $legacy): array
    {
        return match ($legacy) {
            'dashboard' => [self::DashboardView],
            'articles' => self::forFeature('articles'),
            'conseils' => self::forFeature('conseils'),
            'gallery_images' => self::forFeature('gallery_images'),
            'gallery_videos' => self::forFeature('gallery_videos'),
            'analytics' => [self::AnalyticsView],
            'access_logs' => [self::AccessLogsView],
            'agent_applications' => self::forFeature('agent_applications'),
            'job_offers' => self::forFeature('job_offers'),
            'users' => self::forFeature('users'),
            'partners' => self::forFeature('partners'),
            'marketing_clients' => self::forFeature('marketing_clients'),
            'marketing_campaigns' => self::forFeature('marketing_campaigns'),
            'marketing' => [
                ...self::forFeature('marketing_clients'),
                ...self::forFeature('marketing_campaigns'),
            ],
            'content_approval' => [
                self::ArticlesApprove,
                self::ArticlesFeature,
                self::ArticlesUpdateAny,
                self::ArticlesDeleteAny,
                self::ConseilsApprove,
                self::ConseilsFeature,
                self::ConseilsUpdateAny,
                self::ConseilsDeleteAny,
            ],
            default => self::tryFrom($legacy) !== null ? [self::from($legacy)] : [],
        };
    }

    /**
     * @return list<self>
     */
    public static function contributorDefaults(): array
    {
        return [
            self::DashboardView,
            self::ArticlesView,
            self::ArticlesCreate,
            self::ArticlesUpdate,
            self::ArticlesDelete,
            self::ConseilsView,
            self::ConseilsCreate,
            self::ConseilsUpdate,
            self::ConseilsDelete,
        ];
    }

    /**
     * Permissions par défaut du rôle commercial (ADR-0001).
     *
     * @return list<self>
     */
    public static function commercialDefaults(): array
    {
        return [
            self::DashboardView,
            ...self::forFeature('marketing_clients'),
            ...self::forFeature('marketing_campaigns'),
        ];
    }
}
