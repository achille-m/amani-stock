# Vérifications du 3 décembre 2026

Environnement : PHP 8.2 (image officielle Alpine), MariaDB 10.11, tables InnoDB isolées, Node.js pour la syntaxe JavaScript.

- Syntaxe PHP : fichiers du module et des tests sans erreur.
- Moteur métier : **45 assertions réussies**, incluant coût moyen, transferts, atomicité, doubles soumissions, doubles validations, sorties concurrentes, inventaires périmés, stocks nuls, seuils et reprise POS transactionnelle.
- Rendu des vues : **22 scénarios réussis**, incluant échappement HTML et variantes de type/statut, avec simulation des helpers Perfex.
- Contrôleur : **16 contrôles réussis** de permissions et de refus des mutations GET, avec simulation du contrôleur Perfex.
- JavaScript : syntaxe vérifiée par Node.js.

Les scénarios PHP/MariaDB exécutent les requêtes réelles du service. L'adaptateur de test expose le sous-ensemble nécessaire de l'API base de données CodeIgniter. Le rendu et les permissions sont des tests avec doubles de test ; le noyau Perfex n'a pas été exécuté.

**Non vérifiés ici :** activation dans Perfex 3.4.1, intégration exacte avec ses helpers/chargeur de vues, contrôle CSRF réel du CRM, navigation et impression dans le CRM, compatibilité de l'environnement Windows et tests complets avec le POS installé. Voir `RECETTE.md` et fournir une copie de test privée du CRM pour terminer cette validation.

Les quantités et valeurs de test sont fictives. L'archive source POS n'est pas incluse dans le dépôt public. Le module n'a pas été installé sur un CRM de production et aucune donnée POS réelle n'a été modifiée.
