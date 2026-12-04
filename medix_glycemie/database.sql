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
