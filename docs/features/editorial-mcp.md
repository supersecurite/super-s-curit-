# MCP éditorial Super Sécurité

## Serveur

- Endpoint distant : `/mcp/editorial`
- Authentification standard : `Authorization: Bearer <jeton>` ; compatibilité aussi avec l'en-tête `X-MCP-Token` et les paramètres query `token`, `api_key`, `apiKey`, `key`, `access_token` ou `mcp_token` pour les clients qui ne savent pas envoyer d'en-tête.
- Jetons : page back-office `/editorial-mcp`, créés et révoqués individuellement par un administrateur. Plusieurs connexions sont possibles ; chacune possède un provider (par exemple `ChatGPT`), un nom d'utilisateur ou d'instance (par exemple `Aristide`), un propriétaire créateur, un aperçu et un état de révocation.
- Le jeton brut n'est affiché qu'à sa création ; seule son empreinte SHA-256 est stockée.
- La page de gestion permet de copier l'URL, l'en-tête Bearer, une configuration JSON et une URL avec jeton. L'URL avec jeton est un secret d'accès ; préfère l'en-tête Bearer lorsque le client le permet.
- Une suppression de connecteur exige de retaper exactement `provider · nom`. Le jeton est supprimé immédiatement ; l'historique des propositions reste conservé.

## Outils

| Outil | Accès | Usage |
| --- | --- | --- |
| `editorial_list_content` | Lecture | Recherche les articles et conseils avec statut, tags et SEO. |
| `editorial_get_content` | Lecture | Lit le texte complet et les données SEO par type et slug. |
| `editorial_list_seo_pages` | Lecture | Liste les pages publiques et leur ciblage SEO par langue. |
| `editorial_get_seo_page` | Lecture | Consulte les métadonnées d'une page et ses mots-clés ciblés. |
| `editorial_propose_content_change` | Proposition | Propose la création ou modification d'un article ou conseil. |
| `editorial_propose_seo_page_change` | Proposition | Propose de modifier le SEO d'une page. |
| `editorial_propose_seo_pages_batch_change` | Proposition | Propose des réglages personnalisés pour plusieurs pages dans une validation groupée. |
| `editorial_get_proposal_status` | Lecture | Consulte l'état d'une proposition envoyée par le même jeton. |

## Validation humaine

Les mutations sont enregistrées dans `editorial_ai_actions`. Elles ne sont appliquées qu'après approbation d'un administrateur dans `/editorial-mcp`. Une création d'article ou de conseil reste en brouillon après application ; la publication suit le circuit éditorial habituel. Les propositions enregistrent l'outil, la justification IA, les paramètres, l'état précédent, le jeton et les informations de revue. Les actions de suppression et de publication directe ne sont pas exposées.

Pour une optimisation groupée, l'outil `editorial_propose_seo_pages_batch_change` reçoit `pages_json`, un tableau JSON de pages. Chaque entrée indique son propre `path`, `locale` et ses champs SEO ; les titres et mots-clés peuvent donc rester distincts d'une page à l'autre. Une seule modification concurrente sur une page ciblée fait échouer toute l'application groupée, afin d'éviter une mise à jour partielle.

Exemple de `pages_json` :

```json
[
  {
    "path": "/entreprise",
    "locale": "fr",
    "seo_title": "Gardiennage d'entreprise à Conakry | Super Sécurité",
    "seo_description": "Sécurisez vos bureaux et vos équipes avec des agents formés à Conakry.",
    "primary_keyword": "gardiennage entreprise Conakry",
    "related_keywords": "sécurité bureaux, agent de sécurité entreprise"
  },
  {
    "path": "/residence",
    "locale": "fr",
    "seo_title": "Gardiennage de résidence à Conakry | Super Sécurité",
    "primary_keyword": "gardiennage résidence Conakry"
  }
]
```

## SEO éditorial

Articles et conseils acceptent un mot-clé principal et des variantes SEO distincts des tags. Les tags restent des étiquettes de classement. Les positions, impressions et clics sont consultés dans les outils externes et ne font pas partie du MCP.
