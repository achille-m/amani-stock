# Architecture du module achats

## Documents et validations

Les demandes et commandes ont les statuts brouillon, en validation, approuvé, refusé et annulé. Seul le créateur peut modifier/soumettre ses brouillons et réviser ses documents refusés. Un document approuvé est immuable. Les règles par type et seuil TTC sont sélectionnées à la soumission et copiées dans les étapes du document. Aucun circuit implicite, aucune auto-approbation ni contournement administrateur.

Les droits sont contrôlés dans les routes ; le service vérifie les transitions, la propriété et l'identité du validateur courant. Les listes sont globales : aucune isolation par département ou entrepôt dans cette version. Les routes mutantes sont en POST et les formulaires utilisent la protection CSRF Perfex. Les données rendues sont échappées.

Une demande approuvée fournit une seule commande non annulée, avec les mêmes articles/quantités. L'exclusion est protégée par le verrou du document source. La commande comporte les prix négociés et un instantané du fournisseur ; elle possède son propre circuit.

## Réceptions atomiques

La commande est verrouillée avant vérification des reliquats. Les réceptions partielles s'appuient sur les quantités acceptées. Le service d'achat coordonne une seule transaction qui crée/valide le bon STOCK, la réception, les lignes et les compteurs. AMANI STOCK 1.0.1 expose une option interne `transaction_owner=false` : les méthodes de stock exécutent leurs validations/verrous, tandis que le coordinateur gère le commit/rollback. Ne jamais utiliser cette option sans transaction externe sur la même connexion.

Une clé de formulaire rend la réception idempotente. Les verrous de commande et d'entrepôt empêchent les doubles réceptions excessives et les incohérences avec les autres opérations stock. Les tests injectent une panne après l'écriture de stock et vérifient le rollback complet.

## Factures et règlements

Le rapprochement compare les quantités reçues et non facturées, les prix/taxes approuvés et le total réel saisi. Les montants sont arrondis à 2 décimales ; quantités et prix utilisent jusqu'à 4 décimales. Les factures partielles calculent leur montant par différence d'arrondis cumulés afin de se raccorder au total de commande.

La devise est celle de base de Perfex et est figée sur chaque document. Un changement ultérieur de devise bloque les opérations sur les anciens documents. Cette version ne traite pas les devises à trois décimales, remises, frais d'approche, taxes composées ou multi-devises. Le coût de stock est le prix HT : vérifier que cette règle correspond à la politique de valorisation de l'entreprise.

Le numéro de facture est unique par fournisseur. Le service verrouille la facture avant enregistrement d'un paiement, bloque les dépassements du solde et les références dupliquées par facture/mode. Les paiements sont un registre des règlements déjà effectués, sans intégration bancaire, autorisation de paiement, mouvement de caisse ou écriture comptable.

## Conservation et limites

La révision conserve les anciennes données et décisions dans l'audit avant réinitialisation des étapes. Les factures, paiements et réceptions validés n'ont pas encore de circuit de correction/avoir/retour ; une recette métier est indispensable avant exploitation. Il n'y a pas encore de délégation de validation, de réaffectation d'une étape en cours, de gestion d'absence, de demandes de prix, de comparaison d'offres ou de contrôle d'enveloppes budgétaires.

Cette première version couvre le parcours opérationnel décrit dans `UTILISATION.md`, sans prétendre remplacer un ERP achats complet ni la comptabilité.
