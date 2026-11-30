# THE MEDIX - Plateforme Communautaire Patient (Architecture MVC PHP & MySQL)

Ce projet implémente l'espace **Patient** pour la plateforme **THE MEDIX**, dédié aux **Groupes de soutien**, aux **Publications thématiques** et aux **Commentaires & Échanges**, architecturé selon le modèle strict **MVC (Modèle - Vue - Contrôleur)** en PHP orienté objet avec base de données MySQL via PDO.

---

## 1. Architecture MVC Conforme

L'architecture respecte scrupuleusement les exigences académiques :

```text
healthconnect-groupes/
├── config.php                  # Connexion unique PDO (Singleton) & auto-création tables
├── database.sql                # Schéma BDD complet avec données de démonstration
├── index.php                   # Routeur & Front Controller (index.php?page=...)
├── index.html                  # Redirection automatique vers l'espace MVC
├── README.md                   # Documentation complète
├── assets/
│   ├── css/style.css           # Feuille de style (thème Clair / Sombre préservé)
│   └── js/
│       ├── theme.js            # Gestionnaire du switch Thème Clair / Sombre
│       └── validation.js       # Contrôles de saisie formulaires côté client (JS non-HTML)
└── app/
    ├── helpers.php             # Utilitaires (échappement XSS, badges catégories/types, pagination)
    ├── Models/                 # MODÈLES (Attributs + Constructeur + Getters/Setters uniquement)
    │   ├── User.php            # Entité Utilisateur
    │   ├── Groupe.php          # Entité Groupe
    │   ├── Publication.php     # Entité Publication
    │   ├── Commentaire.php     # Entité Commentaire
    │   ├── Invitation.php      # Entité Invitation
    │   └── DemandeAdhesion.php # Entité Demande d'adhésion
    ├── Controllers/            # CONTRÔLEURS (Toute la logique métier, requêtes SQL, validation)
    │   ├── Controller.php      # Contrôleur parent (render, PDO, CSRF, CSV, session)
    │   ├── GroupeController.php# Logique métier Groupes (CRUD, demandes, invitations, membres)
    │   ├── PublicationController.php # Logique métier Publications (CRUD intra-groupe, likes, filtres)
    │   └── CommentaireController.php # Logique métier Commentaires (CRUD, réponses, likes, signalements)
    └── Views/                  # VUES (Templates HTML/PHP découpés pour le patient)
        ├── layouts/
        │   └── front.php       # Gabarit Front-Office THE MEDIX (Navbar, Flash, Footer)
        ├── partials/
        │   ├── head.php        # Balises <head>, Bootstrap, thème
        │   ├── navbar.php      # Barre de navigation patient THE MEDIX (aucun lien admin)
        │   ├── footer.php      # Pied de page THE MEDIX
        │   ├── flash.php       # Alertes et notifications
        │   └── scripts.php     # Scripts Bootstrap & validation JS
        └── front/
            ├── home.php        # Accueil patient
            ├── groupes.php     # Liste, recherche, filtres et pagination des groupes
            ├── groupe-form.php # Création / Modification de groupe (réservé au créateur)
            ├── groupe-detail.php # Page du groupe, validation d'adhésions, invitations & publications
            ├── publication-form.php # Formulaire de publication (titre, contenu, catégorie, type)
            └── publication-detail.php # Publication complète, likes, commentaires, réponses & signalement
```

---

## 2. Fonctionnalités Implémentées

