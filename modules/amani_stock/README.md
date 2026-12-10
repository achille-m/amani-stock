# AMANI STOCK 1.0.1 — version de développement

Cible : Perfex CRM 3.4.1. Copier ce dossier sous `modules/amani_stock`, activer le module puis configurer les permissions des collaborateurs. Installer d'abord sur une copie de test de Perfex.

Créer des entrepôts, utiliser les articles du catalogue Perfex, créer des bons puis les valider. La validation met à jour le stock ; les brouillons ne le modifient pas. Les comptages vides sont ignorés ; un zéro explicite est comptabilisé. Les coûts utilisent la devise de base du CRM. Les droits donnent accès à tous les entrepôts.

La reprise AMANI POS est facultative, réservée aux administrateurs, et nécessite un module vide et une pause des opérations POS. Elle copie les soldes une fois, sans modifier POS. Aucune synchronisation des ventes POS ultérieures n'est réalisée. Ne pas gérer les mêmes marchandises dans deux stocks indépendants.

Les guides détaillés d'installation, de recette et de validation sont dans le dossier `docs` du dépôt AMANI STOCK. La recette sur le noyau Perfex 3.4.1 reste à effectuer avant utilisation en production.
