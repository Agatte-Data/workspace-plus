-- WorkSpace+ : création de la base de données (MySQL 8.0.16 ou plus récent)
SET NAMES utf8mb4;
CREATE DATABASE workspace_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE workspace_plus;

-- 1. UTILISATEURS ----------------------------------------------------------
CREATE TABLE utilisateur (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  nom               VARCHAR(100) NOT NULL,
  email             VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  role              ENUM('Demandeur','Gestionnaire','Administrateur') NOT NULL,
  actif             BOOLEAN NOT NULL DEFAULT TRUE
);
-- Héritage : un profil partage la même clé que son utilisateur.
-- utilisateur.role = rôle actuel ; les anciens profils sont gardés pour l'historique.
CREATE TABLE demandeur (
  id_utilisateur INT PRIMARY KEY,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);
CREATE TABLE gestionnaire (
  id_utilisateur INT PRIMARY KEY,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);
CREATE TABLE administrateur (
  id_utilisateur INT PRIMARY KEY,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);

-- 2. BÂTIMENTS, SALLES, ÉQUIPEMENTS ----------------------------------------
CREATE TABLE batiment (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nom     VARCHAR(100) NOT NULL UNIQUE,
  adresse VARCHAR(200) NOT NULL
);
CREATE TABLE salle (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nom          VARCHAR(100) NOT NULL,
  type         ENUM('Cours','Réunion','Travail') NOT NULL,
  capacite     INT NOT NULL,
  localisation VARCHAR(150) NOT NULL,
  photo_url    VARCHAR(255) NOT NULL,
  active       BOOLEAN NOT NULL DEFAULT TRUE,
  batiment_id  INT NOT NULL,
  UNIQUE (batiment_id, nom),
  CHECK (capacite > 0),
  FOREIGN KEY (batiment_id) REFERENCES batiment(id)
);
CREATE TABLE equipement (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(80) NOT NULL UNIQUE
);
CREATE TABLE salle_equipement (
  salle_id      INT NOT NULL,
  equipement_id INT NOT NULL,
  PRIMARY KEY (salle_id, equipement_id),
  FOREIGN KEY (salle_id) REFERENCES salle(id) ON DELETE CASCADE,
  FOREIGN KEY (equipement_id) REFERENCES equipement(id) ON DELETE CASCADE
);

-- 3. DEMANDES, INDISPONIBILITÉS, NOTIFICATIONS -----------------------------
CREATE TABLE demande_reservation (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  date_reservation DATE NOT NULL,
  heure_debut      TIME NOT NULL,
  heure_fin        TIME NOT NULL,
  motif            VARCHAR(255) NOT NULL,
  effectif         INT NOT NULL,
  statut           ENUM('En attente','Confirmée','Refusée','Annulée') NOT NULL DEFAULT 'En attente',
  motif_refus      VARCHAR(255),
  demandeur_id     INT NOT NULL,
  salle_id         INT NOT NULL,
  gestionnaire_id  INT,
  date_creation    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (heure_fin > heure_debut),
  CHECK (effectif > 0),
  CHECK (statut <> 'Refusée' OR CHAR_LENGTH(TRIM(COALESCE(motif_refus,''))) > 0),
  CHECK (statut NOT IN ('Confirmée','Refusée') OR gestionnaire_id IS NOT NULL),
  FOREIGN KEY (demandeur_id) REFERENCES demandeur(id_utilisateur),
  FOREIGN KEY (salle_id) REFERENCES salle(id),
  FOREIGN KEY (gestionnaire_id) REFERENCES gestionnaire(id_utilisateur),
  INDEX idx_creneau (salle_id, date_reservation, heure_debut)
);
CREATE TABLE indisponibilite (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  salle_id INT NOT NULL,
  debut    DATETIME NOT NULL,
  fin      DATETIME NOT NULL,
  motif    VARCHAR(255) NOT NULL,
  CHECK (fin > debut),
  FOREIGN KEY (salle_id) REFERENCES salle(id)
);
CREATE TABLE notification (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  demande_id     INT,
  message        VARCHAR(255) NOT NULL,
  date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lue            BOOLEAN NOT NULL DEFAULT FALSE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id),
  FOREIGN KEY (demande_id) REFERENCES demande_reservation(id)
);
CREATE TABLE reinitialisation (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  cle_hash       CHAR(64) NOT NULL UNIQUE,
  expire_le      DATETIME NOT NULL,
  utilisee       BOOLEAN NOT NULL DEFAULT FALSE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id)
);

