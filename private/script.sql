CREATE DATABASE IF NOT EXISTS proxiprof;
USE proxiprof;

CREATE TABLE IF NOT EXISTS utilisateur (
    id_utilisateur INT NOT NULL AUTO_INCREMENT,
    enum_role VARCHAR(50),
    nom VARCHAR(50),
    prenom VARCHAR(50),
    mail VARCHAR(255),
    mdp VARCHAR(255),
    statut VARCHAR(50),
    PRIMARY KEY (id_utilisateur)
);

CREATE TABLE IF NOT EXISTS Professeur (
    id_utilisateur INT NOT NULL,
    bio TEXT,
    tarif DECIMAL(15, 2),
    latitude DECIMAL(10, 7),
    longitude DECIMAL(10, 7),
    adresse VARCHAR(255),
    code_postal VARCHAR(10),
    rayon INT,
    statut_validation VARCHAR(20),
    PRIMARY KEY (id_utilisateur),
    CONSTRAINT fk_professeur_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur)
);

CREATE TABLE IF NOT EXISTS geolocalisation_code_postal (
    code_postal VARCHAR(10) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    PRIMARY KEY (code_postal)
);

CREATE TABLE IF NOT EXISTS Parent (
    id_utilisateur INT NOT NULL,
    profession VARCHAR(50),
    PRIMARY KEY (id_utilisateur),
    CONSTRAINT fk_parent_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur));

CREATE TABLE IF NOT EXISTS Enfant (
    id_utilisateur INT NOT NULL,
    id_parent INT NOT NULL,
    tranche_age VARCHAR(20),
    niveau VARCHAR(50),
    PRIMARY KEY (id_utilisateur),
    CONSTRAINT fk_enfant_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_enfant_parent
        FOREIGN KEY (id_parent) REFERENCES Parent (id_utilisateur)
);

CREATE TABLE IF NOT EXISTS Matiere (
    id_matiere INT NOT NULL AUTO_INCREMENT,
    libelle VARCHAR(50) NOT NULL,
    PRIMARY KEY (id_matiere)
);

INSERT INTO Matiere (libelle) SELECT 'Allemand' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Allemand');
INSERT INTO Matiere (libelle) SELECT 'Anglais' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Anglais');
INSERT INTO Matiere (libelle) SELECT 'Arts plastiques' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Arts plastiques');
INSERT INTO Matiere (libelle) SELECT 'Bases de données' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Bases de données');
INSERT INTO Matiere (libelle) SELECT 'Bureautique' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Bureautique');
INSERT INTO Matiere (libelle) SELECT 'Comptabilité' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Comptabilité');
INSERT INTO Matiere (libelle) SELECT 'Culture générale et expression' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Culture générale et expression');
INSERT INTO Matiere (libelle) SELECT 'Droit' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Droit');
INSERT INTO Matiere (libelle) SELECT 'Économie-Gestion' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Économie-Gestion');
INSERT INTO Matiere (libelle) SELECT 'Espagnol' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Espagnol');
INSERT INTO Matiere (libelle) SELECT 'Français' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Français');
INSERT INTO Matiere (libelle) SELECT 'Histoire-Géographie' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Histoire-Géographie');
INSERT INTO Matiere (libelle) SELECT 'Informatique' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Informatique');
INSERT INTO Matiere (libelle) SELECT 'Italien' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Italien');
INSERT INTO Matiere (libelle) SELECT 'Mathématiques' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Mathématiques');
INSERT INTO Matiere (libelle) SELECT 'Méthodologie' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Méthodologie');
INSERT INTO Matiere (libelle) SELECT 'Philosophie' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Philosophie');
INSERT INTO Matiere (libelle) SELECT 'Physique-Chimie' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Physique-Chimie');
INSERT INTO Matiere (libelle) SELECT 'Programmation' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Programmation');
INSERT INTO Matiere (libelle) SELECT 'Réseaux' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Réseaux');
INSERT INTO Matiere (libelle) SELECT 'Sciences de l’ingénieur' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'Sciences de l’ingénieur');
INSERT INTO Matiere (libelle) SELECT 'SVT' WHERE NOT EXISTS (SELECT 1 FROM Matiere WHERE libelle = 'SVT');

CREATE TABLE IF NOT EXISTS Disponibilite (
    id_dispo INT NOT NULL AUTO_INCREMENT,
    jours VARCHAR(10),
    heure_debut TIME,
    heure_fin TIME,
    id_utilisateur INT NOT NULL,
    PRIMARY KEY (id_dispo),
    CONSTRAINT fk_disponi_professeur
        FOREIGN KEY (id_utilisateur) REFERENCES Professeur (id_utilisateur)
);

CREATE TABLE IF NOT EXISTS Ressource (
    id_ressource INT NOT NULL AUTO_INCREMENT,
    titre VARCHAR(100),
    description TEXT,
    niveau VARCHAR(50),
    fichier VARCHAR(255),
    date_depot DATE,
    id_utilisateur INT NOT NULL,
    statut_validation VARCHAR(20) NOT NULL DEFAULT 'approuve',
    PRIMARY KEY (id_ressource),
    CONSTRAINT fk_ressource_professeur
        FOREIGN KEY (id_utilisateur) REFERENCES Professeur (id_utilisateur)
);

