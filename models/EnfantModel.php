<?php

class EnfantModel
{
    public function __construct(private PDO $db)
    {
    }

    public function afficherEnfants(int $idParent): array
    {
        if ($idParent <= 0) {
            throw new InvalidArgumentException('L’identifiant du parent est invalide.');
        }

        $requete = $this->db->prepare(
            'SELECT Enfant.id_utilisateur, Enfant.tranche_age, Enfant.niveau,
                    utilisateur.prenom, utilisateur.nom
             FROM Enfant
             INNER JOIN utilisateur
                ON utilisateur.id_utilisateur = Enfant.id_utilisateur
             WHERE Enfant.id_parent = :id_parent
             ORDER BY utilisateur.nom, utilisateur.prenom, Enfant.id_utilisateur'
        );
        $requete->execute(['id_parent' => $idParent]);

        $enfants = [];
        while ($row = $requete->fetch(PDO::FETCH_ASSOC)) {
            $enfants[] = new Enfant(
                $row['id_utilisateur'],
                $row['tranche_age'],
                $row['niveau'],
                $row['prenom'],
                $row['nom']
            );
        }

        return $enfants;
    }

    public function ajouterEnfant(
        int $idParent,
        string $prenom,
        string $nom,
        string $mail,
        string $mdp,
        string $trancheAge,
        string $niveau
    ): int {
        if ($idParent <= 0) {
            throw new InvalidArgumentException('L’identifiant du parent est invalide.');
        }

        $this->db->beginTransaction();

        try {
            $requeteParent = $this->db->prepare(
                'SELECT 1 FROM Parent WHERE id_utilisateur = :id_parent'
            );
            $requeteParent->execute(['id_parent' => $idParent]);
            if ($requeteParent->fetchColumn() === false) {
                throw new InvalidArgumentException('Le compte parent est introuvable.');
            }

            $requeteMail = $this->db->prepare(
                'SELECT 1 FROM utilisateur WHERE LOWER(mail) = LOWER(:mail) LIMIT 1'
            );
            $requeteMail->execute(['mail' => $mail]);
            if ($requeteMail->fetchColumn() !== false) {
                throw new InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');
            }

            $requeteUtilisateur = $this->db->prepare(
                'INSERT INTO utilisateur (enum_role, nom, prenom, mail, mdp, statut)
                 VALUES (:role, :nom, :prenom, :mail, :mdp, :statut)'
            );
            $requeteUtilisateur->execute([
                'role' => 'eleve',
                'nom' => $nom,
                'prenom' => $prenom,
                'mail' => $mail,
                'mdp' => password_hash($mdp, PASSWORD_DEFAULT),
                'statut' => 'actif',
            ]);

            $idEnfant = (int) $this->db->lastInsertId();
            if ($idEnfant <= 0) {
                throw new RuntimeException('La création du compte enfant a échoué.');
            }

            $requeteEnfant = $this->db->prepare(
                'INSERT INTO Enfant (id_utilisateur, id_parent, tranche_age, niveau)
                 VALUES (:id_enfant, :id_parent, :tranche_age, :niveau)'
            );
            $requeteEnfant->execute([
                'id_enfant' => $idEnfant,
                'id_parent' => $idParent,
                'tranche_age' => $trancheAge,
                'niveau' => $niveau,
            ]);

            $this->db->commit();

            return $idEnfant;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function rechercherEnfantPourParent(int $idEnfant, int $idParent): ?Enfant
    {
        if ($idEnfant <= 0 || $idParent <= 0) {
            throw new InvalidArgumentException('Les identifiants sont invalides.');
        }

        $requete = $this->db->prepare(
            'SELECT id_utilisateur, tranche_age, niveau
             FROM Enfant
             WHERE id_utilisateur = :id_enfant
               AND id_parent = :id_parent'
        );
        $requete->execute([
            'id_enfant' => $idEnfant,
            'id_parent' => $idParent,
        ]);

        $row = $requete->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return new Enfant(
            $row['id_utilisateur'],
            $row['tranche_age'],
            $row['niveau']
        );
    }

    public function modifierEnfant(Enfant $enfant, int $idParent): bool
    {
        if ($idParent <= 0) {
            throw new InvalidArgumentException('L’identifiant du parent est invalide.');
        }

        $requete = $this->db->prepare(
            'UPDATE Enfant
             SET tranche_age = :tranche_age, niveau = :niveau
             WHERE id_utilisateur = :id_enfant
               AND id_parent = :id_parent'
        );

        return $requete->execute([
            'tranche_age' => $enfant->getTrancheAge(),
            'niveau' => $enfant->getNiveau(),
            'id_enfant' => $enfant->getIdUtilisateur(),
            'id_parent' => $idParent,
        ]);
    }

    public function supprimerEnfantPourParent(int $idEnfant, int $idParent): bool
    {
        if ($idEnfant <= 0 || $idParent <= 0) {
            throw new InvalidArgumentException('Les identifiants sont invalides.');
        }

        $this->db->beginTransaction();

        try {
            $requeteEnfant = $this->db->prepare(
                'SELECT utilisateur.enum_role
                 FROM Enfant
                 INNER JOIN utilisateur
                    ON utilisateur.id_utilisateur = Enfant.id_utilisateur
                 WHERE Enfant.id_utilisateur = :id_enfant
                   AND Enfant.id_parent = :id_parent'
            );
            $requeteEnfant->execute([
                'id_enfant' => $idEnfant,
                'id_parent' => $idParent,
            ]);

            $roleEnfant = $requeteEnfant->fetchColumn();
            if ($roleEnfant === false) {
                $this->db->rollBack();
                return false;
            }
            if ($roleEnfant !== 'eleve') {
                throw new RuntimeException('Le compte associé au profil enfant a un rôle inattendu.');
            }

            $requeteDependances = $this->db->prepare(
                'SELECT
                    EXISTS(SELECT 1 FROM Seance WHERE id_utilisateur = :id_seance) AS a_seance,
                    EXISTS(SELECT 1 FROM Collaborer WHERE id_utilisateur_1 = :id_collaborer) AS a_collaboration,
                    EXISTS(SELECT 1 FROM Acceder WHERE id_utilisateur = :id_acceder) AS a_ressource'
            );
            $requeteDependances->execute([
                'id_seance' => $idEnfant,
                'id_collaborer' => $idEnfant,
                'id_acceder' => $idEnfant,
            ]);
            $dependances = $requeteDependances->fetch(PDO::FETCH_ASSOC);

            if (
                (int) $dependances['a_seance'] > 0
                || (int) $dependances['a_collaboration'] > 0
                || (int) $dependances['a_ressource'] > 0
            ) {
                throw new DomainException('Cet enfant est lié à des séances ou à d’autres données et ne peut pas être supprimé.');
            }

            $requeteSupprimerEnfant = $this->db->prepare(
                'DELETE FROM Enfant
                 WHERE id_utilisateur = :id_enfant
                   AND id_parent = :id_parent'
            );
            $requeteSupprimerEnfant->execute([
                'id_enfant' => $idEnfant,
                'id_parent' => $idParent,
            ]);
            if ($requeteSupprimerEnfant->rowCount() !== 1) {
                throw new RuntimeException('La suppression du profil enfant a échoué.');
            }

            $requeteSupprimerUtilisateur = $this->db->prepare(
                'DELETE FROM utilisateur
                 WHERE id_utilisateur = :id_enfant
                   AND enum_role = :role'
            );
            $requeteSupprimerUtilisateur->execute([
                'id_enfant' => $idEnfant,
                'role' => 'eleve',
            ]);
            if ($requeteSupprimerUtilisateur->rowCount() !== 1) {
                throw new RuntimeException('La suppression du compte enfant a échoué.');
            }

            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function rechercherEnfant(int $id): ?Enfant
    {
        $requete = $this->db->prepare(
            'SELECT id_utilisateur, tranche_age, niveau
             FROM Enfant
             WHERE id_utilisateur = :id_enfant'
        );
        $requete->execute(['id_enfant' => $id]);

        $row = $requete->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return new Enfant(
            $row['id_utilisateur'],
            $row['tranche_age'],
            $row['niveau']
        );
    }
}
