# Recette Perfex 3.4.1

À réaliser sur une copie de test : le noyau Perfex exact n'est pas disponible dans le Cloud.

| Scénario | Résultat attendu |
| --- | --- |
| Mettre à jour STOCK 1.0.0 → 1.0.1 | Soldes et historiques inchangés |
| Installer ACHATS puis le réactiver | Tables et menu disponibles, pas de doublons |
| Désactiver STOCK | Réception bloquée, demandes et commandes consultables |
| Accéder avec consultation seule | Lecture possible, mutations refusées |
| Soumettre sans règle | Refus explicite, pas d'approbation automatique |
| Circuit Responsable → Finance | Finance ne peut agir avant Responsable |
| Créateur figurant dans le circuit | Soumission refusée, pas d'auto-approbation |
| Modifier une règle après soumission | Circuit du document inchangé |
| Refuser puis réviser | Motif conservé, circuit complet à recommencer |
| Créer un BC avant approbation DA | Refus |
| Modifier les quantités par rapport à DA | Refus |
| Deux BC actifs pour la même DA | Refus |
| Recevoir 4 sur 10 | Stock +4, reliquat 6, lien BR ↔ AST présent |
| Double soumission d'une réception | Une seule entrée de stock |
| Réceptions concurrentes dépassant le reliquat | Aucun dépassement |
| Facturer plus que reçu | Refus |
| Facture au montant différent du BC | Refus avec explication |
| Deux factures partielles | Somme conforme à la commande |
| Paiement partiel puis solde | Reliquat correct, aucun transfert bancaire |
| Doublon facture ou référence de paiement | Refus |
| Données avec balises HTML | Affichées comme texte |
| POST sans jeton CSRF valide | Rejet par Perfex |
| Impression d'un BC approuvé | Fournisseur, articles, montants et statut lisibles |
| AMANI POS installé en parallèle | Aucune modification de ses factures, caisses ou ventes |

Automatisation : syntaxe PHP/JS, tests métier MariaDB, scénarios de rendu et permissions avec doubles de test Perfex. Ces doubles ne vérifient pas le chargeur réel Perfex, les menus natifs, la protection CSRF du CRM ni les PDF dans le navigateur réel.
