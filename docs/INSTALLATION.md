# Installation sur Perfex 3.4.1

## Préparer la recette

1. Utiliser une copie de test de Perfex **3.4.1**, avec une sauvegarde complète de la base.
2. Vérifier PHP compatible avec Perfex (tests de ce dépôt : PHP 8.2) et MariaDB/MySQL avec tables InnoDB. Aucun Composer ou paquet PHP supplémentaire n'est requis par le module.
3. Conserver la protection CSRF standard de Perfex. Ne pas ajouter les routes AMANI STOCK aux exclusions CSRF.
4. Vérifier que la devise de base et les articles/unité du catalogue Perfex sont corrects.
5. Copier `amani_stock` depuis l'archive de livraison dans :

   `D:\CRM\Perfex_3.4.1\codecanyon-a8Q5razy-perfex-powerful-open-source-crm\perfex_crm\modules\amani_stock`

   Vérifier la présence de `modules/amani_stock/amani_stock.php`, sans double sous-dossier.
6. Dans Perfex : Configuration → Modules → AMANI STOCK → Activer.
7. Configurer les droits dans les rôles/collaborateurs. La consultation donne accès à **tous** les entrepôts et coûts ; la validation est séparée de la création.

## Démarrer avec un stock neuf

Créer un entrepôt avec code unique (par exemple EN01), créer les articles via le catalogue Articles de Perfex, puis enregistrer et valider un bon d'entrée contenant les quantités et coûts d'achat. Définir les seuils sur la page État du stock.

## Reprendre le stock AMANI POS

Cette opération est facultative. Elle exige un AMANI STOCK vide : ne créer aucun entrepôt ni bon avant la reprise.

1. Sauvegarder et arrêter temporairement les opérations POS.
2. Corriger les stocks négatifs, doublons ou références d'articles manquantes dans le POS avant la copie.
3. Ouvrir AMANI STOCK → Reprise depuis AMANI POS avec un compte administrateur.
4. Lire la limite de synchronisation, cocher la confirmation et lancer la reprise.
5. Contrôler chaque entrepôt, quantité et valeur. Les entrepôts copiés sont actifs, y compris ceux archivés dans le POS ; archiver manuellement ceux dont le stock est nul.
6. Choisir un seul module responsable des marchandises reprises. Ne pas relancer la gestion du même stock en parallèle dans POS et STOCK sans intégration dédiée.

Seuls les soldes sont repris, avec leur coût moyen. Les mouvements POS historiques, factures, sessions de caisse et affectations boutique/personnel restent dans POS. Une erreur annule toute la copie. La reprise ne peut être exécutée une deuxième fois.

## Utilisation

- **Brouillons :** aucun effet sur le stock. En cas d'erreur, annuler le brouillon avec motif et en créer un autre.
- **Validation :** met à jour les soldes et le journal dans une seule transaction. Une rupture sur une ligne annule tout le bon.
- **Inventaire :** charger les quantités pendant une pause d'activité, compter, laisser vide les articles non comptés, entrer explicitement 0 pour une quantité nulle. Enregistrer le brouillon puis valider. Si un mouvement intervient entre-temps, annuler le brouillon périmé, recharger et recompter.
- **Correction d'un bon validé :** créer un bon correctif avec la référence initiale et le motif. Il n'existe pas de suppression de mouvements ni d'annulation comptable automatique.
- **Impression :** ouvrir le bon, puis Imprimer / PDF ; choisir l'imprimante ou « Enregistrer au format PDF » du navigateur.
- **Exports :** CSV UTF-8 séparé par points-virgules, ouvrable dans Excel/LibreOffice ; données actuelles, pas un grand livre comptable.

## Désactivation et retour arrière

Désactiver le module conserve ses tables `PREFIXamani_stock_*`. La désinstallation ne purge pas les données. Avant toute suppression manuelle, sauvegarder et définir la politique de conservation. Une reprise POS n'écrit rien dans POS : sa base d'origine reste intacte.

## Fichiers nécessaires pour valider le CRM exact

Le dossier Windows local n'est pas accessible au Cloud. Fournir une archive de test de Perfex 3.4.1 (au minimum `application`, `system` et les fichiers de démarrage nécessaires à son exécution), sans identifiants de production, fichiers `.env`, configuration de base réelle, clé de licence, `uploads`, journaux ou sauvegardes SQL clients. Si des réglages sont indispensables, fournir des exemples anonymisés. Conserver ces sources privées ; elles ne doivent pas être ajoutées au dépôt public AMANI STOCK.
