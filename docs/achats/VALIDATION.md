# Validation du 10 décembre 2026

- **48 contrôles métier ACHATS** sur MariaDB 10.11 / PHP 8.2 : fournisseurs, règles par montant, identité et ordre des validateurs, absence d'auto-approbation, demande préalable, quantités, idempotence, réceptions partielles/concurrentes, rapprochement des factures, paiements partiels et doublons, révision/audit et devise.
- **25 scénarios de rendu ACHATS** avec échappement HTML et variantes de documents, à l'aide de simulations des helpers Perfex.
- **25 contrôles de permissions et méthodes HTTP ACHATS**, avec simulation du contrôleur Perfex.
- **83 contrôles STOCK existants** réussis après ajout de la coordination transactionnelle : 45 métier, 22 rendu et 16 permissions.
- Syntaxe PHP et JavaScript vérifiée.

Total : **181 contrôles automatisés**. Le test métier injecte une erreur SQL après création/validation du bon STOCK : le rollback supprime bien les effets dans les deux modules. Deux processus concurrents vérifient également le respect du reliquat de commande.

Les tests de rendu et permissions ne sont pas des tests dans Perfex réel. Restent à vérifier sur la copie installée : activation, migration STOCK 1.0.1, chargeur de vues, helpers exacts, CSRF natif, langues, navigation et impression. Les sources propriétaires Perfex 3.4.1 n'étaient pas disponibles dans cet environnement.

Aucun fournisseur réel, facture réelle, paiement réel ni stock de production n'a été créé ou modifié pendant ces tests.
