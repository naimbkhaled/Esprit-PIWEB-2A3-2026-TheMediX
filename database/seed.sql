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
