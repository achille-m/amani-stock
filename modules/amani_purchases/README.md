# AMANI ACHATS 1.0.0

Module autonome destiné à Perfex CRM 3.4.1 : fournisseurs, demandes d'achat, circuits par montant, commandes approuvées, réceptions partielles, rapprochement des factures et suivi des paiements déjà effectués.

**Version de développement : tester sur une copie de Perfex avant production.** Le moteur est testé sur MariaDB ; les tests des vues et contrôleurs simulent les helpers Perfex. La recette dans votre installation 3.4.1 reste nécessaire.

## Installer

1. Sauvegarder et utiliser une copie de test du CRM.
2. Copier le dossier `amani_purchases` dans `modules/amani_purchases`.
3. Activer AMANI ACHATS dans Configuration → Modules.
4. Installer/mettre à jour et activer **AMANI STOCK 1.0.1** avant toute réception. Sa mise à jour ne modifie pas les soldes existants.
5. Attribuer les permissions AMANI ACHATS aux collaborateurs.
6. Avec un administrateur, configurer un palier de validation à partir de zéro pour les demandes, puis pour les commandes. Nommer les validateurs dans l'ordre.

Il faut au moins deux collaborateurs distincts : personne ne peut valider son propre document, administrateur inclus. Les validateurs doivent avoir les permissions Consultation et Validation. Les nouvelles règles ne changent pas les documents déjà soumis.

## Parcours

Créer un fournisseur → créer et soumettre une demande → approuver les étapes → créer une commande depuis la demande approuvée → soumettre et approuver la commande → réceptionner les quantités acceptées → enregistrer la facture rapprochée → enregistrer les paiements déjà effectués.

Une réception crée et valide automatiquement une entrée AMANI STOCK au prix HT de la commande. **Ne pas refaire une entrée manuelle pour ces mêmes marchandises.** Une panne annule l'ensemble de la réception et de son entrée en stock.

Le module utilise la devise de base Perfex uniquement. Les lignes des commandes respectent les articles et quantités de la demande approuvée. Une demande fournit une commande active. Les prix négociés sont validés dans le circuit de la commande.

## Limites

Les permissions sont globales, sans cloisonnement par service ou entrepôt. Pas d'envoi automatique au fournisseur, de mouvement bancaire, d'écriture comptable ou de synchronisation des ventes AMANI POS. Pas encore de demandes de devis, comparatif d'offres, enveloppes budgétaires, frais d'approche, multi-devises, retours, avoirs, avances ou correction des factures/paiements validés. Ne pas changer la devise de base après le début des opérations sans migration.

Les bons s'impriment via le navigateur. Les factures et paiements enregistrés sont conservés sans modification dans cette version : vérifier avant validation. Le rapprochement exige les prix/taxes de la commande et un total exact, sans tolérance commerciale.

Les guides complets sont dans `docs/achats` du dépôt.
