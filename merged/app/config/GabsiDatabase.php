<?php
// =============================================================================
// THE MEDIX - Configuration de la Base de Données (PDO Singleton)
// =============================================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'healthconnect');
define('DB_USER', 'root');
define('DB_PASS', '');
define('PER_PAGE', 6);

class GabsiConfig
{
    private static ?PDO $pdo = null;

    public static function gabsi_community_and_forum_getConnexion(): PDO
    {
        if (self::$pdo === null) {
            try {
                $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => true,
                ]);
                self::ensureSchema(self::$pdo);
            } catch (PDOException $e) {
                die('Erreur de connexion à la base de données : ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }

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
                  logo VARCHAR(255) NULL DEFAULT NULL,
                  statut ENUM('en_attente','approuve','rejete','bloque') NOT NULL DEFAULT 'en_attente',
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
                  image_path VARCHAR(255) NULL DEFAULT NULL,
                  fichier_path VARCHAR(255) NULL DEFAULT NULL,
                  fichier_nom VARCHAR(150) NULL DEFAULT NULL,
                  lien_externe VARCHAR(500) NULL DEFAULT NULL,
                  statut ENUM('publiee', 'masquee', 'signalee', 'supprimee') NOT NULL DEFAULT 'publiee',
                  date_publication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  id_utilisateur INT NOT NULL,
                  id_groupe INT NOT NULL,
                  FOREIGN KEY (id_utilisateur) REFERENCES user(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_groupe) REFERENCES groupe(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS publication_like (
                  id_publication INT NOT NULL,
                  id_user INT NOT NULL,
                  type ENUM('like', 'dislike') NOT NULL DEFAULT 'like',
                  date_like DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (id_publication, id_user),
                  FOREIGN KEY (id_publication) REFERENCES publication(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS publication_signalement (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  id_publication INT NOT NULL,
                  id_utilisateur INT NOT NULL,
                  motif VARCHAR(255) NOT NULL,
                  statut ENUM('en_attente','traite') NOT NULL DEFAULT 'en_attente',
                  date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  FOREIGN KEY (id_publication) REFERENCES publication(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_utilisateur) REFERENCES user(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;

                CREATE TABLE IF NOT EXISTS commentaire (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  contenu TEXT NOT NULL,
                  date_commentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  id_publication INT NOT NULL,
                  id_utilisateur INT NOT NULL,
                  id_parent INT NULL DEFAULT NULL,
                  statut ENUM('publie', 'masque', 'signale', 'supprime') NOT NULL DEFAULT 'publie',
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
                  statut ENUM('en_attente','traite') NOT NULL DEFAULT 'en_attente',
                  date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  FOREIGN KEY (id_commentaire) REFERENCES commentaire(id) ON DELETE CASCADE,
                  FOREIGN KEY (id_utilisateur) REFERENCES user(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;
            ");

            // Migrations douces des colonnes sur tables pré-existantes
            $gCols = $pdo->query("SHOW COLUMNS FROM groupe")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('logo', $gCols)) {
                $pdo->exec("ALTER TABLE groupe ADD COLUMN logo VARCHAR(255) NULL DEFAULT NULL AFTER regles");
            }
            $pdo->exec("ALTER TABLE groupe MODIFY COLUMN statut ENUM('en_attente','approuve','rejete','bloque') NOT NULL DEFAULT 'en_attente'");

            $mCols = $pdo->query("SHOW COLUMNS FROM membre_groupe")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('statut', $mCols)) {
                $pdo->exec("ALTER TABLE membre_groupe ADD COLUMN statut ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'accepte'");
            }
            if (!in_array('date_demande', $mCols)) {
                $pdo->exec("ALTER TABLE membre_groupe ADD COLUMN date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
            }

            $pCols = $pdo->query("SHOW COLUMNS FROM publication")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('image_path', $pCols)) {
                $pdo->exec("ALTER TABLE publication ADD COLUMN image_path VARCHAR(255) NULL DEFAULT NULL AFTER type_publication");
            }
            if (!in_array('fichier_path', $pCols)) {
                $pdo->exec("ALTER TABLE publication ADD COLUMN fichier_path VARCHAR(255) NULL DEFAULT NULL AFTER image_path");
            }
            if (!in_array('fichier_nom', $pCols)) {
                $pdo->exec("ALTER TABLE publication ADD COLUMN fichier_nom VARCHAR(150) NULL DEFAULT NULL AFTER fichier_path");
            }
            if (!in_array('lien_externe', $pCols)) {
                $pdo->exec("ALTER TABLE publication ADD COLUMN lien_externe VARCHAR(500) NULL DEFAULT NULL AFTER fichier_nom");
            }
            $pdo->exec("ALTER TABLE publication MODIFY COLUMN statut ENUM('publiee','masquee','signalee','supprimee') NOT NULL DEFAULT 'publiee'");

            $plCols = $pdo->query("SHOW COLUMNS FROM publication_like")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('type', $plCols)) {
                $pdo->exec("ALTER TABLE publication_like ADD COLUMN type ENUM('like','dislike') NOT NULL DEFAULT 'like' AFTER id_user");
            }

            $pdo->exec("ALTER TABLE commentaire MODIFY COLUMN statut ENUM('publie','masque','signale','supprime') NOT NULL DEFAULT 'publie'");

            $csCols = $pdo->query("SHOW COLUMNS FROM commentaire_signalement")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('statut', $csCols)) {
                $pdo->exec("ALTER TABLE commentaire_signalement ADD COLUMN statut ENUM('en_attente','traite') NOT NULL DEFAULT 'en_attente' AFTER motif");
            }

            // Assurer compte admin + utilisateurs patients aléatoires
            $hash = '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O';
            $pdo->exec("
                INSERT IGNORE INTO user (nom, prenom, email, identifiant, mot_de_passe, role) VALUES
                ('Admin', 'THE MEDIX', 'admin@themedix.tn', 'admin', '$hash', 'admin'),
                ('Khelifi', 'Youssef', 'youssef@themedix.tn', 'youssef.k', '$hash', 'patient'),
                ('Gharbi', 'Meriem', 'meriem@themedix.tn', 'meriem.g', '$hash', 'patient'),
                ('Bouazizi', 'Mehdi', 'mehdi@themedix.tn', 'mehdi.b', '$hash', 'patient'),
                ('Haddad', 'Nour', 'nour@themedix.tn', 'nour.h', '$hash', 'patient'),
                ('Jebali', 'Sami', 'sami@themedix.tn', 'sami.j', '$hash', 'patient'),
                ('Ferjani', 'Lina', 'lina@themedix.tn', 'lina.f', '$hash', 'patient'),
                ('Chaabane', 'Ines', 'ines@themedix.tn', 'ines.c', '$hash', 'patient'),
                ('Dridi', 'Rami', 'rami@themedix.tn', 'rami.d', '$hash', 'patient')
            ");
        } catch (Exception $e) {
            // Silencieux si déjà configuré
        }
    }

    public static function getDatabaseInfo(): array
    {
        $db = self::gabsi_community_and_forum_getConnexion();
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

function gabsi_community_and_forum_getConnexion(): PDO
{
    return GabsiConfig::gabsi_community_and_forum_getConnexion();
}

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    if (php_sapi_name() === 'cli') {
        try {
            $info = GabsiConfig::getDatabaseInfo();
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
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Diagnostic Base de Données - THE MEDIX</title>';
        echo '<link rel="stylesheet" href="/css/gabsi_community_and_forum/dossier.css"></head><body style="padding:2rem"><div class="card" style="max-width:650px;margin:auto">';
        try {
            $info = GabsiConfig::getDatabaseInfo();
            echo '<h2 style="margin-bottom:1rem">Diagnostic Base de Données — THE MEDIX</h2>';
            echo '<p class="chip fait" style="margin-bottom:1rem"><i></i>Connexion MySQL réussie (' . htmlspecialchars($info['database']) . ')</p>';
            echo '<dl style="display:grid;grid-template-columns:1fr auto;gap:.5rem 1rem;margin-bottom:1.25rem">';
            foreach ($info['counts'] as $t => $c) {
                echo '<dt>' . htmlspecialchars($t) . '</dt><dd><span class="chip prog"><i></i>' . $c . ' enregistrement(s)</span></dd>';
            }
            echo '</dl><a href="index.php" class="btn pri">Retour à THE MEDIX</a>';
        } catch (Exception $e) {
            echo '<p class="chip retard"><i></i>Erreur : ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
        echo '</div></body></html>';
    }
}
