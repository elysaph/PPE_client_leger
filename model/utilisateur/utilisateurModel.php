<?php

require_once __DIR__ . '/utilisateur.php';
require_once __DIR__ . '/ajouterUtilisateur.php';
require_once __DIR__ . '/modifierUtilisateur.php';

class UtilisateurModel
{
    private $bdd;
    private $ajouterUtilisateurModel;
    private $modifierUtilisateurModel;

    public function __construct(PDO $bdd)
    {
        $this->bdd = $bdd;
        $this->ajouterUtilisateurModel = new AjouterUtilisateurModel($bdd);
        $this->modifierUtilisateurModel = new ModifierUtilisateurModel($bdd);
    }

    public function trouverParId($id_utilisateur)
    {
        $requete = $this->bdd->prepare(
            'SELECT id_utilisateur, enum_role, nom, prenom, mail, statut
             FROM utilisateur
             WHERE id_utilisateur = :id_utilisateur'
        );
        $requete->execute(['id_utilisateur' => $id_utilisateur]);

        $utilisateur = $requete->fetch();

        return $utilisateur ?: null;
    }

    public function ajouter(Utilisateur $utilisateur)
    {
        return $this->ajouterUtilisateurModel->ajouter($utilisateur);
    }

    public function modifier($id_utilisateur, Utilisateur $utilisateur)
    {
        return $this->modifierUtilisateurModel->modifier($id_utilisateur, $utilisateur);
    }
}