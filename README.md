# THE MEDIX — Plateforme Communautaire, Groupes de Soutien & Forum (MVC PHP)

**THE MEDIX** est une application web académique (ESPRIT — Projet Web 2A3) développée en **PHP 8 orienté objet** et **MySQL (PDO)** selon une architecture **MVC (Modèle - Vue - Contrôleur)** stricte, regroupant un **Front-Office Patient** et un **Back-Office Administrateur** complet avec tableau de bord statistique.

---

## 1. Architecture MVC & Arborescence du Projet

```text
healthconnect-groupes/
├── config.php                        # Connexion Singleton PDO (Config::getConnexion) + auto-migration BDD
├── database.sql                      # Schéma SQL complet (10 tables) & données initiales
├── helpers.php                       # Fonctions utilitaires (XSS e(), CSRF, pagination, badges, cache-busting)
├── index.php                         # Front Controller & Routeur centralisé (index.php?page=...)
├── README.md                         # Documentation complète du projet
│
├── Models/                           # MODÈLES (Entités POO : attributs privés, constructeur, getters/setters uniquement)
│   ├── User.php                      # Entité Utilisateur (patient / admin)
│   ├── Groupe.php                    # Entité Groupe (nom, description, règles, logo, statut, compteurs)
│   ├── Publication.php               # Entité Publication (titre, contenu, catégorie, type, médias, likes/dislikes)
│   ├── Commentaire.php               # Entité Commentaire (contenu, auteur, parent, statut, réponses)
│   ├── Invitation.php                # Entité Invitation de membre
│   ├── DemandeAdhesion.php           # Entité Demande d'adhésion à un groupe
│   └── Signalement.php               # Entité Signalement (publication ou commentaire)
│
├── Controllers/                      # CONTRÔLEURS (Toute la logique métier, validation PHP, requêtes PDO)
│   ├── Controller.php                # Classe mère (render, uploadFile, CSRF, exports Excel stylisés)
│   ├── GroupeController.php          # Front : Groupes, onglets, recherche live, logo, demandes, invitations
│   ├── PublicationController.php     # Front : Publications intra-groupe, médias, Like/Dislike AJAX, signalement
│   ├── CommentaireController.php     # Front : Commentaires, réponses imbriquées, likes, signalement
│   └── AdminController.php           # Back : Auth, Dashboard SVG, modération 3 niveaux, Signalements, Exports Excel
│
├── Views/                            # VUES (Templates PHP basés sur le design Nébula Care)
│   ├── layouts/
│   │   ├── front.php                 # Layout Front-Office Patient (.shell / .side / .top)
│   │   ├── back.php                  # Layout Back-Office Admin (.shell / .side / modale rejet)
│   │   └── plain.php                 # Layout minimal (Connexion admin, Accueil)
│   ├── partials/
│   │   ├── head.php                  # En-tête HTML, thème clair/sombre, CSS cache-busté
│   │   ├── svg-icons.php             # Bibliothèque d'icônes SVG
│   │   ├── navbar.php                # Sidebar & Header Front-Office Patient
│   │   ├── admin-navbar.php          # Sidebar & Header Back-Office Admin (badge signalements)
│   │   ├── modal-rejet.php           # Modale de rejet de groupe avec cause obligatoire
│   │   ├── flash.php                 # Messages flash de confirmation / erreur
│   │   ├── footer.php                # Pied de page avec accès Espace Admin
│   │   └── scripts.php               # SweetAlert2 local, theme switcher, validation.js
│   ├── front/                        # Vues Front-Office Patient
│   │   ├── groupes.php               # Liste des groupes, 3 onglets, recherche live, pagination
│   │   ├── _groupes-list.php         # Partial grille de groupes (réutilisé en AJAX)
│   │   ├── groupe-form.php           # Création / modification groupe + upload logo PC/mobile
│   │   ├── groupe-detail.php         # Détails groupe, demandes d'adhésion, invitations & publications
│   │   ├── _publications-list.php    # Partial liste de publications (réutilisé en AJAX)
│   │   ├── publication-form.php      # Création / modification publication + interface Image/Fichier/Lien
│   │   └── publication-detail.php    # Lecture publication, Like/Dislike, commentaires & réponses
│   └── back/                         # Vues Back-Office Administrateur
│       ├── admin-login.php           # Authentification administrateur sécurisée
│       ├── admin-dashboard.php       # Dashboard statistiques (Charts SVG : Line, Ring, Bars, Donut + KPIs)
│       ├── admin-groupes.php         # Niveau 1 : Liste des groupes, filtres, recherche live, approbation/rejet
│       ├── _admin-groupes-rows.php   # Partial lignes groupes admin
│       ├── admin-groupe-detail.php   # Niveau 2 : Détails groupe, membres & publications du groupe
│       ├── _admin-publications-rows.php # Partial lignes publications admin
│       ├── admin-publications.php    # Modération globale de toutes les publications
│       ├── admin-publication-detail.php # Niveau 3 : Détails publication, commentaires & signalements
│       └── admin-signalements.php    # Page indépendante dédiée au traitement des signalements
│
├── assets/
│   ├── css/dossier.css               # Design système complet (Light Mode + Dark Mode html.d)
│   └── js/
│       ├── sweetalert2.all.min.js    # SweetAlert2 embarqué localement (confirmations visuelles)
│       ├── dossier.js                # Switcher mode clair/sombre
│       ├── admin-charts.js           # Moteur de graphiques SVG du Dashboard Admin
│       └── validation.js             # Validations JS non-HTML, délégation SweetAlert2, recherche live, AJAX
│
└── uploads/                          # Fichiers téléversés (logos groupes, images & pièces jointes publications)
```

