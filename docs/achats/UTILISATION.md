# Guide pas à pas — AMANI ACHATS

## 1. Préparer les rôles et le circuit

Dans Perfex, configurer les droits AMANI ACHATS de chaque collaborateur. Les accès portent sur l'ensemble des achats et montants.

| Fonction | Droits utiles |
| --- | --- |
| Demandeur | Consultation, création/soumission de ses demandes |
| Acheteur | Consultation, fournisseurs, commandes |
| Responsable / direction | Consultation, validation des étapes attribuées |
| Magasinier | Consultation, réception ; consultation STOCK pour ouvrir le bon associé |
| Comptabilité fournisseur | Consultation, rapprochement factures, enregistrement paiements effectués |
| Administrateur | Configuration des circuits et historique complet |

Un administrateur ouvre **Circuits de validation**. Choisir **Demande d'achat**, saisir un montant minimum de **0**, puis les validateurs dans l'ordre. Enregistrer. Refaire pour **Bon de commande**. Ajouter d'autres paliers selon la politique interne.

Exemple indicatif à adapter : palier 0 avec Responsable puis Finance ; palier 5 000 avec Responsable, Finance puis Direction. Le seuil s'applique au montant TTC en devise de base ; le palier le plus élevé inférieur ou égal au montant est retenu. Enregistrer le même type et le même seuil remplace sa configuration pour les futures soumissions.

Les validateurs doivent être actifs et avoir les droits Consultation et Validation. Le demandeur/créateur de la commande ne peut faire partie de son propre circuit. Il n'existe aucun contournement automatique par un administrateur. Prévoir d'autres responsables pour les achats créés par les validateurs habituels.

## 2. Enregistrer les fournisseurs

Ouvrir **Fournisseurs → Nouveau fournisseur**. Renseigner un code unique, raison sociale, contact, e-mail, téléphone, identifiant fiscal, adresse et délai de paiement en jours. Cocher Actif et enregistrer.

Déplier une fiche pour la mettre à jour ou la rendre inactive. L'identité du fournisseur et ses coordonnées sont conservées dans la commande au moment de sa création ; modifier la fiche n'altère pas ce document.

## 3. Créer la demande d'achat

Ouvrir **Demandes d'achat → Nouvelle demande**. Saisir l'objet, le service, la date souhaitée, les articles Perfex, quantités, prix unitaires HT estimés, taux de taxe et justification. Maximum 100 articles distincts par document.

Enregistrer le brouillon, vérifier les totaux, puis **Soumettre à validation**. Cette étape ne commande rien et ne change pas le stock.

Le créateur peut modifier un brouillon ou réviser une demande refusée. La révision conserve les anciennes données et décisions dans l'audit et impose une nouvelle validation complète. Un brouillon ou document refusé peut être annulé avec motif. Un document soumis ou approuvé ne peut pas être modifié dans cette version.

## 4. Valider la demande

Chaque validateur se connecte avec son propre compte. Le tableau de bord affiche **À valider par vous**, uniquement pour les étapes actuellement exécutables. Ouvrir la demande, examiner les quantités et le montant, puis approuver ou refuser.

Un refus exige un motif et arrête le circuit. Le deuxième validateur ne peut pas décider avant le premier. Les règles enregistrées après la soumission n'affectent pas cette demande.

Si un validateur devient indisponible après soumission, cette version ne dispose pas encore d'une délégation ou réaffectation : régler l'organisation des validations avant utilisation réelle.

## 5. Établir le bon de commande

Depuis une demande approuvée, choisir **Créer la commande**. Choisir le fournisseur actif et renseigner les prix négociés et taxes. Les articles et quantités restent ceux approuvés dans la demande. Les prix de la commande peuvent différer des estimations ; ils passent par le circuit de validation des commandes.

Enregistrer, soumettre, faire approuver toutes les étapes. Imprimer ou enregistrer le bon en PDF via **Imprimer / PDF**. Le statut reste visible sur l'impression. Aucun e-mail fournisseur n'est envoyé par le module.

Une demande fournit une commande active. Si une commande encore en brouillon/refusée est annulée, une autre peut être créée depuis la même demande. Les commandes approuvées ne sont pas annulables dans cette version.

## 6. Réceptionner les marchandises

Préparer un entrepôt actif dans AMANI STOCK **1.0.1**. Dans une commande approuvée, choisir **Réceptionner la commande**, sélectionner l'entrepôt, la date réelle, la référence du bon de livraison fournisseur et le motif/contrôle.

Saisir uniquement les quantités acceptées. Laisser vide les lignes non livrées. Une réception de 6 sur 10 laisse 4 à recevoir. Les quantités endommagées ou refusées ne doivent pas être déclarées acceptées.

**Valider la réception et le stock** crée et valide automatiquement le bon d'entrée AST, au prix HT de la commande. Le bon de commande conserve son lien avec chaque réception et entrée de stock. Ne pas créer une seconde entrée manuelle pour les mêmes quantités.

Le serveur bloque les réceptions au-delà du reliquat, même simultanées, et les doubles soumissions d'un même formulaire. En cas d'erreur, toute l'opération est annulée. Les retours après réception ne sont pas encore pris en charge ; tester le processus sur une copie avant production.

## 7. Rapprocher la facture fournisseur

Depuis la commande approuvée, choisir **Enregistrer une facture**. Saisir le numéro fournisseur, la date, l'échéance et les quantités facturées. Seules les quantités reçues non encore facturées sont acceptées.

Les prix HT et taux de taxe proviennent de la commande. Saisir le total TTC réel du document fournisseur et contrôler le total indicatif. Tout écart bloque l'enregistrement : résoudre l'écart avec le fournisseur avant de continuer. Aucun frais supplémentaire ou changement de prix n'est absorbé automatiquement.

Exemple : 10 articles à 2 HT et 16 % de taxe donnent 23,20 TTC. Pour 4 reçus et facturés, le total est 9,28. Les 6 autres peuvent être reçus puis facturés plus tard pour 13,92.

Le même numéro ne peut être enregistré deux fois pour le même fournisseur. Les factures rapprochées sont définitives dans cette version ; avoirs et corrections restent à développer.

## 8. Enregistrer les paiements déjà effectués

Ouvrir la facture et **Enregistrer un paiement effectué**. Saisir le montant, la date, le mode et la référence de preuve. Enregistrer les paiements partiels séparément avec leurs références propres.

Le montant ne peut dépasser le solde. Une référence identique pour la même facture et le même mode est refusée. Le tableau de bord montre le solde fournisseur et les factures échues.

**Il s'agit d'un suivi, pas d'un ordre bancaire ou d'une autorisation de décaissement.** Le module ne déclenche aucun paiement et ne modifie ni banque, ni caisse, ni grand livre. Les permissions de saisie ne remplacent pas la procédure de signature bancaire de l'entreprise.

## 9. Contrôler l'historique

Les fiches gardent les étapes, décideurs, commentaires et dates. L'administrateur accède à l'historique des 200 dernières actions ; l'ensemble reste conservé en base, y compris les versions avant révision.

Avant production, réaliser la recette décrite dans `RECETTE.md` sur votre version exacte de Perfex 3.4.1.
