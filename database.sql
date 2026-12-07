CREATE DATABASE IF NOT EXISTS healthconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE healthconnect;

-- Table des utilisateurs (patients et admin)
CREATE TABLE IF NOT EXISTS user (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  identifiant VARCHAR(30) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('patient','admin') NOT NULL DEFAULT 'patient'
) ENGINE=InnoDB;

-- Table des groupes de soutien (statut initial 'en_attente' avant approbation admin + logo)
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

-- Table des membres de groupe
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

-- Table des invitations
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

-- Table des publications (avec image, fichier joint, lien externe, statut modération)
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

-- Table des likes / dislikes de publications
CREATE TABLE IF NOT EXISTS publication_like (
  id_publication INT NOT NULL,
  id_user INT NOT NULL,
  type ENUM('like', 'dislike') NOT NULL DEFAULT 'like',
  date_like DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_publication, id_user),
  FOREIGN KEY (id_publication) REFERENCES publication(id) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table des signalements de publications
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

-- Table des commentaires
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

-- Table des likes de commentaires
CREATE TABLE IF NOT EXISTS commentaire_like (
  id_commentaire INT NOT NULL,
  id_user INT NOT NULL,
  date_like DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_commentaire, id_user),
  FOREIGN KEY (id_commentaire) REFERENCES commentaire(id) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table des signalements de commentaires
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

-- Comptes de démonstration (mot de passe : admin123)
INSERT INTO user (id, nom, prenom, email, identifiant, mot_de_passe, role) VALUES
(1, 'Admin', 'THE MEDIX', 'admin@themedix.tn', 'admin', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'admin'),
(2, 'Sassi', 'Walid', 'patient@themedix.tn', 'patient1', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(3, 'Ben Ali', 'Sarra', 'sarra@themedix.tn', 'sarra', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(4, 'Mansour', 'Karim', 'karim@themedix.tn', 'karim', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(5, 'Trabelsi', 'Amel', 'amel@themedix.tn', 'amel', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(6, 'Khelifi', 'Youssef', 'youssef@themedix.tn', 'youssef.k', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(7, 'Gharbi', 'Meriem', 'meriem@themedix.tn', 'meriem.g', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(8, 'Bouazizi', 'Mehdi', 'mehdi@themedix.tn', 'mehdi.b', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(9, 'Haddad', 'Nour', 'nour@themedix.tn', 'nour.h', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(10, 'Jebali', 'Sami', 'sami@themedix.tn', 'sami.j', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient'),
(11, 'Ferjani', 'Lina', 'lina@themedix.tn', 'lina.f', '$2b$10$4S1e4JNRsuIJCz1msPXTauwefXsBF13tqHZPkwNjUG/0I7P6Zag0O', 'patient')
ON DUPLICATE KEY UPDATE id=id;

-- Groupes initiaux
INSERT INTO groupe (id, nom, description, regles, statut, motif_rejet, id_createur) VALUES
(1, 'Vivre avec le diabète', 'Échanges entre patients sur le quotidien, la glycémie et les astuces diététiques.', 'Respecter les autres. Ne pas donner de conseil médical non vérifié.', 'approuve', NULL, 3),
(2, 'Cuisine saine & Diététique', 'Recettes équilibrées, idées de repas et substituts pour limiter le sucre.', 'Partager des recettes saines. Rester bienveillant et positif.', 'approuve', NULL, 2),
(3, 'Sport et santé active', 'Se motiver mutuellement et partager ses séances d activité physique adaptée.', 'Respect, écoute et encouragement mutuel entre les membres.', 'en_attente', NULL, 2),
(4, 'Gestion du stress & Bien-être', 'Techniques de relaxation, sommeil de qualité et gestion des émotions.', 'Pas de publicité commerciale. Bienveillance obligatoire.', 'approuve', NULL, 4)
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO membre_groupe (id_user, id_groupe, statut, date_demande, date_adhesion) VALUES
(3, 1, 'accepte', NOW(), NOW()),
(2, 1, 'accepte', NOW(), NOW()),
(4, 1, 'accepte', NOW(), NOW()),
(5, 1, 'en_attente', NOW(), NULL),
(2, 2, 'accepte', NOW(), NOW()),
(3, 2, 'accepte', NOW(), NOW()),
(4, 2, 'en_attente', NOW(), NULL),
(2, 3, 'accepte', NOW(), NOW()),
(4, 4, 'accepte', NOW(), NOW()),
(2, 4, 'accepte', NOW(), NOW())
ON DUPLICATE KEY UPDATE statut=VALUES(statut);

INSERT INTO publication (id, titre, contenu, categorie, type_publication, statut, id_utilisateur, id_groupe) VALUES
(1, 'Comment gérer les fringales de sucre en soirée ?', 'Depuis mon diagnostic récent de diabète de type 2, je ressens de fortes envies de sucré vers 21h. Quelles sont vos alternatives saines qui n impactent pas trop la glycémie ?', 'Diabète', 'question', 'publiee', 2, 1),
(2, 'Mon astuce pour stabiliser la glycémie le matin', 'Après 2 ans d ajustements, un petit-déjeuner riche en protéines et fibres (oeufs, avocat, pain complet) a divisé par deux mes pics du matin.', 'Nutrition', 'conseil', 'publiee', 3, 1),
(3, 'Reprise progressive de la marche rapide', 'Je partage mon expérience : commencer par 15 minutes de marche après le repas du midi m a énormément aidé pour la digestion et la forme générale.', 'Sport', 'experience', 'publiee', 4, 1),
(4, 'Recette de gâteau aux pommes sans sucre ajouté', 'Voici une recette délicieuse à base de compote de pommes maison et de cannelle, validée par mon nutritionniste !', 'Nutrition', 'conseil', 'publiee', 2, 2)
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO publication_like (id_publication, id_user, type) VALUES
(1, 3, 'like'), (1, 4, 'like'), (2, 2, 'like'), (2, 4, 'like'), (3, 2, 'like'), (4, 3, 'like')
ON DUPLICATE KEY UPDATE type=VALUES(type);

INSERT INTO commentaire (id, contenu, id_publication, id_utilisateur, id_parent, statut) VALUES
(1, 'Les amandes et les noix sont d excellents coupe-faims à index glycémique très bas.', 1, 3, NULL, 'publie'),
(2, 'Une infusion à la cannelle m aide beaucoup aussi pour calmer les envies de sucre.', 1, 4, NULL, 'publie'),
(3, 'Tout à fait d accord avec Karim, la cannelle est très efficace !', 1, 2, 2, 'publie'),
(4, 'Merci pour ce conseil sur les protéines, je vais tester dès demain.', 2, 2, NULL, 'publie')
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO commentaire_like (id_commentaire, id_user) VALUES
(1, 2), (2, 2), (2, 3)
ON DUPLICATE KEY UPDATE id_commentaire=id_commentaire;
