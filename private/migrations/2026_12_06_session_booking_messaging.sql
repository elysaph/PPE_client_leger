-- Run against an existing proxiprof database after reviewing and backing up the data.
-- Normalize the existing session table before adding its private message history.

UPDATE Seance
SET statut = 'en_attente'
WHERE statut IS NULL OR statut = '';

ALTER TABLE Seance
    MODIFY COLUMN id_seance INT NOT NULL AUTO_INCREMENT,
    MODIFY COLUMN statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    MODIFY COLUMN date_debut DATETIME NULL,
    MODIFY COLUMN date_fin DATETIME NULL;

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
