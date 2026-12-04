<?php

require_once __DIR__ . '/../utilisateur/utilisateurModel.php';
require_once __DIR__ . '/../parents/parent.php';
require_once __DIR__ . '/../parents/ajouterParent.php';
require_once __DIR__ . '/../professeurs/professeur.php';
require_once __DIR__ . '/../professeurs/ajouterProfesseur.php';

class InscriptionModel
{
    private $bdd;
    private $utilisateurModel;
    private $ajouterParentModel;
    private $ajouterProfesseurModel;

    public function __construct(PDO $bdd)
    {
        $this->bdd = $bdd;
        $this->utilisateurModel = new UtilisateurModel($bdd);
        $this->ajouterParentModel = new AjouterParentModel($bdd);
        $this->ajouterProfesseurModel = new AjouterProfesseurModel($bdd);
    }

    public function inscrire(array $donnees)
    {
        $role = $donnees['enum_role'] ?? null;
        if (!is_string($role) || !in_array($role, ['parent', 'professeur'], true)) {
            throw new InvalidArgumentException('Choisis un rôle valide.');
        }

        $nom = $this->champObligatoire($donnees, 'nom', 'Le nom');
        $prenom = $this->champObligatoire($donnees, 'prenom', 'Le prénom');
        $mail = $this->champObligatoire($donnees, 'mail', 'L’adresse e-mail');
        if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('L’adresse e-mail est invalide.');
        }

        $mdp = $donnees['mdp'] ?? null;
        if (!is_string($mdp) || $mdp === '') {
            throw new InvalidArgumentException('Le mot de passe est obligatoire.');
        }

        $profession = null;
        $adresse = null;
        $matiere = null;
        $tarif = null;

        if ($role === 'parent') {
            $profession = $this->champObligatoire($donnees, 'profession', 'La profession');
        } else {
            $adresse = $this->champObligatoire($donnees, 'adresse', 'L’adresse');
            $matiere = $this->champObligatoire($donnees, 'matiere', 'La matière');
            $tarifSaisi = $donnees['tarif'] ?? null;
            if (!is_scalar($tarifSaisi) || !is_numeric($tarifSaisi) || (float) $tarifSaisi < 0) {
                throw new InvalidArgumentException('Le tarif doit être un nombre positif ou nul.');
            }
            $tarif = (float) $tarifSaisi;
        }

        $this->bdd->beginTransaction();
        $transactionValidee = false;

        try {
            $utilisateur = new Utilisateur(
                $role,
                $nom,
                $prenom,
                $mail,
                $mdp,
                'actif'
            );
            $idUtilisateur = $this->utilisateurModel->ajouter($utilisateur);

            if ($role === 'parent') {
                $this->ajouterParentModel->ajouter(
                    $idUtilisateur,
                    new ParentModel($profession)
                );
            } else {
                $professeur = new Professeur(
                    null,
                    $tarif,
                    null,
                    null,
                    $adresse,
                    null,
                    null,
                    'en_attente'
                );
                $this->ajouterProfesseurModel->ajouter($idUtilisateur, $professeur);

                $requete = $this->bdd->prepare(
                    'SELECT id_matiere
                     FROM Matiere
                     WHERE libelle = :libelle
                     LIMIT 1'
                );
                $requete->execute(['libelle' => $matiere]);
                $idMatiere = $requete->fetchColumn();

                if ($idMatiere === false) {
                    $requete = $this->bdd->prepare(
                        'INSERT INTO Matiere (libelle) VALUES (:libelle)'
                    );
                    $requete->execute(['libelle' => $matiere]);
                    $idMatiere = $this->bdd->lastInsertId();
                }

                $requete = $this->bdd->prepare(
                    'INSERT INTO Enseigner (id_utilisateur, id_matiere)
                     VALUES (:id_utilisateur, :id_matiere)'
                );
                $requete->execute([
                    'id_utilisateur' => $idUtilisateur,
                    'id_matiere' => $idMatiere,
                ]);
            }

            $this->bdd->commit();
            $transactionValidee = true;

            return $idUtilisateur;
        } finally {
            if (!$transactionValidee && $this->bdd->inTransaction()) {
                $this->bdd->rollBack();
            }
        }
    }

    private function champObligatoire(array $donnees, $nomChamp, $libelle)
    {
        $valeur = $donnees[$nomChamp] ?? null;
        if (!is_string($valeur) || trim($valeur) === '') {
            throw new InvalidArgumentException($libelle . ' est obligatoire.');
        }

        return trim($valeur);
    }
}