-- 4. RÈGLES DE GESTION AUTOMATIQUES ----------------------------------------
DELIMITER $$

CREATE TRIGGER profil_apres_ajout AFTER INSERT ON utilisateur FOR EACH ROW
BEGIN
  IF NEW.role = 'Demandeur' THEN INSERT IGNORE INTO demandeur VALUES (NEW.id);
  ELSEIF NEW.role = 'Gestionnaire' THEN INSERT IGNORE INTO gestionnaire VALUES (NEW.id);
  ELSE INSERT IGNORE INTO administrateur VALUES (NEW.id);
  END IF;
END$$

CREATE TRIGGER profil_apres_modification AFTER UPDATE ON utilisateur FOR EACH ROW
BEGIN
  IF NEW.role = 'Demandeur' THEN INSERT IGNORE INTO demandeur VALUES (NEW.id);
  ELSEIF NEW.role = 'Gestionnaire' THEN INSERT IGNORE INTO gestionnaire VALUES (NEW.id);
  ELSE INSERT IGNORE INTO administrateur VALUES (NEW.id);
  END IF;
END$$

-- Vérifications communes à la création et à la modification d'une demande
-- (dans l'application : un seul INSERT/UPDATE par transaction, sans SELECT avant)
CREATE PROCEDURE verifier_creneau(
  IN p_id INT, IN p_salle INT, IN p_date DATE, IN p_debut TIME, IN p_fin TIME, IN p_effectif INT)
BEGIN
  DECLARE v_capacite INT;
  DECLARE v_active BOOLEAN;
  -- FOR UPDATE verrouille la salle : deux réservations simultanées passent l'une après l'autre
  SELECT capacite, active INTO v_capacite, v_active FROM salle WHERE id = p_salle FOR UPDATE;
  IF NOT v_active THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'RG11 : salle désactivée';
  END IF;
  IF p_effectif > v_capacite THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'RG04 : capacité de la salle dépassée';
  END IF;
  IF EXISTS (SELECT 1 FROM indisponibilite
             WHERE salle_id = p_salle
               AND debut < TIMESTAMP(p_date, p_fin) AND fin > TIMESTAMP(p_date, p_debut)
             FOR UPDATE) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'RG11 : salle indisponible sur ce créneau';
  END IF;
  IF EXISTS (SELECT 1 FROM demande_reservation
             WHERE salle_id = p_salle AND date_reservation = p_date
               AND statut IN ('En attente','Confirmée')
               AND id <> p_id
               AND heure_debut < p_fin AND heure_fin > p_debut) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'RG05 : conflit avec une demande active';
  END IF;
END$$

CREATE TRIGGER demande_avant_ajout BEFORE INSERT ON demande_reservation FOR EACH ROW
BEGIN
  IF NEW.statut <> 'En attente' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'RG06 : une nouvelle demande est En attente';
  END IF;
  IF NEW.date_reservation < CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'RG02 : date passée';
  END IF;
  CALL verifier_creneau(0, NEW.salle_id, NEW.date_reservation,
                        NEW.heure_debut, NEW.heure_fin, NEW.effectif);
END$$

CREATE TRIGGER demande_avant_modification BEFORE UPDATE ON demande_reservation FOR EACH ROW
BEGIN
  IF OLD.statut <> 'En attente' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Demande déjà traitée ou annulée';
  END IF;
  IF NEW.date_reservation <> OLD.date_reservation AND NEW.date_reservation < CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'RG02 : date passée';
  END IF;
  IF NEW.statut IN ('En attente','Confirmée') THEN
    CALL verifier_creneau(OLD.id, NEW.salle_id, NEW.date_reservation,
                          NEW.heure_debut, NEW.heure_fin, NEW.effectif);
  END IF;
END$$

CREATE TRIGGER indisponibilite_avant_ajout BEFORE INSERT ON indisponibilite FOR EACH ROW
BEGIN
  DECLARE v_salle INT;
  SELECT id INTO v_salle FROM salle WHERE id = NEW.salle_id FOR UPDATE;
  IF EXISTS (SELECT 1 FROM demande_reservation
             WHERE salle_id = NEW.salle_id AND statut IN ('En attente','Confirmée')
               AND TIMESTAMP(date_reservation, heure_debut) < NEW.fin
               AND TIMESTAMP(date_reservation, heure_fin) > NEW.debut
             FOR UPDATE) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Une demande active occupe ce créneau';
  END IF;
END$$

CREATE TRIGGER notifier_gestionnaires AFTER INSERT ON demande_reservation FOR EACH ROW
BEGIN
  INSERT INTO notification (utilisateur_id, demande_id, message)
  SELECT id, NEW.id, 'Nouvelle demande de réservation à traiter'
  FROM utilisateur WHERE role = 'Gestionnaire' AND actif;
END$$

CREATE TRIGGER notifier_demandeur AFTER UPDATE ON demande_reservation FOR EACH ROW
BEGIN
  IF NEW.statut IN ('Confirmée','Refusée') AND OLD.statut = 'En attente' THEN
    INSERT INTO notification (utilisateur_id, demande_id, message)
    VALUES (NEW.demandeur_id, NEW.id,
            CONCAT('Votre demande du ', DATE_FORMAT(NEW.date_reservation,'%d/%m/%Y'),
                   ' est : ', NEW.statut));
  END IF;
END$$

DELIMITER ;

-- 5. DONNÉES DE DÉMONSTRATION (mot de passe : demo123) ----------------------
INSERT INTO utilisateur (nom, email, mot_de_passe_hash, role) VALUES
 ('Awa (étudiante)', 'demandeur@demo.cm',    '$2b$10$10wHj.aD2yejjwhfmAqMM.UjcanzKc5CQvYhOjHsWYMlrEKSX/COi', 'Demandeur'),
 ('M. Ndongo',       'gestionnaire@demo.cm', '$2b$10$10wHj.aD2yejjwhfmAqMM.UjcanzKc5CQvYhOjHsWYMlrEKSX/COi', 'Gestionnaire'),
 ('Mme Ebelle',      'admin@demo.cm',        '$2b$10$10wHj.aD2yejjwhfmAqMM.UjcanzKc5CQvYhOjHsWYMlrEKSX/COi', 'Administrateur');
INSERT INTO batiment (nom, adresse) VALUES
 ('Bâtiment A','Campus, Douala'), ('Bâtiment B','Campus, Douala'), ('Bâtiment C','Campus, Douala');
INSERT INTO salle (nom, type, capacite, localisation, photo_url, batiment_id) VALUES
 ('Amphi A101','Cours',200,'Rez-de-chaussée','images/salles/amphi_a101.jpg',1),
 ('Salle B12','Réunion',12,'1er étage','images/salles/salle_b12.jpg',2),
 ('Espace C3','Travail',20,'1er étage','images/salles/espace_c3.jpg',3);
INSERT INTO equipement (libelle) VALUES ('Projecteur'),('Tableau'),('Écran'),('Wi-Fi'),('Prises');
INSERT INTO salle_equipement VALUES (1,1),(1,2),(2,3),(3,4),(3,5);