### A. Espace Patient : Gestion des Groupes
- **Ajouter un groupe** : Saisie du nom (3-50 car.), de la description (10-300 car.) et des règles de bienveillance (10-500 car.). Le créateur en devient automatiquement l'administrateur et membre actif.
- **Modifier un groupe** : Réservé **exclusivement au créateur/propriétaire** du groupe (`id_createur == current_user_id`).
- **Supprimer un groupe** : Réservé **exclusivement au créateur/propriétaire** avec boîte de confirmation.
- **Consulter la liste des groupes** : Recherche par mot-clé, filtrage par statut, onglets *« Tous les groupes »* et *« Mes groupes (créés & rejoints) »*, pagination et export Excel (CSV).
- **Participer / Rejoindre un groupe** : Cliquer sur *« Rejoindre »* envoie une **demande d’adhésion au créateur du groupe**. L’accès aux publications n'est débloqué qu'après validation.
- **Validation des adhésions** : Le créateur du groupe dispose dans les détails de son groupe d'une section dédiée listant les demandes en attente avec boutons **Accepter** et **Refuser**.
- **Inviter un membre** : Sélection d'un patient enregistré dans THE MEDIX par son nom complet / identifiant dans une liste déroulante pour lui envoyer une invitation.

### B. Espace Patient : Gestion des Publications
*(Toutes les actions se déroulent à l'intérieur d'un groupe auquel le patient appartient)*
- **Ajouter une publication** : Titre, contenu, catégorie (*Diabète, Nutrition, Sport, Bien-être, Prévention, Autre*) et type de publication (*Question, Expérience, Conseil*). Réservé aux membres actifs du groupe.
- **Modifier une publication** : Réservé **uniquement à l'auteur** de la publication.
- **Supprimer une publication** : Réservé **uniquement à l'auteur** avec confirmation préalable.
- **Consulter les publications** : Affichage exclusif aux membres au sein de la page du groupe.
- **Rechercher dans le groupe** : Moteur de recherche dédié opérant **uniquement dans le groupe visité** (par titre, mot-clé ou texte).
- **Filtrer les publications** : Filtrage par catégorie thématique, type d'échange, et tri par date ou popularité.
- **Aimer une publication (Like)** : Bouton Like interactif avec compteur dynamique.

### C. Espace Patient : Gestion des Commentaires
*(Toutes les actions se déroulent lors de la consultation d'une publication)*
- **Consulter les commentaires** : Affichage chronologique des commentaires et des réponses associées.
- **Ajouter un commentaire** : Rédaction d'un avis ou partage d'expérience sous la publication.
- **Modifier un commentaire** : Seul l'auteur peut modifier son propre commentaire.
- **Supprimer un commentaire** : Seul l'auteur peut supprimer son propre commentaire avec confirmation.
- **Répondre à un commentaire** : Bouton *« Répondre »* permettant de publier une réponse directement imbriquée sous le commentaire ciblé.
- **Aimer un commentaire** : Bouton Like sur chaque commentaire.
- **Signaler un commentaire** : Modale permettant de signaler un commentaire inapproprié ou dangereux avec saisie obligatoire d'un motif.

---

## 3. Contrôles de Saisie et Sécurité

1. **Validation côté client (JavaScript)** :
   - Fichier `assets/js/validation.js` vérifiant interactivement les contraintes (longueurs minimales/maximales, sélections obligatoires) et affichant les messages d'erreur `.invalid-feedback`.
2. **Validation côté serveur (PHP)** :
   - Doublée systématiquement dans chaque méthode de contrôleur avant toute écriture en base.
3. **Sécurité** :
   - Requêtes préparées PDO systématiques contre les injections SQL.
   - Protection XSS globale via fonction d'échappement `e()`.
   - Protection contre les attaques CSRF par jeton de session.

---

## 4. Guide d'Exécution avec XAMPP

1. **Démarrer Apache et MySQL** dans le panneau de contrôle XAMPP.
2. **Importer la base de données** :
   - Ouvrez [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/)
   - Importez le fichier `database.sql` (ou laissez `config.php` créer automatiquement les tables).
3. **Accéder à l'application** :
   - Ouvrez : [http://localhost/healthconnect-groupes/index.php](http://localhost/healthconnect-groupes/index.php)
4. **Vérifier la connexion BDD** :
   - Ouvrez : [http://localhost/healthconnect-groupes/config.php](http://localhost/healthconnect-groupes/config.php)