---

## 2. Fonctionnalités Complètes

### A. Front-Office — Espace Patient
* **Gestion des Groupes de Soutien** :
  * **Création avec Logo** : Saisie du nom (3–50 car.), description (10–300 car.), règles (10–500 car.) et **logo** depuis les fichiers du bureau ou la galerie mobile (`accept="image/*"`) avec aperçu immédiat avant envoi.
  * **Cycle d'approbation** : Tout nouveau groupe est créé avec le statut **En attente** puis est approuvé, rejeté (avec motif visible au créateur) ou bloqué par l'administrateur.
  * **Modification / Suppression propriétaire** : Seul le créateur du groupe peut modifier ou supprimer son groupe (avec confirmation **SweetAlert2**).
  * **3 Onglets dédiés** : *Tous les groupes*, *Mes groupes créés*, *Groupes rejoints* avec compteurs et **pagination**.
  * **Recherche instantanée au clavier** : Résultats affichés dès la frappe (`fetch` AJAX temps réel) + filtrage par statut.
  * **Demandes d'adhésion & Invitations** : Rejoindre un groupe envoie une demande nécessitant l'acceptation du créateur du groupe. Possibilité d'inviter des utilisateurs enregistrés avec recherche instantanée par nom.
  * **Export Excel stylisé (`.xls`)** : Fichier mis en forme incluant bannière, date/heure d'exportation, statuts colorés, membres, publications, commentaires (via jointure 3 entités) et totaux.

