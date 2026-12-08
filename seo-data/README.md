# Donnees SEO facultatives

Les mots-cles cibles de tout le site se gerent dans le back-office, menu « SEO — mots-clés ». Le tableau couvre les pages indexables configurees, les actualites publiees et les conseils publies, avec une fiche par langue. Aucun fichier JSON de mots-cles n'est necessaire.

Pour chaque page, enregistre une requete principale, des variantes, l'intention, la priorite et la prochaine action de contenu. Les suggestions affichees sont des pistes a verifier, sans volume suppose. Les mesures de position, impressions et clics sont saisies manuellement depuis Search Console ou Bing Webmaster Tools; filtre sur la page et la requete principale, puis utilise une fenetre de 28 jours comparable. Chaque date/source conserve un historique.

Les requetes ne sont pas injectees automatiquement dans le texte. Pour agir sur une page, integre le terme naturellement dans le titre/H1, l'introduction et des sous-titres utiles, enrichis la reponse a l'intention et ajoute des liens internes pertinents. Les pages statiques restent a modifier dans le code du site; les articles et conseils publies ont un lien vers leur formulaire.

`template.monthly.json` est un modele facultatif de suivi des resultats mensuels (Google, Bing, analytics, crawl et Core Web Vitals). Il ne sert pas a saisir les mots-cles ni a publier du contenu. Pour l'utiliser, le copier vers `reports/YYYY-MM.json`, remplacer les exemples par des donnees reelles, puis lancer `node scripts/seo-monthly-report.mjs` depuis la racine du depot.

Ne pas traiter les lignes d'exemple comme des resultats reels et ne pas ajouter de donnees personnelles de prospects ou de clients.
