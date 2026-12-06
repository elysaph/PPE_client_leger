-- Run against an existing proxiprof database after reviewing the data first.
-- Existing child rows cannot be assigned to a parent automatically. They remain
-- unassigned (id_parent NULL) until a correct parent association is provided.
-- Once every row is mapped, rerun this migration to enforce NOT NULL.

DELIMITER //

DROP PROCEDURE IF EXISTS migrate_child_resource_workflow//
CREATE PROCEDURE migrate_child_resource_workflow()
BEGIN
    DECLARE unassigned_children INT DEFAULT 0;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Professeur'
          AND COLUMN_NAME = 'adresse'
    ) THEN
        ALTER TABLE Professeur ADD COLUMN adresse VARCHAR(255) NULL;
    ELSE
        ALTER TABLE Professeur MODIFY COLUMN adresse VARCHAR(255) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Professeur'
          AND COLUMN_NAME = 'latitude'
    ) THEN
        ALTER TABLE Professeur ADD COLUMN latitude DECIMAL(10, 7) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Professeur'
          AND COLUMN_NAME = 'longitude'
    ) THEN
        ALTER TABLE Professeur ADD COLUMN longitude DECIMAL(10, 7) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Professeur'
          AND COLUMN_NAME = 'code_postal'
    ) THEN
        ALTER TABLE Professeur ADD COLUMN code_postal VARCHAR(10) NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Enfant'
          AND COLUMN_NAME = 'id_parent'
    ) THEN
        ALTER TABLE Enfant ADD COLUMN id_parent INT NULL AFTER id_utilisateur;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Enfant'
          AND COLUMN_NAME = 'id_parent'
          AND REFERENCED_TABLE_NAME = 'Parent'
    ) THEN
        ALTER TABLE Enfant
            ADD CONSTRAINT fk_enfant_parent
            FOREIGN KEY (id_parent) REFERENCES Parent (id_utilisateur);
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Matiere'
          AND COLUMN_NAME = 'id_matiere'
          AND EXTRA LIKE '%auto_increment%'
    ) THEN
        ALTER TABLE Matiere
            MODIFY COLUMN id_matiere INT NOT NULL AUTO_INCREMENT;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Ressource'
          AND COLUMN_NAME = 'id_ressource'
          AND EXTRA LIKE '%auto_increment%'
    ) THEN
        ALTER TABLE Ressource
            MODIFY COLUMN id_ressource INT NOT NULL AUTO_INCREMENT;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Ressource'
          AND COLUMN_NAME = 'description'
    ) THEN
        ALTER TABLE Ressource ADD COLUMN description TEXT NULL AFTER titre;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Ressource'
          AND COLUMN_NAME = 'niveau'
    ) THEN
        ALTER TABLE Ressource ADD COLUMN niveau VARCHAR(50) NULL AFTER description;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'Ressource'
          AND COLUMN_NAME = 'statut_validation'
    ) THEN
        ALTER TABLE Ressource
            ADD COLUMN statut_validation VARCHAR(20) NOT NULL DEFAULT 'approuve'
            AFTER id_utilisateur;
    END IF;

    UPDATE Professeur
    SET statut_validation = 'approuve'
    WHERE statut_validation IS NULL;

    SELECT COUNT(*) INTO unassigned_children
    FROM Enfant
    WHERE id_parent IS NULL;

    IF unassigned_children = 0 THEN
        ALTER TABLE Enfant MODIFY COLUMN id_parent INT NOT NULL;
    END IF;
END//

CALL migrate_child_resource_workflow()//
DROP PROCEDURE migrate_child_resource_workflow//

DELIMITER ;

CREATE TABLE IF NOT EXISTS geolocalisation_code_postal (
    code_postal VARCHAR(10) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    PRIMARY KEY (code_postal)
);

SELECT COUNT(*) AS children_still_needing_parent_mapping
FROM Enfant
WHERE id_parent IS NULL;