* **Gestion des Publications (au sein d'un groupe)** :
  * **Interface d'enrichissement média** : Ajout d'une **image** (avec aperçu), d'un **fichier joint** (PDF, Word, Excel, CSV, ZIP) ou d'un **lien externe** (URL).
  * **Auto-publication** : Les publications sont visibles immédiatement dans le groupe sans attente d'approbation ; la modération admin intervient en cas de signalement.
  * **Like & Dislike AJAX** : Barre de réaction segmentée avec mise à jour instantanée des compteurs.
  * **Recherche intra-groupe au clavier** : Recherche par mot-clé limitée au groupe visité, filtres par catégorie/type, tri et pagination.
  * **Signalement** : Possibilité de signaler une publication inappropriée à l'administrateur.

* **Gestion des Commentaires (au sein d'une publication)** :
  * **Fil de discussion imbriqué** : Bouton clair **Répondre** affichant une zone *"En réponse à [Nom]"* sous chaque commentaire.
  * **Modification / Suppression auteur** : Seul l'auteur peut modifier ou supprimer son propre commentaire (avec SweetAlert2).
  * **Like & Signalement** : Aimer un commentaire ou le signaler avec motif.

### B. Back-Office — Espace Administrateur
* **Authentification sécurisée** (`?page=admin-login`) : Vérification bcrypt (`password_verify`), régénération de session et jeton CSRF.
* **Dashboard Statistiques** (`?page=admin-dashboard`) :
  * 4 cartes KPIs (*Groupes, Publications, Commentaires, Signalements*).
  * Graphiques SVG interactifs : *Courbe d'activité hebdomadaire*, *Anneau de taux d'approbation*, *Barres des groupes les plus actifs* (jointure 3 entités), *Donut de répartition des statuts* et tableau détaillé par groupe.
* **Architecture Hiérarchique à 3 Niveaux** :
  * **Niveau 1 — Groupes** (`?page=admin-groupes`) : Pagination, recherche live, filtre par statut (*En attente, Approuvé, Rejeté, Bloqué*), approuver, rejeter avec cause obligatoire, bloquer/débloquer, supprimer, export Excel.
  * **Niveau 2 — Publications du Groupe** (`?page=admin-groupe-detail&id=...`) : Informations & membres du groupe + liste paginée des publications de ce groupe avec recherche live, filtres/tris (date, auteur, statut), masquer/démasquer, supprimer, export Excel.
  * **Niveau 3 — Commentaires de la Publication** (`?page=admin-publication-detail&id=...`) : Détails de la publication + commentaires associés (auteur, date, statut), masquer/démasquer, supprimer, export Excel et signalements liés.
* **Page Indépendante — Centre de Signalements** (`?page=admin-signalements`) : Vue centralisée des publications et commentaires signalés par les patients avec traitement rapide (*Conserver*, *Masquer*, *Supprimer*).

---

## 3. Base de Données & Jointure des 3 Entités

La base `healthconnect` comprend **10 tables** relationnelles (`InnoDB`) :
`user`, `groupe`, `membre_groupe`, `invitation`, `publication`, `publication_like`, `publication_signalement`, `commentaire`, `commentaire_like`, `commentaire_signalement`.

Les requêtes analytiques et de modération exploitent la **jointure entre les 3 entités principales** :
```sql
SELECT g.*, COUNT(DISTINCT p.id) AS nb_publications, COUNT(DISTINCT c.id) AS nb_commentaires
FROM groupe g
LEFT JOIN publication p ON p.id_groupe = g.id
LEFT JOIN commentaire c ON c.id_publication = p.id
GROUP BY g.id
```

---

## 4. Installation & Exécution (XAMPP)

1. Copier le dossier dans `C:\xampp\htdocs\healthconnect-groupes`.
2. Démarrer **Apache** et **MySQL** depuis le **XAMPP Control Panel**.
3. Créer la base `healthconnect` dans [phpMyAdmin](http://localhost/phpmyadmin/) et importer `database.sql` *(le fichier `config.php` crée et met à jour automatiquement les tables et données si besoin)*.
4. Vérifier la connexion BDD : `http://localhost/healthconnect-groupes/config.php`
5. Accéder au Front-Office Patient : `http://localhost/healthconnect-groupes/index.php`
6. Accéder au Back-Office Admin : `http://localhost/healthconnect-groupes/index.php?page=admin-login`

### Comptes de Démonstration
*(Mot de passe commun : **`admin123`**)*
* **Administrateur** : identifiant `admin`
* **Patients** : `patient1` (Walid Sassi), `sarra` (Sarra Ben Ali), `karim` (Karim Mansour), `amel`, `youssef.k`, `meriem.g`, `mehdi.b`, `nour.h`, `sami.j`, `lina.f`, `ines.c`, `rami.d`.
