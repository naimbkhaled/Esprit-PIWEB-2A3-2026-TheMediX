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
