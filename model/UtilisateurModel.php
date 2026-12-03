<?php

declare(strict_types=1);

class UtilisateurModel
{
    public function __construct(private PDO $bdd)
    {
        // Initialisation effectuée via la promotion de propriété de PHP.
    }

    /**
     * @param array{profession?: string, adresse?: string, matiere?: string, tarif?: string} $donneesSpecifiques
     */
    public function ajouterUtilisateur(string $prenom, string $nom, string $mail, string $mdp, string $role, array $donneesSpecifiques
    ): int {
        if ($role === 'parent') {
            $profession = $donneesSpecifiques['profession'];
        } else {
            $adresse = $donneesSpecifiques['adresse'];
            $matiere = $donneesSpecifiques['matiere'];
            $tarif = $donneesSpecifiques['tarif'];
        }

        $this->bdd->beginTransaction();

        try {
            $requete = $this->bdd->prepare(
                'INSERT INTO utilisateur (enum_role, nom, prenom, mail, mdp)
                 VALUES (:enum_role, :nom, :prenom, :mail, :mdp)'
            );
            $requete->execute([
                'enum_role' => $role,
                'nom' => $nom,
                'prenom' => $prenom,
                'mail' => $mail,
                'mdp' => password_hash($mdp, PASSWORD_DEFAULT),
            ]);

            $idUtilisateur = (int) $this->bdd->lastInsertId();

            if ($role === 'parent') {
                $requeteParent = $this->bdd->prepare(
                    'INSERT INTO Parent (id_utilisateur, profession) VALUES (:id, :profession)'
                );
                $requeteParent->execute([
                    'id' => $idUtilisateur,
                    'profession' => $profession,
                ]);
            } else {
                $requeteProfesseur = $this->bdd->prepare(
                    'INSERT INTO Professeur (id_utilisateur, adresse, matiere, tarif)
                     VALUES (:id, :adresse, :matiere, :tarif)'
                );
                $requeteProfesseur->execute([
                    'id' => $idUtilisateur,
                    'adresse' => $adresse,
                    'matiere' => $matiere,
                    'tarif' => $tarif,
                ]);
            }

            $this->bdd->commit();

            return $idUtilisateur;
        } catch (Throwable $exception) {
            if ($this->bdd->inTransaction()) {
                $this->bdd->rollBack();
            }

            throw $exception;
        }
    }
    public function checklogin(string $email, string $mdp): array|false
    {
        $requete = $this->bdd->prepare(
            'SELECT id_utilisateur, enum_role, nom, prenom, mail, mdp, statut
             FROM utilisateur
             WHERE mail = :mail
             LIMIT 1'
        );
        $requete->execute(['mail' => $email]);

        $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
        if ($utilisateur === false || !password_verify($mdp, (string) $utilisateur['mdp'])) {
            return false;
        }

        unset($utilisateur['mdp']);

        return $utilisateur;
    }
}