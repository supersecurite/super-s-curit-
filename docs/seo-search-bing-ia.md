# SEO pour Bing et les moteurs de réponse IA

## Ce que fait déjà le site

- Le `robots.txt` public expose le sitemap et autorise les pages publiques aux crawlers généraux et à plusieurs crawlers IA.
- `OAI-SearchBot` est déjà autorisé pour la recherche ChatGPT. `GPTBot` l’est aussi : c’est un choix séparé concernant l’exploration de pages pouvant servir à l’entraînement des modèles OpenAI. `ChatGPT-User` correspond à des visites déclenchées par un utilisateur et ne remplace pas le crawler de recherche.
- Bing n’avait pas de groupe dédié dans `robots.txt`. V2 ajoute `bingbot` et `BingPreview` aux agents qui reçoivent explicitement les mêmes règles d’accès aux pages publiques que les autres crawlers.
- Les pages de marketing sont rendues côté serveur, un bon point pour les systèmes qui récupèrent d’abord le HTML.

## Actions recommandées

1. **Bing Webmaster Tools** : vérifier la propriété du domaine, soumettre `https://supersecurite.com/sitemap.xml`, puis surveiller l’état du sitemap, les diagnostics de crawl et l’outil d’inspection d’URL. Enregistrer aussi la fiche Bing Places avec les informations de l’établissement cohérentes avec le site.
2. **IndexNow** : générer une clé propre au domaine, publier le fichier `<clé>.txt` à la racine du site, puis notifier les URLs canoniques lors de la publication, modification éditoriale substantielle ou suppression d’un article/conseil. Envoyer uniquement les changements réels, idéalement depuis une tâche en file d’attente après validation CMS. Un succès IndexNow confirme la réception de l’URL, pas son indexation.
3. **ChatGPT Search** : garder `OAI-SearchBot` autorisé. Le robots actuel autorise également `GPTBot`; maintenir ou bloquer ce dernier selon la préférence de l’entreprise concernant l’usage pour l’entraînement. Changer `GPTBot` seul ne doit pas servir à bloquer la recherche ChatGPT.
4. **Autres assistants** : garder `ClaudeBot` et `PerplexityBot` autorisés si l’objectif est la découverte par leurs systèmes. Les accès déclenchés par un utilisateur sont distincts des crawls d’indexation; ne pas confondre les user-agents dans les rapports serveur.
5. **Qualité des réponses/citations** : écrire des pages de service factuelles, faciles à extraire, avec une zone desservie vérifiable, des procédures précises, coordonnées cohérentes et preuves originales (missions, références autorisées, équipe, expérience). Afficher l’auteur ou le relecteur métier des conseils et les dates de mise à jour réelles.
6. **Google AI Overviews / AI Mode** : laisser `Googlebot` accéder aux pages publiques. `Google-Extended` concerne des usages Google distincts et ne remplace pas Googlebot pour Search; les réglages de visibilité Search generative AI se gèrent aussi dans Search Console.

## Point constaté pendant la visite de production

Le sitemap public contenait 188 URLs au moment du contrôle, notamment les trois versions de `/carrieres/merci`. Cette page de confirmation ne doit pas être proposée à l’indexation. Le dépôt V2 déclare `noindex` pour cette route, mais le HTML public observé renvoyait un robots meta `index, follow`. Le correctif V2 exclut les pages `noindex` du sitemap pour chaque locale; après déploiement, vérifier que la balise robots en production affiche elle aussi `noindex, nofollow` et que les URLs de confirmation ne figurent plus dans le sitemap. Un fichier robots.txt ne désindexe pas une URL déjà connue : le `noindex` doit rester accessible au crawler.

## Mesure

- Dans Bing Webmaster Tools : impressions, clics, couverture d’index, problèmes de crawl, rapports IndexNow et, si activé dans le compte, AI Performance pour les citations dans Copilot et les réponses générées.
- Dans les logs : distinguer les crawlers confirmés par leurs plages IP publiées ou par les méthodes de vérification du fournisseur; ne pas faire confiance au seul user-agent déclaré.
- Dans les rapports JSON mensuels : conserver les dimensions page, requête, pays et appareil; ajouter séparément les données disponibles depuis Bing Webmaster Tools et les citations IA, sans les mélanger aux clics Search Console.
- `llms.txt` peut être envisagé comme fichier d’orientation lisible, mais ne pas lui attribuer de gain de classement ou de citation garanti. La priorité est l’accès crawlable, les pages canoniques, les faits vérifiables et le maillage interne.

## Références

- [OpenAI — Overview of OpenAI crawlers](https://developers.openai.com/api/docs/bots)
- [Bing Webmaster Blog — Keeping content discoverable with sitemaps in AI powered search](https://blogs.bing.com/webmaster/2025/7/Keeping-Content-Discoverable-with-Sitemaps-in-AI-Powered-Search/)
- [Bing Webmaster Blog — AI Performance in Bing Webmaster Tools](https://blogs.bing.com/webmaster/2026/2/Introducing-AI-Performance-in-Bing-Webmaster-Tools-Public-Preview/)
- [IndexNow — Documentation](https://www.indexnow.org/documentation)
- [Google Search Central — Generative AI controls](https://developers.google.com/search/docs/fundamentals/gen-ai-controls)
