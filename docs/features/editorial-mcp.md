# MCP éditorial Super Sécurité

## Serveur

- Endpoint distant : `/mcp/editorial`
- Authentification : `Authorization: Bearer <jeton>`
- Jetons : page back-office `/editorial-mcp`, créés et révoqués par un administrateur.
- Le jeton brut n'est affiché qu'à sa création ; seule son empreinte SHA-256 est stockée.

## Outils

| Outil | Accès | Usage |
| --- | --- | --- |
| `editorial_list_content` | Lecture | Recherche les articles et conseils avec statut, tags et SEO. |
| `editorial_get_content` | Lecture | Lit le texte complet et les données SEO par type et slug. |
| `editorial_list_seo_pages` | Lecture | Liste les pages publiques et leur ciblage SEO par langue. |
| `editorial_get_seo_page` | Lecture | Consulte les métadonnées d'une page et ses mots-clés ciblés. |
| `editorial_propose_content_change` | Proposition | Propose la création ou modification d'un article ou conseil. |
| `editorial_propose_seo_page_change` | Proposition | Propose de modifier le SEO d'une page. |
| `editorial_get_proposal_status` | Lecture | Consulte l'état d'une proposition envoyée par le même jeton. |

## Validation humaine

Les mutations sont enregistrées dans `editorial_ai_actions`. Elles ne sont appliquées qu'après approbation d'un administrateur dans `/editorial-mcp`. Une création d'article ou de conseil reste en brouillon après application ; la publication suit le circuit éditorial habituel. Les propositions enregistrent l'outil, la justification IA, les paramètres, l'état précédent, le jeton et les informations de revue. Les actions de suppression et de publication directe ne sont pas exposées.

## SEO éditorial

Articles et conseils acceptent un mot-clé principal et des variantes SEO distincts des tags. Les tags restent des étiquettes de classement. Les positions, impressions et clics sont consultés dans les outils externes et ne font pas partie du MCP.
