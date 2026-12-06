-- Run after 2026_12_06_session_booking_messaging.sql on an existing database.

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
