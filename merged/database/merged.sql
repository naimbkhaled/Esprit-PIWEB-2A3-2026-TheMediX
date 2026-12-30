-- Fresh install: existing application databases are replaced below.
DROP DATABASE IF EXISTS merged_auth;
DROP DATABASE IF EXISTS medix;
DROP DATABASE IF EXISTS healthconnect;
DROP DATABASE IF EXISTS bibli;
DROP DATABASE IF EXISTS medix_glycemie;
DROP DATABASE IF EXISTS vaccin;

CREATE DATABASE IF NOT EXISTS merged_auth
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE merged_auth;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  display_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'doctor', 'patient') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS task_links (
  user_id INT UNSIGNED NOT NULL,
  task VARCHAR(64) NOT NULL,
  task_user_id INT UNSIGNED NULL,
  PRIMARY KEY (user_id, task),
  CONSTRAINT fk_merged_task_link_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS task_resources (
  user_id INT UNSIGNED NOT NULL,
  task VARCHAR(8) NOT NULL,
  resource_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, task, resource_id),
  CONSTRAINT fk_merged_task_resource_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (display_name, email, password_hash, role)
VALUES
  ('Admin Demo', 'admin@bibli.test', '$2y$10$wwfV09sDjRToG5xB7WL65uWKRT9OFNZTVGSQ3AmcNakp9TZVVHArm', 'admin'),
  ('Doctor Demo', 'doctor@bibli.test', '$2y$10$wwfV09sDjRToG5xB7WL65uWKRT9OFNZTVGSQ3AmcNakp9TZVVHArm', 'doctor'),
  ('Patient Demo', 'patient@bibli.test', '$2y$10$wwfV09sDjRToG5xB7WL65uWKRT9OFNZTVGSQ3AmcNakp9TZVVHArm', 'patient')
ON DUPLICATE KEY UPDATE
  display_name = VALUES(display_name),
  role = VALUES(role),
  is_active = 1;

/* Cross-database seeds run after all schemas exist.
USE healthconnect;

INSERT INTO user (nom, prenom, email, identifiant, mot_de_passe, role)
SELECT 'Demo', 'Admin', 'admin@bibli.test', 'shared_admin_demo', '$2y$10$DnoE5VhFuUmI4tvGYw3QGujESs29LQ.zCa7wigrj95UaxG72mVnPO', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM user WHERE email = 'admin@bibli.test');

INSERT INTO user (nom, prenom, email, identifiant, mot_de_passe, role)
SELECT 'Demo', 'Patient', 'patient@bibli.test', 'shared_patient_demo', '$2y$10$DnoE5VhFuUmI4tvGYw3QGujESs29LQ.zCa7wigrj95UaxG72mVnPO', 'patient'
WHERE NOT EXISTS (SELECT 1 FROM user WHERE email = 'patient@bibli.test');

USE medix_glycemie;

INSERT INTO carnet_glycemique (patient_nom, type_diabete, objectif_min, objectif_max, remarques)
SELECT 'Patient Demo', 'Type 2', 0.70, 1.20, 'Synthetic shared-login demo record: patient@bibli.test'
WHERE NOT EXISTS (
  SELECT 1 FROM carnet_glycemique
  WHERE remarques = 'Synthetic shared-login demo record: patient@bibli.test'
);

USE vaccin;

INSERT INTO patient (nom, prenom, naissance, telephone)
SELECT 'Demo', 'Patient', '1990-01-01', '00000000'
WHERE NOT EXISTS (
  SELECT 1 FROM patient
  WHERE nom = 'Demo' AND prenom = 'Patient' AND telephone = '00000000'
);

INSERT INTO carnet (patient_id, groupe, allergies)
SELECT p.id, 'O+', NULL
FROM patient p
WHERE p.nom = 'Demo' AND p.prenom = 'Patient' AND p.telephone = '00000000'
  AND NOT EXISTS (SELECT 1 FROM carnet c WHERE c.patient_id = p.id);

USE merged_auth;

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'abdo_article', u.id
FROM users a
JOIN medix.users u ON u.email = a.email AND u.role = 'admin'
WHERE a.email = 'admin@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'abdo_article', d.id
FROM users a
JOIN medix.doctors d ON d.email = a.email
WHERE a.email = 'doctor@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'gabsi_community_and_forum', u.id
FROM users a
JOIN healthconnect.user u ON u.email = a.email AND u.role = 'admin'
WHERE a.email = 'admin@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'gabsi_community_and_forum', u.id
FROM users a
JOIN healthconnect.user u ON u.email = a.email AND u.role = 'patient'
WHERE a.email = 'patient@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'mezen_rendez_vous', u.id
FROM users a
JOIN medix.users u
  ON u.email = a.email
 AND u.role = CASE a.role WHEN 'doctor' THEN 'medecin' ELSE a.role END
WHERE a.role IN ('admin', 'doctor', 'patient')
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'naim_doissier_medicale', u.id
FROM users a
JOIN bibli.users u
  ON u.email = a.email
 AND u.role = CASE a.role WHEN 'patient' THEN 'user' ELSE a.role END
WHERE a.role IN ('admin', 'doctor', 'patient')
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT id, 'ramez_glycimie', NULL FROM users WHERE email = 'admin@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = NULL;

INSERT INTO task_links (user_id, task, task_user_id)
SELECT id, 'ramez_glycimie', NULL FROM users WHERE email = 'patient@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = NULL;

INSERT INTO task_links (user_id, task, task_user_id)
SELECT id, 'thamer_vaccination', NULL FROM users WHERE role IN ('admin', 'doctor', 'patient')
ON DUPLICATE KEY UPDATE task_user_id = NULL;

INSERT IGNORE INTO task_resources (user_id, task, resource_id)
SELECT a.id, 'ramez_glycimie', c.id
FROM users a
JOIN medix_glycemie.carnet_glycemique c
  ON c.remarques = 'Synthetic shared-login demo record: patient@bibli.test'
WHERE a.email = 'patient@bibli.test';

INSERT IGNORE INTO task_resources (user_id, task, resource_id)
SELECT a.id, 'thamer_vaccination', p.id
FROM users a
JOIN vaccin.patient p
  ON p.nom = 'Demo' AND p.prenom = 'Patient' AND p.telephone = '00000000'
WHERE a.email = 'patient@bibli.test';
*/
CREATE DATABASE IF NOT EXISTS merged_auth
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE merged_auth;

CREATE TABLE IF NOT EXISTS password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_merged_password_resets_user (user_id),
  CONSTRAINT fk_merged_password_resets_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS oauth_identities (
  provider VARCHAR(16) NOT NULL,
  provider_user_id VARCHAR(255) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (provider, provider_user_id),
  UNIQUE KEY uq_merged_oauth_user_provider (user_id, provider),
  CONSTRAINT fk_merged_oauth_identity_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
USE merged_auth;

CREATE TABLE IF NOT EXISTS user_profiles (
  user_id INT UNSIGNED PRIMARY KEY,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  date_naissance DATE NOT NULL,
  genre ENUM('homme', 'femme') NOT NULL,
  telephone VARCHAR(15) NOT NULL,
  hebergement VARCHAR(150) NULL,
  account_type ENUM('client', 'medecin') NOT NULL DEFAULT 'client',
  specialite VARCHAR(80) NULL,
  preuve_identite VARCHAR(255) NULL,
  doctor_status ENUM('en_attente', 'valide', 'refuse') NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_merged_user_profiles_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_codes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_merged_login_codes_user (user_id),
  CONSTRAINT fk_merged_login_codes_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
-- ============================================================
--  MediX — base de données
--  Import : phpMyAdmin > onglet « Importer » > choisir ce fichier
-- ============================================================
CREATE DATABASE IF NOT EXISTS medix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE medix;

DROP TABLE IF EXISTS articles;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS mesures;

CREATE TABLE categories (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(60) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE articles (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre            VARCHAR(150) NOT NULL,
  category_id      INT UNSIGNED NOT NULL,
  date_publication DATE NOT NULL,
  source           VARCHAR(100) NOT NULL,
  image            VARCHAR(255) NOT NULL DEFAULT '',
  chapeau          VARCHAR(300) NOT NULL DEFAULT '',
  contenu          TEXT NOT NULL,
  statut           ENUM('pub','draft') NOT NULL DEFAULT 'pub',
  votes            INT UNSIGNED NOT NULL DEFAULT 0,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_articles_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  INDEX idx_statut_date (statut, date_publication)
) ENGINE=InnoDB;

CREATE TABLE mesures (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  valeur     DECIMAL(6,2) NOT NULL,
  unite      ENUM('mg/dL','mmol/L') NOT NULL DEFAULT 'mg/dL',
  horodatage DATETIME NOT NULL,
  source     ENUM('relais mobile','API fabricant','saisie manuelle') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_horodatage (horodatage)
) ENGINE=InnoDB;

-- ----- Données de démonstration -----
INSERT INTO categories (nom) VALUES
  ('Nutrition'),
  ('Activité'),
  ('Prévention'),
  ('Sommeil'),
  ('Santé mentale');

INSERT INTO articles (titre, category_id, date_publication, source, chapeau, contenu, statut, votes) VALUES
  ('Alimentation équilibrée : les bases essentielles', (SELECT id FROM categories WHERE nom='Nutrition'), '2024-05-12', 'Santé Publique France', 'Une alimentation équilibrée apporte à l''organisme les nutriments nécessaires à son bon fonctionnement et contribue à prévenir de nombreuses maladies.', 'Les groupes d''aliments | Chaque famille d''aliments a un rôle précis : les fruits et légumes apportent vitamines et fibres, les féculents l''énergie, les protéines servent à construire et réparer les tissus.
- Fruits et légumes
- Féculents et céréales complètes
- Protéines : viandes, poissons, œufs, légumineuses
- Produits laitiers
Conseils pratiques au quotidien | Variez les plats, cuisinez à la maison quand c''est possible et lisez les étiquettes pour limiter le sel et le sucre ajoutés.
> la moitié de l''assiette devrait être composée de légumes.
Prévenir les carences | Fatigue persistante, cheveux cassants, crampes : certains signes peuvent révéler une carence. Les femmes enceintes, les seniors et les personnes suivant un régime strict sont plus exposés. En cas de doute, consultez un médecin.', 'pub', 128),
  ('Bouger au quotidien : par où commencer ?', (SELECT id FROM categories WHERE nom='Activité'), '2024-06-03', 'OMS', 'Pas besoin de s''inscrire en salle : de petits gestes répétés chaque jour suffisent à améliorer sa santé cardiovasculaire et son moral.', 'Les recommandations | Les adultes devraient viser au moins 150 minutes d''activité d''intensité modérée par semaine, réparties sur plusieurs jours.
Idées simples | Intégrez le mouvement à votre routine :
- Monter les escaliers plutôt que l''ascenseur
- Marcher 10 minutes après chaque repas
- Descendre un arrêt plus tôt
- S''étirer toutes les heures au bureau
> commencez petit : 10 minutes par jour valent mieux que 2 heures une fois par mois.', 'pub', 96),
  ('Mieux dormir : les clés d''un sommeil réparateur', (SELECT id FROM categories WHERE nom='Sommeil'), '2024-06-18', 'Institut national du sommeil', 'Le sommeil n''est pas du temps perdu : il régule l''humeur, la mémoire, le poids et les défenses immunitaires.', 'Combien d''heures ? | La majorité des adultes ont besoin de 7 à 9 heures par nuit. La régularité des horaires compte autant que la durée.
Une bonne hygiène de sommeil | Quelques habitudes aident à s''endormir plus facilement :
- Éteindre les écrans 1 heure avant le coucher
- Garder la chambre fraîche, sombre et silencieuse
- Éviter la caféine après 16 h
- Se lever à heure fixe, même le week-end
Quand consulter ? | Si les difficultés persistent plus de trois semaines, ou en cas de ronflements importants et de fatigue diurne, parlez-en à votre médecin.', 'pub', 214),
  ('Gérer le stress au quotidien', (SELECT id FROM categories WHERE nom='Santé mentale'), '2024-07-02', 'Santé Publique France', 'Le stress est une réaction normale, mais lorsqu''il devient chronique il pèse sur le corps comme sur l''esprit.', 'Reconnaître les signaux | Tensions musculaires, irritabilité, troubles du sommeil, difficultés de concentration : ces signes doivent alerter.
Des techniques simples | La respiration lente (5 secondes d''inspiration, 5 secondes d''expiration), la marche et les pauses régulières réduisent rapidement la tension.
> parler à un proche ou à un professionnel est un signe de force, pas de faiblesse.', 'pub', 87),
  ('Vaccination des adultes : faire le point', (SELECT id FROM categories WHERE nom='Prévention'), '2024-07-15', 'Ministère de la Santé', 'On pense souvent que la vaccination concerne surtout les enfants. Pourtant, certains rappels sont essentiels à l''âge adulte.', 'Les rappels à connaître | Diphtérie, tétanos et poliomyélite nécessitent des rappels à âges réguliers. La grippe saisonnière est recommandée pour les personnes à risque et les plus de 65 ans.
Où se faire vacciner ? | Votre médecin traitant, un pharmacien ou un centre de vaccination peuvent vous vacciner. Vérifiez votre carnet de santé pour savoir où vous en êtes.', 'pub', 143),
  ('Bien s''hydrater : combien boire par jour ?', (SELECT id FROM categories WHERE nom='Nutrition'), '2024-08-01', 'Santé Publique France', 'L''eau représente environ 60 % du corps humain. Une hydratation insuffisante affecte la concentration, l''énergie et la digestion.', 'Les besoins | En moyenne, il faut boire environ 1,5 litre d''eau par jour, davantage en cas de chaleur ou d''effort physique.
Reconnaître la déshydratation | Soif intense, urines foncées, maux de tête et fatigue sont les premiers signes.
> n''attendez pas d''avoir soif : gardez une bouteille à portée de main.', 'pub', 61),
  ('Diabète : pourquoi dépister tôt ?', (SELECT id FROM categories WHERE nom='Prévention'), '2024-08-20', 'Assurance Maladie', 'Le diabète de type 2 évolue souvent sans symptômes pendant des années. Un dépistage précoce permet d''éviter de nombreuses complications.', 'Qui doit se faire dépister ? | Les personnes en surpoids, de plus de 45 ans, ou ayant des antécédents familiaux de diabète sont les plus concernées.
Suivre sa glycémie | Une glycémie à jeun normale se situe en général entre 70 et 100 mg/dL. Un suivi régulier, comme celui proposé dans le tableau de bord de glycémie MediX, aide à repérer les écarts.
> seul un professionnel de santé peut poser un diagnostic.', 'pub', 175),
  ('Sédentarité et écrans : limiter les effets', (SELECT id FROM categories WHERE nom='Activité'), '2024-09-05', 'OMS', 'Passer de longues heures assis, devant un écran, augmente les risques cardiovasculaires même chez les personnes actives.', 'Casser la position assise | Levez-vous au moins quelques minutes toutes les 30 à 60 minutes : marcher, s''étirer ou simplement rester debout aide à relancer la circulation.
Protéger ses yeux | Appliquez la règle du 20-20-20 : toutes les 20 minutes, regardez un point situé à 6 mètres pendant 20 secondes.', 'pub', 54);

INSERT INTO mesures (valeur, unite, horodatage, source) VALUES
  (118, 'mg/dL', '2026-11-15 09:15:00', 'relais mobile'),
  (72, 'mg/dL', '2026-11-15 04:00:00', 'API fabricant'),
  (95, 'mg/dL', '2026-11-15 00:10:00', 'relais mobile'),
  (150, 'mg/dL', '2026-11-15 07:30:00', 'relais mobile'),
  (186, 'mg/dL', '2026-11-14 16:30:00', 'API fabricant'),
  (64, 'mg/dL', '2026-11-14 03:10:00', 'saisie manuelle'),
  (112, 'mg/dL', '2026-11-13 08:00:00', 'relais mobile'),
  (131, 'mg/dL', '2026-11-12 12:20:00', 'API fabricant'),
  (6.5, 'mmol/L', '2026-11-11 18:45:00', 'saisie manuelle'),
  (119, 'mg/dL', '2026-11-10 07:50:00', 'relais mobile'),
  (124, 'mg/dL', '2026-11-05 09:00:00', 'API fabricant'),
  (116, 'mg/dL', '2026-10-29 08:30:00', 'relais mobile'),
  (126, 'mg/dL', '2026-10-22 10:15:00', 'API fabricant');

CREATE TABLE doctors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_complet VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE abdo_article_patients (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT UNSIGNED NOT NULL,
  nom_complet VARCHAR(150) NOT NULL,
  date_naissance DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_merged_abdo_portal_patients_doctor
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
  INDEX idx_patients_doctor (doctor_id, nom_complet)
) ENGINE=InnoDB;

ALTER TABLE articles
  MODIFY statut ENUM('pub','draft','pending') NOT NULL DEFAULT 'pub',
  ADD COLUMN doctor_id INT UNSIGNED NULL AFTER category_id,
  ADD COLUMN reviewed_at DATETIME NULL AFTER created_at,
  ADD CONSTRAINT fk_merged_abdo_portal_articles_doctor
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
  ADD INDEX idx_articles_doctor_status (doctor_id, statut);

ALTER TABLE mesures
  MODIFY source ENUM('relais mobile','API fabricant','saisie manuelle','saisie médecin') NOT NULL,
  ADD COLUMN patient_id INT UNSIGNED NULL AFTER id,
  ADD CONSTRAINT fk_merged_abdo_portal_mesures_patient
    FOREIGN KEY (patient_id) REFERENCES abdo_article_patients(id) ON DELETE RESTRICT,
  ADD INDEX idx_mesures_patient_time (patient_id, horodatage);

CREATE TABLE patient_targets (
  patient_id INT UNSIGNED PRIMARY KEY,
  min_mg DECIMAL(6,2) NOT NULL DEFAULT 70,
  max_mg DECIMAL(6,2) NOT NULL DEFAULT 180,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_merged_abdo_portal_targets_patient
    FOREIGN KEY (patient_id) REFERENCES abdo_article_patients(id) ON DELETE CASCADE,
  CONSTRAINT chk_patient_targets_range CHECK (min_mg >= 20 AND max_mg <= 600 AND min_mg < max_mg)
) ENGINE=InnoDB;

CREATE TABLE clinical_notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id INT UNSIGNED NOT NULL,
  doctor_id INT UNSIGNED NOT NULL,
  measure_id INT UNSIGNED NULL,
  period_start DATE NULL,
  period_end DATE NULL,
  note TEXT NOT NULL,
  visibility ENUM('doctor','patient') NOT NULL DEFAULT 'doctor',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_merged_abdo_portal_notes_patient
    FOREIGN KEY (patient_id) REFERENCES abdo_article_patients(id) ON DELETE RESTRICT,
  CONSTRAINT fk_merged_abdo_portal_notes_doctor
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
  CONSTRAINT fk_merged_abdo_portal_notes_measure
    FOREIGN KEY (measure_id) REFERENCES mesures(id) ON DELETE RESTRICT,
  INDEX idx_notes_patient_time (patient_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE article_recommendations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT UNSIGNED NOT NULL,
  patient_id INT UNSIGNED NOT NULL,
  article_id INT UNSIGNED NOT NULL,
  note VARCHAR(300) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_merged_abdo_portal_recommendations_doctor
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
  CONSTRAINT fk_merged_abdo_portal_recommendations_patient
    FOREIGN KEY (patient_id) REFERENCES abdo_article_patients(id) ON DELETE RESTRICT,
  CONSTRAINT fk_merged_abdo_portal_recommendations_article
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE RESTRICT,
  INDEX idx_recommendations_patient (patient_id, created_at)
) ENGINE=InnoDB;

INSERT INTO doctors (nom_complet, email)
VALUES ('Doctor Demo', 'doctor@bibli.test');

INSERT INTO abdo_article_patients (doctor_id, nom_complet, date_naissance)
SELECT id, 'Patient Demo', '1990-01-01'
FROM doctors
WHERE email = 'doctor@bibli.test';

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
CREATE DATABASE IF NOT EXISTS medix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE medix;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS lignes_ordonnance;
DROP TABLE IF EXISTS ordonnances;
DROP TABLE IF EXISTS fiche_rendez_vous;
DROP TABLE IF EXISTS rendez_vous;
DROP TABLE IF EXISTS medecins;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('patient', 'medecin', 'admin') NOT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    statut ENUM('actif', 'suspendu') NOT NULL DEFAULT 'actif',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE patients (
    user_id INT PRIMARY KEY,
    date_naissance DATE DEFAULT NULL,
    groupe_sanguin VARCHAR(10) DEFAULT NULL,
    allergies TEXT DEFAULT NULL,
    CONSTRAINT fk_patients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medecins (
    user_id INT PRIMARY KEY,
    specialite VARCHAR(120) NOT NULL,
    numero_ordre VARCHAR(60) NOT NULL,
    cabinet VARCHAR(190) NOT NULL,
    CONSTRAINT fk_medecins_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rendez_vous (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    medecin_id INT NOT NULL,
    date_heure DATETIME NOT NULL,
    motif VARCHAR(255) NOT NULL,
    statut ENUM('en_attente', 'confirme', 'termine', 'annule', 'refuse') NOT NULL DEFAULT 'en_attente',
    motif_refus VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_medecin_date (medecin_id, date_heure),
    CONSTRAINT fk_rdv_patient FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_rdv_medecin FOREIGN KEY (medecin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fiche_rendez_vous (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rendez_vous_id INT NOT NULL UNIQUE,
    symptomes TEXT NOT NULL,
    antecedents TEXT DEFAULT NULL,
    medicaments_en_cours TEXT DEFAULT NULL,
    allergies TEXT DEFAULT NULL,
    questions_au_medecin TEXT DEFAULT NULL,
    remarques TEXT DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_fiche_rdv FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ordonnances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medecin_id INT NOT NULL,
    patient_id INT NOT NULL,
    rendez_vous_id INT DEFAULT NULL,
    date_emission DATE NOT NULL,
    diagnostic VARCHAR(255) NOT NULL,
    remarques TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ord_medecin FOREIGN KEY (medecin_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ord_patient FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ord_rdv FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lignes_ordonnance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ordonnance_id INT NOT NULL,
    medicament VARCHAR(150) NOT NULL,
    dosage VARCHAR(80) NOT NULL,
    forme VARCHAR(80) NOT NULL,
    frequence VARCHAR(120) NOT NULL,
    duree VARCHAR(80) NOT NULL,
    quantite VARCHAR(60) NOT NULL,
    instructions TEXT DEFAULT NULL,
    CONSTRAINT fk_ligne_ord FOREIGN KEY (ordonnance_id) REFERENCES ordonnances(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
USE medix;

INSERT INTO users (id, nom, prenom, email, mot_de_passe, role, telephone, statut, created_at) VALUES
(1, 'Admin', 'Système', 'admin@gmail.com', '$2y$10$ebBRdd8qGt/VZ2crQlvhU.zEXpHR8Ug/HusRaRmtmjPT0pEAbEhCO', 'admin', '01 40 00 00 01', 'actif', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2, 'Bernard', 'Claire', 'claire.bernard@medix.fr', '$2y$10$Ppby2jekD9S4Yv1XltC2xOPqYkk1q3ksAMG3HYUUQWYAV7Fp5B4om', 'medecin', '06 11 22 33 44', 'actif', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(3, 'Morel', 'Thomas', 'thomas.morel@medix.fr', '$2y$10$Ppby2jekD9S4Yv1XltC2xOPqYkk1q3ksAMG3HYUUQWYAV7Fp5B4om', 'medecin', '06 22 33 44 55', 'actif', DATE_SUB(NOW(), INTERVAL 22 DAY)),
(4, 'Lefevre', 'Nadia', 'nadia.lefevre@medix.fr', '$2y$10$Ppby2jekD9S4Yv1XltC2xOPqYkk1q3ksAMG3HYUUQWYAV7Fp5B4om', 'medecin', '06 33 44 55 66', 'actif', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(5, 'Dupont', 'Lucas', 'lucas.dupont@medix.fr', '$2y$10$kqdSdEOuQJWSU04ok7D.1.EsZcmFrP8v2uovfYXmnBgniR8e.jY2C', 'patient', '06 44 55 66 77', 'actif', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(6, 'Martin', 'Sophie', 'sophie.martin@medix.fr', '$2y$10$kqdSdEOuQJWSU04ok7D.1.EsZcmFrP8v2uovfYXmnBgniR8e.jY2C', 'patient', '06 55 66 77 88', 'actif', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(7, 'Petit', 'Amine', 'amine.petit@medix.fr', '$2y$10$kqdSdEOuQJWSU04ok7D.1.EsZcmFrP8v2uovfYXmnBgniR8e.jY2C', 'patient', '06 66 77 88 99', 'actif', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(8, 'Rousseau', 'Camille', 'camille.rousseau@medix.fr', '$2y$10$kqdSdEOuQJWSU04ok7D.1.EsZcmFrP8v2uovfYXmnBgniR8e.jY2C', 'patient', '06 77 88 99 00', 'actif', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(9, 'Garnier', 'Hugo', 'hugo.garnier@medix.fr', '$2y$10$kqdSdEOuQJWSU04ok7D.1.EsZcmFrP8v2uovfYXmnBgniR8e.jY2C', 'patient', '06 88 99 00 11', 'actif', DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO medecins (user_id, specialite, numero_ordre, cabinet) VALUES
(2, 'Cardiologie', 'ORD-75-10482', 'Cabinet Saint-Germain, 14 rue de Rennes, Paris'),
(3, 'Médecine générale', 'ORD-75-20819', 'Centre Médical Bastille, 8 boulevard Richard-Lenoir, Paris'),
(4, 'Pédiatrie', 'ORD-69-33910', 'Clinique des Lilas, 22 avenue Pasteur, Lyon');

INSERT INTO patients (user_id, date_naissance, groupe_sanguin, allergies) VALUES
(5, '1992-04-18', 'A+', 'Pénicilline'),
(6, '1987-11-03', 'O+', 'Pollen de bouleau, arachides'),
(7, '1999-07-24', 'B+', 'Aucune allergie connue'),
(8, '1978-02-11', 'AB-', 'Aspirine'),
(9, '2004-09-29', 'O-', 'Lactose');

INSERT INTO rendez_vous (id, patient_id, medecin_id, date_heure, motif, statut, motif_refus, created_at) VALUES
(1, 5, 2, CONCAT(DATE_SUB(CURDATE(), INTERVAL 10 DAY), ' 09:30:00'), 'Bilan cardiaque annuel et électrocardiogramme', 'termine', NULL, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(2, 6, 3, CONCAT(DATE_SUB(CURDATE(), INTERVAL 6 DAY), ' 11:00:00'), 'Fièvre persistante et fatigue générale', 'termine', NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(3, 7, 4, CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 14:30:00'), 'Suivi vaccinal et bilan de croissance', 'termine', NULL, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(4, 5, 3, CONCAT(CURDATE(), ' 16:00:00'), 'Renouvellement traitement et contrôle tensionnel', 'confirme', NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(5, 6, 2, CONCAT(CURDATE(), ' 17:30:00'), 'Palpitations occasionnelles après effort', 'en_attente', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 5, 2, CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 10:00:00'), 'Suivi échocardiographie de contrôle', 'confirme', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7, 8, 2, CONCAT(DATE_ADD(CURDATE(), INTERVAL 3 DAY), ' 15:00:00'), 'Douleurs thoraciques légères à l effort', 'en_attente', NULL, NOW()),
(8, 9, 3, CONCAT(DATE_ADD(CURDATE(), INTERVAL 4 DAY), ' 09:00:00'), 'Certificat médical de reprise sportive', 'en_attente', NULL, NOW()),
(9, 7, 3, CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 10:30:00'), 'Consultation pour toux sèche', 'annule', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(10, 8, 4, CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 11:30:00'), 'Demande de consultation adulte en pédiatrie', 'refuse', 'La spécialité pédiatrique est réservée aux patients mineurs.', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO fiche_rendez_vous (id, rendez_vous_id, symptomes, antecedents, medicaments_en_cours, allergies, questions_au_medecin, remarques) VALUES
(1, 1, 'Essoufflement modéré lors de la montée des escaliers depuis 2 semaines.', 'Hypertension artérielle familiale.', 'Aucun traitement régulier.', 'Pénicilline', 'Faut-il prévoir un test d effort complémentaire ?', 'Jeûne non effectué avant la visite.'),
(2, 2, 'Fièvre à 38.7°C depuis 3 jours, maux de gorge et courbatures.', 'Asthme léger dans l enfance.', 'Paracétamol 1g ponctuel.', 'Pollen de bouleau, arachides', 'Combien de jours avant reprise du travail ?', NULL),
(3, 4, 'Légers maux de tête le matin et tension mesurée à 14/9 à domicile.', 'Hypertension modérée.', 'Ramipril 2.5 mg le matin.', 'Pénicilline', 'Puis-je continuer la course à pied deux fois par semaine ?', 'Relevé tensionnel des 7 derniers jours apporté.'),
(4, 6, 'Aucune gêne particulière cette semaine.', 'Bilan cardiaque du mois dernier.', 'Ramipril 2.5 mg.', 'Pénicilline', 'Résultats de l analyse sanguine précédente.', NULL);

INSERT INTO ordonnances (id, medecin_id, patient_id, rendez_vous_id, date_emission, diagnostic, remarques) VALUES
(1, 2, 5, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Hypertension artérielle légère de grade 1', 'Mesurer la tension artérielle 2 fois par semaine le matin au repos. Revoir dans 3 mois.'),
(2, 3, 6, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Syndrome grippal aigu sans complication', 'Hydratation abondante et repos pendant 48 heures. Consulter si la fièvre persiste au-delà de 5 jours.'),
(3, 4, 7, 3, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Carence légère en vitamine D et rhinite saisonnière', 'Prendre le traitement de préférence pendant un repas.');

INSERT INTO lignes_ordonnance (id, ordonnance_id, medicament, dosage, forme, frequence, duree, quantite, instructions) VALUES
(1, 1, 'Ramipril', '2.5 mg', 'Comprimé', '1 comprimé le matin', '90 jours', '3 boîtes', 'À prendre chaque matin à heure fixe avec un grand verre d eau.'),
(2, 1, 'Magnésium Marin B6', '300 mg', 'Gélule', '1 gélule matin et soir', '30 jours', '1 boîte', 'Pendant les repas.'),
(3, 2, 'Paracétamol', '1000 mg', 'Comprimé effervescent', '1 comprimé toutes les 6 heures si fièvre', '5 jours', '2 boîtes', 'Ne pas dépasser 3 g par 24 heures.'),
(4, 2, 'Sérum physiologique nasal', '0.9 %', 'Spray nasal', '1 pulvérisation par narine matin et soir', '7 jours', '1 flacon', 'Bien se moucher avant application.'),
(5, 2, 'Acétylcystéine', '200 mg', 'Sachet', '1 sachet 3 fois par jour', '6 jours', '1 boîte', 'Éviter la prise tardive après 18 heures.'),
(6, 3, 'Cholécalciférol (Vitamine D3)', '100 000 UI', 'Ampoule buvable', '1 ampoule par mois', '3 mois', '1 boîte de 3 ampoules', 'À diluer dans un peu d eau au cours du repas.'),
(7, 3, 'Cétirizine', '10 mg', 'Comprimé pelliculé', '1 comprimé le soir', '15 jours', '1 boîte', 'Peut provoquer une légère somnolence.');
-- Demo-only database for Tache 4. All accounts and records are fictional.
-- Login password for each demo account: NaimDemo2026!
CREATE DATABASE IF NOT EXISTS bibli CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bibli;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  email VARCHAR(255) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('user', 'doctor', 'admin') NOT NULL DEFAULT 'user',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  two_factor_secret VARCHAR(64) NULL,
  two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_bibli_users_username (username),
  UNIQUE KEY uq_bibli_users_email (email),
  KEY idx_bibli_users_role_active (role, is_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  UNIQUE KEY uq_bibli_password_reset_token (token_hash),
  KEY idx_bibli_password_resets_user (user_id),
  CONSTRAINT fk_bibli_password_resets_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  target VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_bibli_audit_log_admin (admin_id),
  KEY idx_bibli_audit_log_created (created_at),
  CONSTRAINT fk_bibli_audit_log_admin
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dossier_medical (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  groupe_sanguin VARCHAR(3) NULL,
  taille_cm SMALLINT UNSIGNED NULL,
  poids_kg DECIMAL(5,2) NULL,
  allergies TEXT NULL,
  medecin_traitant VARCHAR(100) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_naissance DATE NULL,
  sexe ENUM('M', 'F') NULL,
  telephone VARCHAR(20) NULL,
  profession VARCHAR(100) NULL,
  contact_urgence_nom VARCHAR(100) NULL,
  contact_urgence_tel VARCHAR(20) NULL,
  traitements_en_cours TEXT NULL,
  numero_assurance VARCHAR(50) NULL,
  UNIQUE KEY uq_bibli_dossier_user (user_id),
  KEY idx_bibli_dossier_group (groupe_sanguin),
  CONSTRAINT fk_bibli_dossier_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS antecedent_medical (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dossier_id INT UNSIGNED NOT NULL,
  type ENUM('maladie_chronique', 'chirurgie', 'hospitalisation', 'familial', 'autre') NOT NULL,
  titre VARCHAR(150) NOT NULL,
  description TEXT NULL,
  date_evenement DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_bibli_antecedent_dossier_date (dossier_id, date_evenement),
  CONSTRAINT fk_bibli_antecedent_dossier
    FOREIGN KEY (dossier_id) REFERENCES dossier_medical(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultation_note (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dossier_id INT UNSIGNED NOT NULL,
  doctor_id INT UNSIGNED NOT NULL,
  motif VARCHAR(200) NOT NULL,
  diagnostic TEXT NULL,
  prescription TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_bibli_note_dossier_created (dossier_id, created_at),
  KEY idx_bibli_note_doctor (doctor_id),
  CONSTRAINT fk_bibli_note_dossier
    FOREIGN KEY (dossier_id) REFERENCES dossier_medical(id) ON DELETE CASCADE,
  CONSTRAINT fk_bibli_note_doctor
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO users (username, email, password, role)
VALUES
  ('admin_demo', 'admin@bibli.test', '$2y$10$YwqBYwt0XKlO.OYg6sgsnejHDnhuzmwL9/phbMobDR3cbJ/Fa1cPS', 'admin'),
  ('doctor_demo', 'doctor@bibli.test', '$2y$10$YwqBYwt0XKlO.OYg6sgsnejHDnhuzmwL9/phbMobDR3cbJ/Fa1cPS', 'doctor'),
  ('patient_demo', 'patient@bibli.test', '$2y$10$YwqBYwt0XKlO.OYg6sgsnejHDnhuzmwL9/phbMobDR3cbJ/Fa1cPS', 'user')
ON DUPLICATE KEY UPDATE
  password = VALUES(password),
  role = VALUES(role),
  is_active = 1;

SET @demo_admin_id = (SELECT id FROM users WHERE email = 'admin@bibli.test' LIMIT 1);
SET @demo_doctor_id = (SELECT id FROM users WHERE email = 'doctor@bibli.test' LIMIT 1);
SET @demo_patient_id = (SELECT id FROM users WHERE email = 'patient@bibli.test' LIMIT 1);

INSERT INTO dossier_medical
  (user_id, groupe_sanguin, taille_cm, poids_kg, allergies, medecin_traitant,
   date_naissance, sexe, telephone, profession, contact_urgence_nom,
   contact_urgence_tel, traitements_en_cours, numero_assurance)
SELECT @demo_patient_id, 'O+', 168, 64.50, 'Aucune (donnee fictive)',
       'Dr Demo', '1990-04-12', 'F', '0000000000', 'Demonstration',
       'Contact Demo', '0000000000', 'Aucun (donnee fictive)', 'DEMO-0001'
WHERE @demo_patient_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM dossier_medical WHERE user_id = @demo_patient_id);

SET @demo_dossier_id = (
  SELECT id FROM dossier_medical WHERE user_id = @demo_patient_id LIMIT 1
);

INSERT INTO antecedent_medical (dossier_id, type, titre, description, date_evenement)
SELECT @demo_dossier_id, 'autre', 'Antecedent fictif',
       'Enregistrement de demonstration uniquement.', '2020-01-01'
WHERE @demo_dossier_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM antecedent_medical
    WHERE dossier_id = @demo_dossier_id AND titre = 'Antecedent fictif'
  );

INSERT INTO consultation_note (dossier_id, doctor_id, motif, diagnostic, prescription)
SELECT @demo_dossier_id, @demo_doctor_id, 'Consultation de demonstration',
       'Donnees fictives de demonstration.', 'Aucune prescription reelle.'
WHERE @demo_dossier_id IS NOT NULL
  AND @demo_doctor_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM consultation_note
    WHERE dossier_id = @demo_dossier_id AND motif = 'Consultation de demonstration'
  );

INSERT INTO audit_log (admin_id, action, target)
SELECT @demo_admin_id, 'demo_seed', 'Donnees fictives de demonstration'
WHERE @demo_admin_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM audit_log
    WHERE admin_id = @demo_admin_id AND action = 'demo_seed'
  );
CREATE DATABASE IF NOT EXISTS medix_glycemie CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE medix_glycemie;
DROP TABLE IF EXISTS mesure_glycemique;
DROP TABLE IF EXISTS carnet_glycemique;
CREATE TABLE carnet_glycemique (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_nom VARCHAR(100) NOT NULL,
  type_diabete ENUM('Type 1','Type 2','Gestationnel') NOT NULL,
  objectif_min DECIMAL(4,2) NOT NULL DEFAULT 0.70,
  objectif_max DECIMAL(4,2) NOT NULL DEFAULT 1.20,
  remarques TEXT NULL,
  date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE mesure_glycemique (
  id INT AUTO_INCREMENT PRIMARY KEY,
  carnet_id INT NOT NULL,
  valeur DECIMAL(4,2) NOT NULL,
  date_mesure DATETIME NOT NULL,
  moment ENUM('À jeun','Avant repas','Après repas','Coucher','Autre') NOT NULL,
  commentaire VARCHAR(255) NULL,
  CONSTRAINT fk_mesure_carnet FOREIGN KEY (carnet_id) REFERENCES carnet_glycemique(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT INTO carnet_glycemique (patient_nom,type_diabete,objectif_min,objectif_max,remarques) VALUES
('Ahmed Ben Salah','Type 2',0.70,1.20,'Traitement par metformine'),
('Salma Trabelsi','Type 1',0.80,1.40,'Pompe à insuline');
INSERT INTO mesure_glycemique (carnet_id,valeur,date_mesure,moment,commentaire) VALUES
(1,1.05,NOW() - INTERVAL 2 DAY,'À jeun',NULL),(1,1.58,NOW() - INTERVAL 2 DAY,'Après repas','Repas copieux'),
(1,0.95,NOW() - INTERVAL 1 DAY,'À jeun',NULL),(2,0.62,NOW() - INTERVAL 1 DAY,'Avant repas','Hypoglycémie légère'),
(2,1.20,NOW(),'À jeun',NULL);
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS vaccin CHARACTER SET utf8mb4;
USE vaccin;

-- re-runnable: removes the old tables (and their data) before creating them again
DROP TABLE IF EXISTS vaccination;
DROP TABLE IF EXISTS carnet;
DROP TABLE IF EXISTS patient;

-- patient = the User of your login project (NOT one of the 2 main entities)
CREATE TABLE patient (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  naissance DATE NOT NULL,
  telephone VARCHAR(15) NOT NULL
) ENGINE=InnoDB;

-- main entity 1
CREATE TABLE carnet (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL UNIQUE,                 -- one carnet per patient
  groupe ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  allergies VARCHAR(150) NULL,
  FOREIGN KEY (patient_id) REFERENCES patient(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- main entity 2
CREATE TABLE vaccination (
  id INT AUTO_INCREMENT PRIMARY KEY,
  carnet_id INT NOT NULL,
  vaccin VARCHAR(60) NOT NULL,
  dose TINYINT NOT NULL,
  date_vaccin DATE NOT NULL,
  prochaine DATE NULL,
  fait TINYINT(1) NOT NULL DEFAULT 0,
  relance TINYINT(1) NOT NULL DEFAULT 0,          -- set when the doctor/admin clicks "Relancer"
  preuve VARCHAR(255) NULL,                       -- uploaded certificate
  FOREIGN KEY (carnet_id) REFERENCES carnet(id) ON DELETE CASCADE   -- 1-N
) ENGINE=InnoDB;

-- ---------------- demo data (dates are relative to today) ----------------
INSERT INTO patient (nom,prenom,naissance,telephone) VALUES
('Ben Ali','Sami','1976-07-23','76107047'),
('Trabelsi','Amira','1991-08-27','48992954'),
('Mansouri','Yassine','2015-09-06','87791247'),
('Gharbi','Nour','1985-01-01','69801043'),
('Jebali','Karim','2009-02-05','51172431'),
('Haddad','Salma','1984-12-02','78633808'),
('Khelifi','Omar','2007-10-15','24572805'),
('Bouazizi','Ines','1997-09-16','35543729'),
('Sassi','Walid','2002-01-05','31873423'),
('Mejri','Mariem','1970-01-15','41622288'),
('Chaabane','Hatem','1998-07-16','40279975'),
('Zouari','Rania','1978-11-02','83074549'),
('Ayari','Aymen','1985-02-25','46491545'),
('Dridi','Lina','1981-11-26','97949053');
INSERT INTO carnet (patient_id,groupe,allergies) VALUES
(1,'A+',NULL),
(2,'O+',NULL),
(3,'B+','Pénicilline'),
(4,'AB+',NULL),
(5,'O-','Arachides'),
(6,'A-',NULL),
(7,'B-','Latex'),
(8,'O+',NULL),
(9,'A+',NULL),
(10,'O+','Pollen'),
(11,'B+',NULL);
INSERT INTO vaccination (carnet_id,vaccin,dose,date_vaccin,prochaine,fait,relance) VALUES
(1,'BCG',1,CURDATE() + INTERVAL 12 DAY,NULL,0,0),
(1,'Varicelle',1,CURDATE() - INTERVAL 10 DAY,NULL,1,0),
(1,'Rappel DTC-Polio',1,CURDATE() - INTERVAL 24 DAY,NULL,1,0),
(2,'Tétanos',2,CURDATE() - INTERVAL 46 DAY,NULL,1,0),
(2,'Rappel DTC-Polio',1,CURDATE() - INTERVAL 32 DAY,NULL,1,0),
(2,'Grippe',1,CURDATE() + INTERVAL 16 DAY,NULL,0,0),
(2,'DTC-Polio',1,CURDATE() - INTERVAL 39 DAY,NULL,1,0),
(2,'Hépatite B',1,CURDATE() - INTERVAL 4 DAY,NULL,0,1),
(2,'HPV',1,CURDATE() - INTERVAL 23 DAY,NULL,1,0),
(3,'Tétanos',2,CURDATE() - INTERVAL 12 DAY,NULL,1,0),
(3,'ROR',1,CURDATE() - INTERVAL 44 DAY,NULL,1,0),
(3,'DTC-Polio',2,CURDATE() - INTERVAL 43 DAY,NULL,1,0),
(3,'Hépatite B',1,CURDATE() - INTERVAL 11 DAY,NULL,1,0),
(3,'BCG',1,CURDATE() + INTERVAL 28 DAY,NULL,0,0),
(4,'Rappel DTC-Polio',1,CURDATE() - INTERVAL 8 DAY,NULL,0,1),
(4,'Varicelle',1,CURDATE() - INTERVAL 27 DAY,NULL,1,0),
(4,'Grippe',1,CURDATE() - INTERVAL 19 DAY,NULL,1,0),
(4,'Tétanos',2,CURDATE() - INTERVAL 19 DAY,NULL,1,0),
(4,'BCG',1,CURDATE() - INTERVAL 26 DAY,NULL,1,0),
(5,'DTC-Polio',1,CURDATE() - INTERVAL 42 DAY,NULL,1,0),
(5,'HPV',1,CURDATE() + INTERVAL 0 DAY,NULL,0,0),
(5,'Rappel DTC-Polio',1,CURDATE() - INTERVAL 12 DAY,NULL,0,0),
(5,'Hépatite B',1,CURDATE() - INTERVAL 20 DAY,NULL,0,0),
(5,'Varicelle',1,CURDATE() - INTERVAL 31 DAY,NULL,1,0),
(6,'DTC-Polio',1,CURDATE() - INTERVAL 1 DAY,NULL,0,1),
(6,'Hépatite B',1,CURDATE() - INTERVAL 16 DAY,NULL,1,0),
(6,'Grippe',1,CURDATE() + INTERVAL 8 DAY,NULL,0,0),
(6,'Tétanos',2,CURDATE() + INTERVAL 24 DAY,NULL,0,0),
(6,'BCG',1,CURDATE() - INTERVAL 5 DAY,NULL,0,1),
(7,'Grippe',1,CURDATE() - INTERVAL 29 DAY,NULL,1,0),
(7,'BCG',1,CURDATE() - INTERVAL 8 DAY,NULL,1,0),
(7,'DTC-Polio',1,CURDATE() - INTERVAL 35 DAY,NULL,1,0),
(8,'Rappel DTC-Polio',1,CURDATE() - INTERVAL 48 DAY,NULL,1,0),
(8,'DTC-Polio',2,CURDATE() - INTERVAL 46 DAY,NULL,1,0),
(8,'DTC-Polio',1,CURDATE() + INTERVAL 1 DAY,NULL,0,0),
(8,'BCG',1,CURDATE() - INTERVAL 1 DAY,NULL,0,1),
(8,'Grippe',1,CURDATE() - INTERVAL 13 DAY,NULL,0,0),
(8,'Varicelle',1,CURDATE() - INTERVAL 46 DAY,NULL,1,0),
(9,'Hépatite B',1,CURDATE() + INTERVAL 9 DAY,NULL,0,0),
(9,'DTC-Polio',2,CURDATE() - INTERVAL 18 DAY,NULL,0,0),
(9,'Grippe',1,CURDATE() + INTERVAL 17 DAY,NULL,0,0),
(9,'BCG',1,CURDATE() + INTERVAL 16 DAY,NULL,0,0),
(9,'DTC-Polio',1,CURDATE() + INTERVAL 10 DAY,NULL,0,0),
(10,'ROR',1,CURDATE() - INTERVAL 7 DAY,NULL,0,1),
(10,'Varicelle',1,CURDATE() - INTERVAL 27 DAY,NULL,1,0),
(10,'DTC-Polio',2,CURDATE() - INTERVAL 5 DAY,NULL,1,0),
(10,'Hépatite B',1,CURDATE() - INTERVAL 15 DAY,NULL,0,0),
(10,'HPV',1,CURDATE() - INTERVAL 22 DAY,NULL,0,0),
(11,'Rappel DTC-Polio',1,CURDATE() - INTERVAL 43 DAY,NULL,1,0),
(11,'Varicelle',1,CURDATE() - INTERVAL 46 DAY,NULL,1,0),
(11,'Grippe',1,CURDATE() - INTERVAL 28 DAY,NULL,1,0),
(11,'DTC-Polio',2,CURDATE() - INTERVAL 25 DAY,NULL,1,0),
(11,'Hépatite B',1,CURDATE() - INTERVAL 42 DAY,NULL,1,0),
(11,'BCG',1,CURDATE() - INTERVAL 32 DAY,NULL,1,0);

USE medix;

INSERT INTO users (nom, prenom, email, mot_de_passe, role, telephone, statut)
SELECT 'Demo', 'Admin', 'admin@bibli.test', '$2y$10$DnoE5VhFuUmI4tvGYw3QGujESs29LQ.zCa7wigrj95UaxG72mVnPO', 'admin', NULL, 'actif'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@bibli.test');

INSERT INTO users (nom, prenom, email, mot_de_passe, role, telephone, statut)
SELECT 'Demo', 'Doctor', 'doctor@bibli.test', '$2y$10$DnoE5VhFuUmI4tvGYw3QGujESs29LQ.zCa7wigrj95UaxG72mVnPO', 'medecin', NULL, 'actif'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'doctor@bibli.test');

INSERT INTO users (nom, prenom, email, mot_de_passe, role, telephone, statut)
SELECT 'Demo', 'Patient', 'patient@bibli.test', '$2y$10$DnoE5VhFuUmI4tvGYw3QGujESs29LQ.zCa7wigrj95UaxG72mVnPO', 'patient', NULL, 'actif'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'patient@bibli.test');

INSERT INTO patients (user_id, date_naissance, groupe_sanguin, allergies)
SELECT u.id, '1990-01-01', 'O+', NULL
FROM users u
WHERE u.email = 'patient@bibli.test'
  AND u.role = 'patient'
  AND NOT EXISTS (SELECT 1 FROM patients p WHERE p.user_id = u.id);

INSERT INTO medecins (user_id, specialite, numero_ordre, cabinet)
SELECT u.id, 'Médecine générale', 'BIBLI-DEMO-001', 'Cabinet de démonstration'
FROM users u
WHERE u.email = 'doctor@bibli.test'
  AND u.role = 'medecin'
  AND NOT EXISTS (SELECT 1 FROM medecins m WHERE m.user_id = u.id);

USE healthconnect;

INSERT INTO user (nom, prenom, email, identifiant, mot_de_passe, role)
SELECT 'Demo', 'Admin', 'admin@bibli.test', 'shared_admin_demo', '$2y$10$DnoE5VhFuUmI4tvGYw3QGujESs29LQ.zCa7wigrj95UaxG72mVnPO', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM user WHERE email = 'admin@bibli.test');

INSERT INTO user (nom, prenom, email, identifiant, mot_de_passe, role)
SELECT 'Demo', 'Patient', 'patient@bibli.test', 'shared_patient_demo', '$2y$10$DnoE5VhFuUmI4tvGYw3QGujESs29LQ.zCa7wigrj95UaxG72mVnPO', 'patient'
WHERE NOT EXISTS (SELECT 1 FROM user WHERE email = 'patient@bibli.test');

USE medix_glycemie;

INSERT INTO carnet_glycemique (patient_nom, type_diabete, objectif_min, objectif_max, remarques)
SELECT 'Patient Demo', 'Type 2', 0.70, 1.20, 'Synthetic shared-login demo record: patient@bibli.test'
WHERE NOT EXISTS (
  SELECT 1 FROM carnet_glycemique
  WHERE remarques = 'Synthetic shared-login demo record: patient@bibli.test'
);

USE vaccin;

INSERT INTO patient (nom, prenom, naissance, telephone)
SELECT 'Demo', 'Patient', '1990-01-01', '00000000'
WHERE NOT EXISTS (
  SELECT 1 FROM patient
  WHERE nom = 'Demo' AND prenom = 'Patient' AND telephone = '00000000'
);

INSERT INTO carnet (patient_id, groupe, allergies)
SELECT p.id, 'O+', NULL
FROM patient p
WHERE p.nom = 'Demo' AND p.prenom = 'Patient' AND p.telephone = '00000000'
  AND NOT EXISTS (SELECT 1 FROM carnet c WHERE c.patient_id = p.id);

USE merged_auth;

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'abdo_article', u.id
FROM users a
JOIN medix.users u ON u.email = a.email AND u.role = 'admin'
WHERE a.email = 'admin@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'abdo_article', d.id
FROM users a
JOIN medix.doctors d ON d.email = a.email
WHERE a.email = 'doctor@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT id, 'abdo_article', NULL FROM users WHERE role = 'patient'
ON DUPLICATE KEY UPDATE task_user_id = NULL;

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'gabsi_community_and_forum', u.id
FROM users a
JOIN healthconnect.user u ON u.email = a.email AND u.role = 'admin'
WHERE a.email = 'admin@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'gabsi_community_and_forum', u.id
FROM users a
JOIN healthconnect.user u ON u.email = a.email AND u.role = 'patient'
WHERE a.email = 'patient@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'mezen_rendez_vous', u.id
FROM users a
JOIN medix.users u
  ON u.email = a.email
 AND u.role = CASE a.role WHEN 'doctor' THEN 'medecin' ELSE a.role END
WHERE a.role IN ('admin', 'doctor', 'patient')
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT a.id, 'naim_doissier_medicale', u.id
FROM users a
JOIN bibli.users u
  ON u.email = a.email
 AND u.role = CASE a.role WHEN 'patient' THEN 'user' ELSE a.role END
WHERE a.role IN ('admin', 'doctor', 'patient')
ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id);

INSERT INTO task_links (user_id, task, task_user_id)
SELECT id, 'ramez_glycimie', NULL FROM users WHERE email = 'admin@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = NULL;

INSERT INTO task_links (user_id, task, task_user_id)
SELECT id, 'ramez_glycimie', NULL FROM users WHERE email = 'patient@bibli.test'
ON DUPLICATE KEY UPDATE task_user_id = NULL;

INSERT INTO task_links (user_id, task, task_user_id)
SELECT id, 'thamer_vaccination', NULL FROM users WHERE role IN ('admin', 'doctor', 'patient')
ON DUPLICATE KEY UPDATE task_user_id = NULL;

INSERT IGNORE INTO task_resources (user_id, task, resource_id)
SELECT a.id, 'tache5', c.id
FROM users a
JOIN medix_glycemie.carnet_glycemique c
  ON c.remarques = 'Synthetic shared-login demo record: patient@bibli.test'
WHERE a.email = 'patient@bibli.test';

INSERT IGNORE INTO task_resources (user_id, task, resource_id)
SELECT a.id, 'tache6', p.id
FROM users a
JOIN vaccin.patient p
  ON p.nom = 'Demo' AND p.prenom = 'Patient' AND p.telephone = '00000000'
WHERE a.email = 'patient@bibli.test';
