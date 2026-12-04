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
