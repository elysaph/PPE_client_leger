<?php

class Utilisateur
{
    private $id_utilisateur;
    private $enum_role;
    private $nom;
    private $prenom;
    private $mail;
    private $mdp;
    private $statut;

    public function __construct($enum_role, $nom, $prenom, $mail, $mdp, $statut)
    {
        $this->enum_role = $enum_role;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->mail = $mail;
        $this->mdp = $mdp;
        $this->statut = $statut;
    }

    public function getIdUtilisateur()
    {
        return $this->id_utilisateur;
    }

    public function getEnumRole()
    {
        return $this->enum_role;
    }

    public function getNom()
    {
        return $this->nom;
    }

    public function getPrenom()
    {
        return $this->prenom;
    }

    public function getMail()
    {
        return $this->mail;
    }

    public function getMdp()
    {
        return $this->mdp;
    }

    public function getStatut()
    {
        return $this->statut;
    }
}
