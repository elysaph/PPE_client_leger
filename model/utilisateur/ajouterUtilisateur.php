<?php

require_once __DIR__ . '/utilisateur.php';

class AjouterUtilisateurModel
{
    private $bdd;

    public function __construct(PDO $bdd)
    {
        $this->bdd = $bdd;
    }

    public function ajouter(Utilisateur $utilisateur)
    {
        $requete = $this->bdd->prepare(
            'INSERT INTO utilisateur (enum_role, nom, prenom, mail, mdp, statut)
             VALUES (:enum_role, :nom, :prenom, :mail, :mdp, :statut)'
        );
        $requete->execute([
            'enum_role' => $utilisateur->getEnumRole(),
            'nom' => $utilisateur->getNom(),
            'prenom' => $utilisateur->getPrenom(),
            'mail' => $utilisateur->getMail(),
            'mdp' => password_hash($utilisateur->getMdp(), PASSWORD_DEFAULT),
            'statut' => $utilisateur->getStatut(),
        ]);

        return $this->bdd->lastInsertId();
    }
}