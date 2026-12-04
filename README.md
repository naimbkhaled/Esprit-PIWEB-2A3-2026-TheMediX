# Medix — Application médicale MVC (The Medix)

Application web médicale complète en PHP 8+ (architecture MVC stricte, PDO/MySQL, HTML5, CSS3, JavaScript vanilla), entièrement en français, pour trois rôles : **Patient**, **Médecin** et **Administrateur**.

## Prérequis

- PHP 8.0 ou supérieur (avec extension `pdo_mysql`)
- MySQL 8+ ou MariaDB 10.4+ (ex. XAMPP / WAMP)

## Installation

1. Importer la base de données et les données de démonstration dans MySQL :
   ```sql
   SOURCE database/schema.sql;
   SOURCE database/seed.sql;
   ```
   Ou via la ligne de commande :
   ```bash
   mysql -u root < database/schema.sql
   mysql -u root < database/seed.sql
   ```
2. Vérifier la configuration dans `config.php` (`host`, `name`, `user`, `pass`) ou définir les variables d'environnement `MEDIX_DB_HOST`, `MEDIX_DB_NAME`, `MEDIX_DB_USER`, `MEDIX_DB_PASS`.
3. Démarrer le serveur PHP intégré depuis le dossier `medix` :
   ```bash
   php -S localhost:8000
   ```
4. Ouvrir dans le navigateur :
   `http://localhost:8000/index.php?page=login`

## Comptes de démonstration

- **Administrateur** : `admin@gmail.com` / `admin1234`
- **Médecin** (Cardiologie) : `claire.bernard@medix.fr` / `medecin1234`
- **Patient** : `lucas.dupont@medix.fr` / `patient1234`

## Fonctionnalités principales

- **Authentification & sécurité** : hachage `password_hash`, régénération de session à la connexion, jetons CSRF sur tous les formulaires POST, échappement `htmlspecialchars`, requêtes PDO préparées, contrôle d'accès par rôle et par propriété des données.
- **Patient** : prise de rendez-vous (avec filtre par spécialité et blocage des créneaux passés ou déjà réservés), modification/annulation, fiches de préparation 1-1 imprimables, consultation et impression des ordonnances, gestion du profil.
- **Médecin** : agenda du jour, acceptation/refus (avec motif)/replanification/clôture des rendez-vous, consultation des fiches de préparation, rédaction/modification/suppression/impression d'ordonnances multi-lignes dynamiques, suivi des patients.
- **Administrateur** : gestion complète des utilisateurs (création, modification, suspension/réactivation, réinitialisation de mot de passe, suppression), supervision des rendez-vous et ordonnances, statistiques (statuts, mensuel, par médecin, médicaments les plus prescrits).
