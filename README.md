# AMANI STOCK et AMANI ACHATS

**Nouveau : [AMANI ACHATS](modules/amani_purchases/README.md)** — fournisseurs, demandes, validations, commandes, réceptions intégrées, factures et paiements enregistrés. [Installation](docs/achats/INSTALLATION.md) · [Guide pas à pas](docs/achats/UTILISATION.md). Les réceptions nécessitent STOCK **1.0.1**.

Module autonome de gestion de stock, destiné à **Perfex CRM 3.4.1**. Développé à partir de l'analyse du module AMANI POS 0.3.1 fourni pour ce projet : conventions de modules Perfex, articles du catalogue `items`, entrepôts, mouvements et coût moyen pondéré.

**Versions de développement : STOCK 1.0.1 et ACHATS 1.0.0. Installer en environnement de test avant production.** Le moteur et ses transactions sont vérifiés sur MariaDB ; le noyau propriétaire Perfex 3.4.1 n'est pas inclus et la recette dans Perfex reste à réaliser.

## Fonctionnalités

- Création et modification d'entrepôts, codes uniques et archivage contrôlé.
- Articles du catalogue Perfex, unités et quatre décimales pour les quantités/coûts.
- Bons d'entrée, sortie et transfert multi-articles (100 articles distincts maximum).
- Cycle brouillon → validation, annulation motivée des brouillons, bons validés immuables.
- Transferts immédiats, atomiques : débit source et crédit destination dans la même transaction.
- Inventaires partiels, comptages à zéro explicites, écarts et refus d'un comptage périmé.
- Stock négatif interdit, doubles validations sans double mouvement, verrouillage des opérations simultanées.
- Coût moyen pondéré à l'entrée ; sorties au coût moyen ; transferts au coût de l'entrepôt source.
- Valorisation actuelle dans la devise de base de Perfex, seuils par article/entrepôt, tableau de bord.
- Journal filtrable et paginé, exports CSV et bons imprimables via le navigateur, y compris en PDF.
- Droits dédiés de consultation, création, validation, gestion d'entrepôts/seuils et export.
- Historique des actions et reprise initiale facultative depuis AMANI POS, réservés aux administrateurs.
- Français et anglais ; aucun changement du noyau, des factures ou des caisses Perfex.

## AMANI POS : coexistence et reprise

Les deux modules ont des noms, routes, permissions et tables distincts. AMANI STOCK utilise le même catalogue d'articles Perfex ; il ne remplace pas les écrans POS.

La reprise copie **une seule fois** les entrepôts et soldes courants POS dans un module vide, avec bons d'ouverture et mouvements. Les tables POS sont seulement lues. Mettre les opérations POS en pause pendant la copie et contrôler les soldes ensuite.

**Cette version ne synchronise pas les ventes et livraisons POS en temps réel.** Les deux stocks sont indépendants après la copie. Pour exploiter les mêmes marchandises simultanément, prévoir une intégration dédiée qui fera passer les écritures POS par un moteur de stock commun. Ne pas activer deux gestions indépendantes pour le même stock réel.

## Installer

Voir [le guide d'installation](docs/INSTALLATION.md) et [la recette Perfex](docs/RECETTE.md).

Copier uniquement `modules/amani_stock` dans le dossier `modules` de Perfex. Activer **AMANI STOCK** dans Configuration → Modules, puis attribuer les permissions aux collaborateurs.

Le code de Perfex, sa configuration, les données clients et l'archive POS d'origine ne sont pas publiés dans ce dépôt.

## Tests

Docker et Node.js sont nécessaires pour reproduire les tests automatisés :

```bash
docker build -t amani-stock-test -f tests/Dockerfile .
docker run -d --name amani-stock-db -e MARIADB_ALLOW_EMPTY_ROOT_PASSWORD=1 -e MARIADB_DATABASE=amani_test mariadb:10.11
# Attendre que la base soit prête :
docker exec amani-stock-db healthcheck.sh --connect --innodb_initialized
bash tests/run.sh
node --check modules/amani_stock/assets/stock.js
```

La base n'expose aucun port sur l'hôte. Le mot de passe vide est limité à ce conteneur de test jetable, jamais à une installation Perfex. Les tests utilisent des tables préfixées `asttest_` qu'ils suppriment en fin d'exécution. `tests/run.sh` cible le socket Docker local de l'environnement Cloud ; adaptez ce paramètre si Docker Desktop utilise un autre contexte.

`tests/integration.php` exécute les opérations réelles sur MariaDB avec un adaptateur du sous-ensemble de l'API CodeIgniter employé. `tests/views.php` et `tests/permissions.php` utilisent des simulations minimales des helpers/contrôleurs Perfex ; ils ne constituent pas une recette du CRM complet.

Nettoyage des seuls conteneurs de test : `docker rm -fv amani-stock-db`.

## Limites de cette version

Les droits sont globaux pour tous les entrepôts et incluent la visibilité des coûts. Pas de restriction par entrepôt, synchronisation POS en direct, lots/péremptions, numéros de série, réservation, transit avec réception différée, commandes fournisseur, conversion d'unités ni écritures comptables automatiques. L'export du journal est limité à 10 000 mouvements par requête ; réduire les dates si nécessaire. L'interface affiche les 200 dernières actions d'audit, sans purger le reste.

La date du bon sert au classement et aux filtres. Le coût moyen est calculé **dans l'ordre réel de validation** ; antidater un bon ne recalcule pas l'historique. Ne pas changer la devise de base après avoir enregistré des stocks sans procédure de migration.

Voir [l'architecture et les choix métier](docs/ARCHITECTURE.md).
