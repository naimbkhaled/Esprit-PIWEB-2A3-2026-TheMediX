# MediX — structure MVC (PHP + MySQL)

## Installation (XAMPP)
1. Démarrer **Apache** et **MySQL** dans XAMPP.
2. Ouvrir http://localhost/phpmyadmin → onglet **Importer** → choisir `database/schema.sql` → Exécuter
   (crée la base `medix` avec les tables `categories`, `articles`, `mesures` + données de démo).
3. Importer aussi `database/migrations/001_doctor_portal.sql` pour ajouter les fonctions médecin. Sur une base déjà installée, sauvegardez-la puis exécutez uniquement cette migration additive.
4. Copier ce dossier dans `htdocs` (ex. `htdocs/articles_dashboard`) — supprimer d'abord les anciens fichiers.
5. Si besoin, adapter `app/config/config.php` (utilisateur/mot de passe MySQL).
6. Ouvrir : http://localhost/articles_dashboard/public/

Prérequis : PHP 8.0+ avec les extensions pdo_mysql, mbstring et fileinfo (activées par défaut dans XAMPP).

## Adresses
| Page | URL (après `.../public/`) |
|---|---|
| Flux d'articles | `index.php?r=articles` |
| Un article | `index.php?r=article&id=1` |
| Tableau de bord glycémie | `index.php?r=glycemie` |
| Admin › Gestion des articles | `index.php?r=admin/articles` |
| Admin › Nouvel article | `index.php?r=admin/articles/create` |
| Admin › Catégories | `index.php?r=admin/categories` |
| Admin › Glycémie | `index.php?r=admin/glycemie` |

## Structure
```
public/                 ← seul dossier accessible depuis le navigateur
  index.php             contrôleur frontal (toutes les requêtes)
  assets/css/           feuilles de style
  uploads/articles/     images envoyées depuis le back office
app/
  routes.php            table des routes
  config/config.php     paramètres (base de données…)
  core/                 Router, View, Controller, Database, Model, Validator, Upload, helpers
  models/               Category, Article, Mesure          (accès MySQL)
  controllers/          ArticleController, GlycemieController,
                        AdminArticleController, AdminCategoryController, AdminGlycemieController
  views/
    layouts/            public.php, admin.php (barre latérale commune)
    public/ admin/ errors/
database/schema.sql     tables + données de démonstration
```

## Syntaxe du champ « Contenu » d'un article
```
Titre de section | texte de la section
- élément de liste
- autre élément
> texte de l'encadré « À retenir »
```

## Portail médecin (migration additive)
Les fonctions médecin ajoutent des tables sans réinitialiser les données existantes. Après avoir sauvegardé la base, exécutez `database/migrations/001_doctor_portal.sql` depuis phpMyAdmin ou le client MySQL. Ne réimportez pas `database/schema.sql` sur une base existante : il contient des `DROP TABLE`.

Les connexions et inscriptions sont en attente de vos interfaces. Les écrans médecin et toutes les pages d'administration exigent donc une identité de session (`doctor_id` pour un médecin, `admin_id` pour un administrateur) et restent inaccessibles tant que l'authentification n'est intégrée. À l'intégration, les contrôleurs de connexion devront définir ces identifiants après validation du compte. Les mesures historiques restent non attribuées; l'administrateur doit créer un patient et les nouvelles mesures associées seront liées à ce patient.
