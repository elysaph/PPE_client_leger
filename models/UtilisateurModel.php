<?php

declare(strict_types=1);

require_once __DIR__ . '/GeocodagePostal.php';

class UtilisateurModel
{
    public function __construct(private PDO $bdd)
    {
        // Initialisation effectuée via la promotion de propriété de PHP.
    }

    /**
     * @param array{profession?: string, code_postal?: string, matiere?: string, tarif?: string} $donneesSpecifiques
     */
    public function ajouterUtilisateur(string $prenom, string $nom, string $mail, string $mdp, string $role, array $donneesSpecifiques
    ): int {
        if (!in_array($role, ['parent', 'professeur'], true)) {
            throw new InvalidArgumentException('Le rôle utilisateur est invalide.');
        }

        if ($role === 'parent') {
            $profession = $donneesSpecifiques['profession'] ?? null;
        } else {
            $codePostal = $donneesSpecifiques['code_postal'] ?? '';
            $matiere = $donneesSpecifiques['matiere'] ?? null;
            $tarif = $donneesSpecifiques['tarif'] ?? null;
            $requeteMatiere = $this->bdd->prepare(
                'SELECT id_matiere
                 FROM Matiere
                 WHERE libelle = :libelle
                 LIMIT 1'
            );
            $requeteMatiere->execute(['libelle' => $matiere]);
            $idMatiere = $requeteMatiere->fetchColumn();
            if ($idMatiere === false) {
                throw new InvalidArgumentException('Choisissez une matière dans la liste proposée.');
            }
            $coordonnees = (new GeocodagePostal($this->bdd))->obtenirCoordonnees($codePostal);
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
                        (id_utilisateur, code_postal, latitude, longitude, tarif, statut_validation)
                     VALUES
                        (:id, :code_postal, :latitude, :longitude, :tarif, :statut_validation)'
                );
                $requeteProfesseur->execute([
                    'id' => $idUtilisateur,
                    'code_postal' => $codePostal,
                    'latitude' => $coordonnees['latitude'],
                    'longitude' => $coordonnees['longitude'],
                    'tarif' => $tarif,
                    'statut_validation' => 'en_attente',
                ]);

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

    public function modifierLocalisationProfesseur(int $idProfesseur, string $codePostal): void
    {
        if ($idProfesseur <= 0) {
            throw new InvalidArgumentException('L’identifiant du professeur est invalide.');
        }

        $requeteProfesseur = $this->bdd->prepare(
            'SELECT 1 FROM Professeur WHERE id_utilisateur = :id_professeur'
        );
        $requeteProfesseur->execute(['id_professeur' => $idProfesseur]);
        if ($requeteProfesseur->fetchColumn() === false) {
            throw new InvalidArgumentException('Le profil professeur est introuvable.');
        }

        $coordonnees = (new GeocodagePostal($this->bdd))->obtenirCoordonnees($codePostal);
        $requete = $this->bdd->prepare(
            'UPDATE Professeur
             SET code_postal = :code_postal,
                 latitude = :latitude,
                 longitude = :longitude
             WHERE id_utilisateur = :id_professeur'
        );
        $requete->execute([
            'code_postal' => preg_replace('/\s+/', '', trim($codePostal)),
            'latitude' => $coordonnees['latitude'],
            'longitude' => $coordonnees['longitude'],
            'id_professeur' => $idProfesseur,
        ]);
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