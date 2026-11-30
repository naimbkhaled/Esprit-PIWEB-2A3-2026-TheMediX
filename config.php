<?php
// =============================================================================
// THE MEDIX - Configuration de la Base de Données (PDO Singleton)
// =============================================================================

// Paramètres de connexion MySQL (XAMPP par défaut)
define('DB_HOST', 'localhost');
define('DB_NAME', 'healthconnect');
define('DB_USER', 'root');
define('DB_PASS', '');
define('PER_PAGE', 6); // Nombre d'éléments par page

/**
 * Classe Config : Gère la connexion unique à la base de données (Design Pattern Singleton)
 */
class Config
{
    private static ?PDO $pdo = null;

    /**
     * Retourne l'instance unique de connexion PDO.
     * Si elle n'existe pas encore, elle est créée et configurée.
     *
     * @return PDO
     */
    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            try {
                $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => true,
                ]);

                // Auto-création des tables pour garantir la persistance immédiate
                self::ensureSchema(self::$pdo);
            } catch (PDOException $e) {
                die('Erreur de connexion à la base de données : ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }

    /**
     * Vérifie et crée automatiquement les tables requises si elles n'existent pas encore
     */
    private static function ensureSchema(PDO $pdo): void
    {
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS user (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  nom VARCHAR(50) NOT NULL,
                  prenom VARCHAR(50) NOT NULL,
                  email VARCHAR(100) NOT NULL UNIQUE,
                  identifiant VARCHAR(30) NOT NULL UNIQUE,
                  mot_de_passe VARCHAR(255) NOT NULL,
                  role ENUM('patient','admin') NOT NULL DEFAULT 'patient'
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS groupe (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  nom VARCHAR(50) NOT NULL,
                  description VARCHAR(300) NOT NULL,
                  regles VARCHAR(500) NOT NULL,
                  statut ENUM('en_attente','approuve','rejete') NOT NULL DEFAULT 'approuve',
                  motif_rejet VARCHAR(200) NULL,
                  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  id_createur INT NOT NULL,
                  FOREIGN KEY (id_createur) REFERENCES user(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS membre_groupe (
                  id_user INT NOT NULL,
                  id_groupe INT NOT NULL,
                  statut ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'accepte',
                  date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  date_adhesion DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (id_user, id_groupe),
                  FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_groupe) REFERENCES groupe(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS invitation (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  id_groupe INT NOT NULL,
                  id_invite INT NOT NULL,
                  id_inviteur INT NOT NULL,
                  statut ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
                  date_invitation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  UNIQUE KEY uq_inv (id_groupe, id_invite),
                  FOREIGN KEY (id_groupe) REFERENCES groupe(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_invite) REFERENCES user(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_inviteur) REFERENCES user(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS publication (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  titre VARCHAR(150) NOT NULL,
                  contenu TEXT NOT NULL,
                  categorie VARCHAR(50) NOT NULL DEFAULT 'Diabète',
                  type_publication ENUM('question', 'experience', 'conseil') NOT NULL DEFAULT 'question',
                  statut ENUM('publiee', 'masquee', 'supprimee') NOT NULL DEFAULT 'publiee',
                  date_publication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  id_utilisateur INT NOT NULL,
                  id_groupe INT NOT NULL,
                  FOREIGN KEY (id_utilisateur) REFERENCES user(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_groupe) REFERENCES groupe(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS publication_like (
                  id_publication INT NOT NULL,
                  id_user INT NOT NULL,
                  date_like DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (id_publication, id_user),
                  FOREIGN KEY (id_publication) REFERENCES publication(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS commentaire (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  contenu TEXT NOT NULL,
                  date_commentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  id_publication INT NOT NULL,
                  id_utilisateur INT NOT NULL,
                  id_parent INT NULL DEFAULT NULL,
                  statut ENUM('publie', 'signale', 'supprime') NOT NULL DEFAULT 'publie',
                  FOREIGN KEY (id_publication) REFERENCES publication(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_utilisateur) REFERENCES user(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_parent) REFERENCES commentaire(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS commentaire_like (
                  id_commentaire INT NOT NULL,
                  id_user INT NOT NULL,
                  date_like DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (id_commentaire, id_user),
                  FOREIGN KEY (id_commentaire) REFERENCES commentaire(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS commentaire_signalement (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  id_commentaire INT NOT NULL,
                  id_utilisateur INT NOT NULL,
                  motif VARCHAR(255) NOT NULL,
                  date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  FOREIGN KEY (id_commentaire) REFERENCES commentaire(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_utilisateur) REFERENCES user(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;
            ");

            // Migration douce pour les colonnes de membre_groupe si table pré-existante
            $cols = $pdo->query("SHOW COLUMNS FROM membre_groupe")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('statut', $cols)) {
                $pdo->exec("ALTER TABLE membre_groupe ADD COLUMN statut ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'accepte'");
            }
            if (!in_array('date_demande', $cols)) {
                $pdo->exec("ALTER TABLE membre_groupe ADD COLUMN date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
            }

            // Insertion de publications et commentaires de démo si la table publication est vide
            $nbPubs = (int)$pdo->query("SELECT COUNT(*) FROM publication")->fetchColumn();
            if ($nbPubs === 0) {
                $pdo->exec("
                    INSERT INTO publication (id, titre, contenu, categorie, type_publication, statut, id_utilisateur, id_groupe) VALUES
                    (1, 'Comment gérer les fringales de sucre en soirée ?', 'Depuis mon diagnostic de diabète de type 2, je ressens de fortes envies de sucré vers 21h. Quelles sont vos alternatives saines qui n impactent pas trop la glycémie ?', 'Diabète', 'question', 'publiee', 2, 1),
                    (2, 'Mon astuce pour stabiliser la glycémie le matin', 'Après 2 ans d ajustements, un petit-déjeuner riche en protéines et fibres (oeufs, avocat, pain complet) a divisé par deux mes pics du matin.', 'Nutrition', 'conseil', 'publiee', 3, 1),
                    (3, 'Reprise progressive de la marche active', 'Je partage mon expérience : commencer par 15 minutes de marche après le repas du midi m a énormément aidé pour la glycémie et la forme générale.', 'Sport', 'experience', 'publiee', 4, 1),
                    (4, 'Recette de gâteau aux pommes sans sucre ajouté', 'Voici une recette délicieuse à base de compote de pommes maison et de cannelle, validée par mon nutritionniste !', 'Nutrition', 'conseil', 'publiee', 2, 2);

                    INSERT INTO publication_like (id_publication, id_user) VALUES (1, 3), (1, 4), (2, 2), (2, 4), (3, 2);

                    INSERT INTO commentaire (id, contenu, id_publication, id_utilisateur, id_parent, statut) VALUES
                    (1, 'Les amandes et les noix sont d excellents coupe-faims à index glycémique très bas.', 1, 3, NULL, 'publie'),
                    (2, 'Une infusion à la cannelle m aide beaucoup aussi pour calmer les envies de sucre.', 1, 4, NULL, 'publie'),
                    (3, 'Tout à fait d accord avec Karim, la cannelle est très efficace !', 1, 2, 2, 'publie'),
                    (4, 'Merci pour ce conseil sur les protéines, je vais tester dès demain.', 2, 2, NULL, 'publie');

                    INSERT INTO commentaire_like (id_commentaire, id_user) VALUES (1, 2), (2, 2), (2, 3);
                ");
            }
        } catch (Exception $e) {
            // Silencieux si déjà configuré
        }
    }

    /**
     * Lit et récupère les informations de diagnostic de la base de données
     *
     * @return array Informations système et données de la base
     */
    public static function getDatabaseInfo(): array
    {
        $db = self::getConnexion();
        $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

        $stats = [
            'database' => DB_NAME,
            'host'     => DB_HOST,
            'user'     => DB_USER,
            'version'  => $db->query("SELECT VERSION()")->fetchColumn(),
            'tables'   => $tables,
            'counts'   => []
        ];

        foreach ($tables as $table) {
            $count = (int)$db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
            $stats['counts'][$table] = $count;
        }

        return $stats;
    }
}

/**
 * Fonction helper globale pour compatibilité avec le reste du projet MVC
 */
function getConnexion(): PDO
{
    return Config::getConnexion();
}

// -----------------------------------------------------------------------------
// Test direct de la connexion si le fichier config.php est appelé directement
// -----------------------------------------------------------------------------
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    if (php_sapi_name() === 'cli') {
        try {
            $info = Config::getDatabaseInfo();
            echo "Connexion reussie a la base : " . $info['database'] . PHP_EOL;
            echo "Version MySQL : " . $info['version'] . PHP_EOL;
            echo "Tables (" . count($info['tables']) . ") : " . implode(', ', $info['tables']) . PHP_EOL;
            foreach ($info['counts'] as $t => $c) {
                echo " - Table '$t' : $c enregistrement(s)" . PHP_EOL;
            }
        } catch (Exception $e) {
            echo "Erreur : " . $e->getMessage() . PHP_EOL;
        }
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8">';
        echo '<title>Diagnostic Base de Données - THE MEDIX</title>';
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
        echo '</head><body class="p-4 bg-light"><div class="container" style="max-width: 650px;">';
        echo '<div class="card shadow-sm">';
        echo '<div class="card-header bg-primary text-white"><h4 class="mb-0">Diagnostic Base de Données - THE MEDIX</h4></div>';
        echo '<div class="card-body">';

        try {
            $info = Config::getDatabaseInfo();
            echo '<div class="alert alert-success d-flex align-items-center mb-3"><div><strong>Connexion réussie à MySQL avec succès !</strong></div></div>';
            echo '<ul class="list-group mb-3">';
            echo '<li class="list-group-item d-flex justify-content-between"><span>Base de données :</span> <strong>' . htmlspecialchars($info['database']) . '</strong></li>';
            echo '<li class="list-group-item d-flex justify-content-between"><span>Hôte :</span> <strong>' . htmlspecialchars($info['host']) . '</strong></li>';
            echo '<li class="list-group-item d-flex justify-content-between"><span>Version MySQL :</span> <strong>' . htmlspecialchars($info['version']) . '</strong></li>';
            echo '</ul>';
            echo '<h5>Tables & enregistrements :</h5><ul class="list-group mb-3">';
            foreach ($info['counts'] as $t => $c) {
                echo '<li class="list-group-item d-flex justify-content-between align-items-center">';
                echo '<span>' . htmlspecialchars($t) . '</span>';
                echo '<span class="badge bg-primary rounded-pill">' . $c . ' enregistrements</span>';
                echo '</li>';
            }
            echo '</ul>';
            echo '<a href="index.php" class="btn btn-outline-primary w-100">&larr; Retour à l\'application THE MEDIX</a>';
        } catch (Exception $e) {
            echo '<div class="alert alert-danger">';
            echo '<strong>Erreur lors de la connexion :</strong><br>' . htmlspecialchars($e->getMessage());
            echo '</div>';
            echo '<p class="small text-muted">Vérifiez que MySQL est bien démarré dans XAMPP et que la base "healthconnect" existe.</p>';
        }

        echo '</div></div></div></body></html>';
    }
}
