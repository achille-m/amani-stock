# Architecture et règles de stock

## Origine

L'archive fournie `amani_pos.zip` contient AMANI POS **0.3.1** (son README mentionne encore 0.3.0). Le développement reprend sa structure de module Perfex et les concepts de ses modèles/vues stock : entrepôt, catalogue `items`, quantité, coût moyen, entrée, sortie, transfert et comptage. Le code métier est isolé et réécrit pour assurer les transactions, l'audit et le cycle de validation.

Empreinte SHA-256 de l’archive de référence : `91f862df993e4629186c7c273bb88947f33ad0b35dc688c150f7cc48f2ca4860`.

Le module POS d'origine n'est pas modifié ou republié. Il gère aussi factures/PDF, caisses et dépenses qui ne relèvent pas de ce module.

## Stockage

Tables préfixées via `db_prefix()` :

- `amani_stock_warehouses` : codes uniques, identité, adresse, état actif.
- `amani_stock_balances` : quantité, coût moyen, seuil, version ; unicité entrepôt/article.
- `amani_stock_documents` : type, statut, dates, références, auteur et valideur.
- `amani_stock_lines` : articles et unités figés au moment du brouillon, quantités/coûts, snapshot d'inventaire.
- `amani_stock_movements` : variations signées, coût du mouvement, quantité et coût après mouvement.
- `amani_stock_audit` : actions horodatées et collaborateurs.
- `amani_stock_imports` : marqueur de reprise initiale POS.

La création des tables est idempotente et limitée à l'activation ; aucun DDL sur chaque requête. Une future modification du schéma devra utiliser les migrations de modules Perfex avant de changer la version.

## Transactions et concurrence

Toutes les mutations métier sont transactionnelles. La validation verrouille le bon `FOR UPDATE`, puis les entrepôts dans l'ordre de leurs identifiants. La création/édition d'entrepôt et les opérations stock emploient le même verrou d'entrepôt. Chaque solde est lu sous verrou avant son écriture. La granularité entrepôt privilégie la cohérence plutôt que le débit maximal.

Une seconde validation du même bon ne fait rien. Une clé de requête empêche la duplication d'un même formulaire. Les lignes sont uniques par article et bon. Les coûts, quantités et identifiants sont vérifiés côté serveur ; requêtes SQL paramétrées. Les postes standard Perfex utilisent `form_open` et sa protection CSRF. Les mutations sont refusées en GET.

Les inventaires partiels portent la version affichée du solde. Un mouvement ultérieur, même compensé ensuite, modifie cette version et rend le comptage périmé. Un champ vide n'est pas un zéro. Un comptage inchangé est tout de même journalisé.

## Valorisation

Quantités et coûts stockés en DECIMAL(18,4). Les calculs sont arrondis à quatre décimales, valeurs saisies bornées à 100 000 000 ; le moteur emploie l'arithmétique PHP avec arrondi, et n'est pas un moteur comptable en précision arbitraire.

Entrée : `(quantité_avant × coût_moyen_avant + quantité_entrée × coût_entrée) / quantité_après`.

Sortie : coût moyen actuel ; aucun recalcul du coût du stock restant. À épuisement, le coût moyen redevient zéro. Transfert : sortie au coût source, entrée valorisée au même coût, puis nouveau coût moyen destination. Inventaire positif : coût moyen existant, ou coût saisi si le solde antérieur est nul. La valeur actuelle est quantité × coût moyen, exprimée dans la devise de base Perfex.

## Compatibilité POS

Même catalogue d'articles, stockage distinct, aucun hook sur les factures ou le PDF, aucun remplacement de contrôleur POS. L'importeur ne copie que les soldes. Il exige une pause opérationnelle du POS, dont le code source initial ne garantit pas les verrous nécessaires à une utilisation simultanée.

Pour une intégration temps réel, il faut d'abord choisir une autorité unique de stock, adapter les sorties ventes/livraisons et inventaires POS à ce moteur, et migrer les références entrepôts/boutiques. Aucun hook non vérifié n'est supposé disponible dans Perfex ou AMANI POS.

## Périmètre restant à décider avec le métier

Synchronisation POS, restrictions par entrepôt, lots/péremption, séries, réservations, achats fournisseurs, unités convertibles et transferts avec statut en transit/réception sont des extensions distinctes. La recette doit également confirmer les volumes réels d'articles et d'entrepôts ; le catalogue de comptage est chargé entièrement et les comptages sont limités à 100 lignes par bon.
