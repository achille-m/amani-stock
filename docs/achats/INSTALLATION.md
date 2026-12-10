# Installation et dépendances

Cible : Perfex CRM 3.4.1, PHP compatible avec Perfex, MySQL/MariaDB InnoDB. Tests automatisés exécutés sur PHP 8.2 et MariaDB 10.11. Aucun paquet Composer supplémentaire n'est nécessaire.

1. Sauvegarder la base et travailler sur une copie de test de Perfex.
2. Remplacer `modules/amani_stock` par le contenu de **amani_stock-1.0.1.zip**. Dans Configuration → Modules, lancer la mise à jour de base du module si Perfex la propose, puis vérifier que STOCK est actif. La migration 1.0.1 n'effectue aucune écriture de soldes ni modification de schéma.
3. Extraire **amani_purchases-1.0.0.zip** dans `modules/amani_purchases` (vérifier la présence de `amani_purchases.php` directement dans ce dossier).
4. Activer AMANI ACHATS dans Configuration → Modules. Les tables `PREFIXamani_purchases_*` sont créées à l'activation. Aucune règle métier ni facture n'est créée automatiquement.
5. Vérifier la devise de base, le catalogue d'articles et les collaborateurs actifs.
6. Configurer les droits et les circuits en suivant le guide d'utilisation. Au moins deux comptes distincts sont nécessaires.
7. Effectuer la recette complète, avec les deux modules actifs, avant usage réel.

ACHATS peut être activé sans STOCK pour préparer les demandes/commandes. Les réceptions sont bloquées tant que STOCK 1.0.1 n'est pas disponible et actif. Les deux modules doivent employer la même connexion à la même base pour garantir l'atomicité des réceptions.

Conserver la protection CSRF native de Perfex et ne pas exclure les nouvelles routes. Ne pas placer de configuration, licence ou sauvegarde client dans le dépôt public. Désactiver ACHATS conserve toutes ses tables ; aucun mécanisme de purge des données n'est fourni.

Les droits AMANI ACHATS de réception autorisent la création de l'entrée de stock associée, même si le collaborateur ne possède pas le droit de création manuelle dans STOCK. Attribuer Consultation STOCK pour lui permettre d'ouvrir le bon AST lié.

Le stock reste distinct du stockage AMANI POS : l'intégration ACHATS → STOCK ne synchronise pas les ventes POS.