CREATE TABLE IF NOT EXISTS Seance (
    id_seance INT NOT NULL AUTO_INCREMENT,
    statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    date_debut DATETIME NOT NULL,
    date_fin DATETIME NOT NULL,
    id_utilisateur INT NOT NULL,
    id_utilisateur_1 INT NOT NULL,
    PRIMARY KEY (id_seance),
    KEY ix_seance_enfant_statut_date (id_utilisateur, statut, date_debut),
    KEY ix_seance_professeur_statut_date (id_utilisateur_1, statut, date_debut),
    CONSTRAINT fk_seance_enfant
        FOREIGN KEY (id_utilisateur) REFERENCES Enfant (id_utilisateur),
    CONSTRAINT fk_seance_professeur
        FOREIGN KEY (id_utilisateur_1) REFERENCES Professeur (id_utilisateur));

CREATE TABLE IF NOT EXISTS message_seance (
    id_message INT NOT NULL AUTO_INCREMENT,
    id_seance INT NOT NULL,
    id_expediteur INT NOT NULL,
    contenu TEXT NOT NULL,
    date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_message),
    KEY ix_message_seance_date (id_seance, date_envoi),
    CONSTRAINT fk_message_seance
        FOREIGN KEY (id_seance) REFERENCES Seance (id_seance),
    CONSTRAINT fk_message_expediteur
        FOREIGN KEY (id_expediteur) REFERENCES utilisateur (id_utilisateur)
);

CREATE TABLE IF NOT EXISTS notification (
    id_notification INT NOT NULL AUTO_INCREMENT,
    id_utilisateur INT NOT NULL,
    type VARCHAR(30) NOT NULL,
    id_seance INT NOT NULL,
    id_message INT DEFAULT NULL,
    lue TINYINT(1) NOT NULL DEFAULT 0,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_notification),
    UNIQUE KEY uq_notification_message (id_message),
    KEY ix_notification_utilisateur_lue_date (id_utilisateur, lue, date_creation),
    CONSTRAINT fk_notification_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_notification_seance
        FOREIGN KEY (id_seance) REFERENCES Seance (id_seance),
    CONSTRAINT fk_notification_message
        FOREIGN KEY (id_message) REFERENCES message_seance (id_message)
);

CREATE TABLE IF NOT EXISTS Avis (
    id_avis INT NOT NULL AUTO_INCREMENT,
    note INT,
    commentaire TEXT,
    date_avis DATE,
    id_utilisateur INT NOT NULL,
    PRIMARY KEY (id_avis),
    CONSTRAINT fk_avis_parent
        FOREIGN KEY (id_utilisateur) REFERENCES Parent (id_utilisateur),
    CONSTRAINT ck_avis_note CHECK (note BETWEEN 1 AND 5)
);

CREATE TABLE IF NOT EXISTS Collaborer (
    id_utilisateur INT NOT NULL,
    id_utilisateur_1 INT NOT NULL,
    date_inscription DATE,
    PRIMARY KEY (id_utilisateur, id_utilisateur_1),
    CONSTRAINT fk_collaborer_professeur
        FOREIGN KEY (id_utilisateur) REFERENCES Professeur (id_utilisateur),
    CONSTRAINT fk_collaborer_enfant
        FOREIGN KEY (id_utilisateur_1) REFERENCES Enfant (id_utilisateur)
);

CREATE TABLE IF NOT EXISTS Enseigner (
    id_utilisateur INT NOT NULL,
    id_matiere INT NOT NULL,
    PRIMARY KEY (id_utilisateur, id_matiere),
    CONSTRAINT fk_enseigner_professeur
        FOREIGN KEY (id_utilisateur) REFERENCES Professeur (id_utilisateur),
    CONSTRAINT fk_enseigner_matiere
        FOREIGN KEY (id_matiere) REFERENCES Matiere (id_matiere)
);

CREATE TABLE IF NOT EXISTS Acceder (
    id_utilisateur INT NOT NULL,
    id_ressource INT NOT NULL,
    PRIMARY KEY (id_utilisateur, id_ressource),
    CONSTRAINT fk_acceder_enfant
        FOREIGN KEY (id_utilisateur) REFERENCES Enfant (id_utilisateur),
    CONSTRAINT fk_acceder_ressource
        FOREIGN KEY (id_ressource) REFERENCES Ressource (id_ressource)
);

CREATE TABLE IF NOT EXISTS identification_matiere (
    id_matiere INT NOT NULL,
    id_ressource INT NOT NULL,
    PRIMARY KEY (id_matiere, id_ressource),
    CONSTRAINT fk_identification_matiere
        FOREIGN KEY (id_matiere) REFERENCES Matiere (id_matiere),
    CONSTRAINT fk_identification_ressource
        FOREIGN KEY (id_ressource) REFERENCES Ressource (id_ressource)
);

CREATE TABLE IF NOT EXISTS recevoir (
    id_utilisateur INT NOT NULL,
    id_avis INT NOT NULL,
    PRIMARY KEY (id_utilisateur, id_avis),
    CONSTRAINT fk_recevoir_professeur
        FOREIGN KEY (id_utilisateur) REFERENCES Professeur (id_utilisateur),
    CONSTRAINT fk_recevoir_avis
        FOREIGN KEY (id_avis) REFERENCES Avis (id_avis)
);

ALTER TABLE Professeur
    MODIFY COLUMN latitude DECIMAL(10, 7) NULL,
    MODIFY COLUMN adresse VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS longitude DECIMAL(10, 7) NULL,
    ADD COLUMN IF NOT EXISTS code_postal VARCHAR(10) NULL;

ALTER TABLE utilisateur
    ADD UNIQUE INDEX IF NOT EXISTS uq_utilisateur_mail (mail);

UPDATE Professeur
SET statut_validation = 'approuve'
WHERE statut_validation IS NULL;