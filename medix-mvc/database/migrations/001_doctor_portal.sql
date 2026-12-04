-- Additive migration for the doctor portal. Apply to an existing MediX database.
-- Do not re-import schema.sql: that file recreates the demo database.

CREATE TABLE doctors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_complet VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE patients (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT UNSIGNED NOT NULL,
  nom_complet VARCHAR(150) NOT NULL,
  date_naissance DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_patients_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
  INDEX idx_patients_doctor (doctor_id, nom_complet)
) ENGINE=InnoDB;

ALTER TABLE articles
  MODIFY statut ENUM('pub','draft','pending') NOT NULL DEFAULT 'pub',
  ADD COLUMN doctor_id INT UNSIGNED NULL AFTER category_id,
  ADD COLUMN reviewed_at DATETIME NULL AFTER created_at,
  ADD CONSTRAINT fk_articles_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
  ADD INDEX idx_articles_doctor_status (doctor_id, statut);

ALTER TABLE mesures
  MODIFY source ENUM('relais mobile','API fabricant','saisie manuelle','saisie médecin') NOT NULL,
  ADD COLUMN patient_id INT UNSIGNED NULL AFTER id,
  ADD CONSTRAINT fk_mesures_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT,
  ADD INDEX idx_mesures_patient_time (patient_id, horodatage);

CREATE TABLE patient_targets (
  patient_id INT UNSIGNED PRIMARY KEY,
  min_mg DECIMAL(6,2) NOT NULL DEFAULT 70,
  max_mg DECIMAL(6,2) NOT NULL DEFAULT 180,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_patient_targets_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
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
  CONSTRAINT fk_notes_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT,
  CONSTRAINT fk_notes_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
  CONSTRAINT fk_notes_measure FOREIGN KEY (measure_id) REFERENCES mesures(id) ON DELETE RESTRICT,
  INDEX idx_notes_patient_time (patient_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE article_recommendations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT UNSIGNED NOT NULL,
  patient_id INT UNSIGNED NOT NULL,
  article_id INT UNSIGNED NOT NULL,
  note VARCHAR(300) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_recommendations_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE RESTRICT,
  CONSTRAINT fk_recommendations_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT,
  CONSTRAINT fk_recommendations_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE RESTRICT,
  INDEX idx_recommendations_patient (patient_id, created_at)
) ENGINE=InnoDB;
