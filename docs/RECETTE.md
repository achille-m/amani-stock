# Recette dans Perfex 3.4.1

Les tests automatisés du dépôt ne remplacent pas cette recette sur une copie du CRM. La version livrée doit être validée dans cette copie avant déploiement.

| Scénario | Résultat attendu |
| --- | --- |
| Activer puis réactiver le module | Menu présent, aucune erreur, aucune table ou donnée dupliquée |
| Compte sans permission de consultation | Menu absent et accès direct refusé |
| Compte consultation seule | Peut lire ; ne peut créer, valider ou exporter |
| Compte création sans validation | Crée un brouillon ; validation directe refusée |
| POST sans jeton CSRF valide | Requête refusée par Perfex |
| Créer EN01 et EN02 | Codes uniques ; noms/adresses correctement affichés |
| Entrée EN01 : 10 unités à 2 puis 10 à 4 | 20 unités, coût moyen 3, valeur 60 |
| Sortie de 5 unités | 15 unités, coût 3, valeur 45 |
| Transfert de 4 vers EN02 | EN01 = 11, EN02 = 4, valeur globale 45 |
| Sortie supérieure au stock, sur un bon multi-articles | Aucune ligne appliquée, brouillon conservé |
| Deux validations du même bon | Une seule série de mouvements |
| Deux sorties simultanées dépassant le solde | Une seule validée ; stock jamais négatif |
| Inventaire partiel : un champ vide, un champ zéro | Champ vide ignoré ; zéro applique une sortie d'inventaire |
| Modifier le stock entre comptage et validation | Inventaire refusé ; les soldes récents sont conservés |
| Seuil égal au stock courant | Alerte visible |
| Archiver un entrepôt avec stock ou brouillon | Archivage refusé |
| CSV de journal filtré et impression de bon | Bonnes lignes, caractères français, quantités, coûts et auteurs |
| Saisir une balise HTML dans le motif | Affichée comme texte, jamais exécutée |
| Import POS dans un module vide | Codes, quantités et coûts concordent ; bons d'ouverture présents |
| Import POS invalide ou deuxième import | Aucun import partiel ; deuxième reprise refusée |
| Ouvrir les ventes, livraisons et PDF AMANI POS | Fonctionnement initial conservé ; constater que les stocks restent séparés |
| Désactiver le module | Données conservées, autres modules inchangés |

À relever : versions PHP/MySQL, préfixe des tables, langue, devise, rôle utilisé, navigateur, erreurs des journaux Perfex anonymisées. Ne pas publier de licence, identifiants ou données clients.
