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
        if (!in_array($role, ['parent', 'professeur'], true)) {
            throw new InvalidArgumentException('Le rôle utilisateur est invalide.');
        }

        if ($role === 'parent') {
            $profession = $donneesSpecifiques['profession'] ?? null;
        } else {
            $adresse = $donneesSpecifiques['adresse'] ?? null;
            $matiere = $donneesSpecifiques['matiere'] ?? null;
            $tarif = $donneesSpecifiques['tarif'] ?? null;
        }

        $this->bdd->beginTransaction();

        try {
            $requete = $this->bdd->prepare(
                'INSERT INTO utilisateur (enum_role, nom, prenom, mail, mdp, statut)
                 VALUES (:enum_role, :nom, :prenom, :mail, :mdp, :statut)'
            );
            $requete->execute([
                'enum_role' => $role,
                'nom' => $nom,
                'prenom' => $prenom,
                'mail' => $mail,
                'mdp' => password_hash($mdp, PASSWORD_DEFAULT),
                'statut' => 'actif',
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
                    'INSERT INTO Professeur
                        (id_utilisateur, adresse, tarif, statut_validation)
                     VALUES
                        (:id, :adresse, :tarif, :statut_validation)'
                );
                $requeteProfesseur->execute([
                    'id' => $idUtilisateur,
                    'adresse' => $adresse,
                    'tarif' => $tarif,
                    'statut_validation' => 'en_attente',
                ]);

                $requeteMatiere = $this->bdd->prepare(
                    'SELECT id_matiere
                     FROM Matiere
                     WHERE libelle = :libelle
                     LIMIT 1'
                );
                $requeteMatiere->execute(['libelle' => $matiere]);
                $idMatiere = $requeteMatiere->fetchColumn();

                if ($idMatiere === false) {
                    $requeteMatiere = $this->bdd->prepare(
                        'INSERT INTO Matiere (libelle) VALUES (:libelle)'
                    );
                    $requeteMatiere->execute(['libelle' => $matiere]);
                    $idMatiere = $this->bdd->lastInsertId();
                }

                $requeteEnseigner = $this->bdd->prepare(
                    'INSERT INTO Enseigner (id_utilisateur, id_matiere)
                     VALUES (:id_utilisateur, :id_matiere)'
                );
                $requeteEnseigner->execute([
                    'id_utilisateur' => $idUtilisateur,
                    'id_matiere' => $idMatiere,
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