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
