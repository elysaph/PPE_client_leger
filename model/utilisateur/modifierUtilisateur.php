<?php

require_once __DIR__ . '/utilisateur.php';

class ModifierUtilisateurModel
{
    private $bdd;

    public function __construct(PDO $bdd)
    {
        $this->bdd = $bdd;
    }

    public function modifier($id_utilisateur, Utilisateur $utilisateur)
    {
        $idUtilisateur = filter_var($id_utilisateur, FILTER_VALIDATE_INT);
        if ($idUtilisateur === false || $idUtilisateur <= 0) {
            throw new InvalidArgumentException('L’identifiant utilisateur est invalide.');
        }

        $motDePasse = $utilisateur->getMdp();
        if (!is_string($motDePasse)) {
            throw new InvalidArgumentException('Le mot de passe doit être une chaîne de caractères.');
        }

        $champs = 'nom = :nom, prenom = :prenom, mail = :mail';
        $parametres = [
            'id_utilisateur' => $idUtilisateur,
            'nom' => $utilisateur->getNom(),
            'prenom' => $utilisateur->getPrenom(),
            'mail' => $utilisateur->getMail(),
        ];

        if ($motDePasse !== '') {
            $champs .= ', mdp = :mdp';
            $parametres['mdp'] = password_hash($motDePasse, PASSWORD_DEFAULT);
        }

        $requete = $this->bdd->prepare(
            'UPDATE utilisateur
             SET ' . $champs . '
             WHERE id_utilisateur = :id_utilisateur'
        );
        $requete->execute($parametres);

        return $requete->rowCount();
    }
}
